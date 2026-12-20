<?php namespace Seiger\sCommerce\Checkout;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Seiger\sCommerce\Cart\CartLineParts;
use Seiger\sCommerce\Events\EventScope;
use Seiger\sCommerce\Facades\sCart;
use Seiger\sCommerce\Facades\sCommerce;
use Seiger\sCommerce\Interfaces\PaymentMethodInterface;
use Seiger\sCommerce\Interfaces\DeliveryMethodInterface;
use Seiger\sCommerce\Models\sDeliveryMethod;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Models\sPaymentMethod;
use Seiger\sCommerce\Payment\PaymentFlow;
use Seiger\sCommerce\Payment\PaymentSchedule;
use Seiger\sCommerce\Payment\PaymentView;
use Seiger\sCommerce\Rules\AddressText;
use Seiger\sCommerce\Services\ContainerDeposit;
use Seiger\sCommerce\Services\MeasuredQuantity;
use Seiger\sCommerce\Services\MeasuredQuantityException;
use Seiger\sCommerce\Services\OrderLineIdentity;
use Seiger\sCommerce\Services\OrderTaxes;
use Seiger\sCommerce\Services\StorefrontGuard;
use Seiger\sCommerce\Services\VatDisplay;
use Seiger\sCommerce\Services\sPriceResolver;
use View;

/**
 * Class sCheckout
 *
 * This class provides functionality for managing the checkout process,
 * including handling delivery and payment methods, validating user input,
 * and processing orders.
 * Pay actions reload and authorize the saved order before delegating a server-built
 * payload to a payment method; each gateway owns its invoice reservation/retry policy.
 * Delivery previews expose a server-calculated amount/currency without selecting
 * the candidate method; final checkout always validates and calculates again.
 *
 * @package Seiger\sCommerce\Checkout
 */
class sCheckout
{
    protected array $orderData = [];
    protected array $deliveryMethods = [];
    protected array $paymentMethods = [];
    /** Trusted context of the checkout being processed, see {@see CheckoutContext}. */
    protected array $checkoutContext = [];

    /**
     * sCheckout constructor.
     *
     * Initializes the checkout process, loads available delivery and payment methods,
     * and retrieves the cart data.
     */
    public function __construct()
    {
        $this->orderData = $this->loadOrderData();
        $this->loadDeliveryMethods();
        $this->loadPaymentMethods();
    }

    /**
     * Build standard checkout rules and let delivery methods and plugins customize them.
     *
     * This method dynamically generates validation rules for the checkout process
     * based on the provided order data. It includes base validation rules for user,
     * delivery, and payment fields and integrates additional rules from the selected
     * delivery method. When no cart line needs shipping, the delivery rules are dropped.
     * Plugins can then add, replace, or remove rules through
     * the sCommerce.CheckoutValidationRules event. Its payload contains
     * the input data, rules array passed by reference and the checkout context.
     * Profile/legacy address fields are nullable; house/apartment values use textual
     * length limits with old integer compatibility, and postal codes remain strings.
     *
     * @param array $data The input data for the checkout process.
     *                    Example: ['delivery' => ['method' => 'courier', ...], ...].
     * @param string $context default uses the full form; quick uses quick-order input fields.
     *                        Other contexts start with checkout rules and may be customized by plugins.
     * @return array An associative array of validation rules, where the key is the
     *               field name, and the value is the validation rule.
     *
     * @throws \InvalidArgumentException If the selected delivery method is invalid.
     *
     * Example Output:
     * [
     *     'user.name' => 'required|string|max:255',
     *     'user.email' => 'required|email|max:255',
     *     'delivery.method' => 'required|string|in:pickup,courier',
     *     'delivery.address.city' => 'required|string|max:255',
     *     'delivery.address.street' => 'required|string|max:255',
     *     ...
     * ]
     */
    public function getValidationRules(array $data, string $context = 'default'): array
    {
        switch ($context) {
            case 'quick':
                $rules = [
                    'product' => 'nullable|integer|exists:products,id,' . ((int)($data['productId'] ?? 0) === 0 ? '0' : null),
                    'quantity' => 'nullable|integer|min:1',
                    'phone' => 'nullable|string|max:20',
                    'email' => 'nullable|email|max:255',
                ];
                break;

            case 'default':
            default:
                $deliveryMethods = array_keys($this->deliveryMethods);
                $paymentMethods = array_keys($this->paymentMethods);

                $rules = [
                    'user.first_name' => 'required|string|max:255',
                    'user.middle_name' => 'nullable|string|max:255',
                    'user.last_name' => 'nullable|string|max:255',
                    'user.email' => 'required|email|max:255',
                    'user.phone' => 'nullable|string|max:20|regex:/^\+?[1-9]\d{7,14}$/',
                    'user.vat' => 'sometimes|string|max:32',
                    'user.address.country' => 'sometimes|nullable|string|max:255',
                    'user.address.state' => 'sometimes|nullable|string|max:255',
                    'user.address.city' => 'sometimes|nullable|string|max:255',
                    'user.address.street' => 'sometimes|nullable|string|max:255',
                    'user.address.build' => ['sometimes', 'nullable', new AddressText()],
                    'user.address.room' => ['sometimes', 'nullable', new AddressText()],
                    'user.address.zip' => 'sometimes|nullable|string|max:10',
                    'delivery.method' => 'required|string|in:' . implode(',', $deliveryMethods),
                    'payment.method' => 'required|string|in:' . implode(',', $paymentMethods),
                    'comment' => 'nullable|string|max:1000',
                    'do_not_call' => 'nullable|boolean',
                    'delivery.courier.recipient_region' => 'sometimes|nullable|string|max:255',
                    'delivery.courier.recipient_city' => 'sometimes|nullable|string|max:255',
                    'delivery.courier.recipient_street' => 'sometimes|nullable|string|max:255',
                    'delivery.courier.recipient_build' => ['sometimes', 'nullable', new AddressText()],
                    'delivery.courier.recipient_room' => ['sometimes', 'nullable', new AddressText()],
                    'delivery.courier.recipient_zip' => 'sometimes|nullable|string|max:10',
                    'user.recipient_person' => 'nullable|string|max:255',
                    'user.recipient_phone' => 'nullable|string|max:20|regex:/^\+?[1-9]\d{7,14}$/',
                ];

                if (!$this->requiresDelivery()) {
                    unset($rules['delivery.method']);
                } elseif (is_string($data['delivery']['method'] ?? null) && isset($this->deliveryMethods[$data['delivery']['method']])) {
                    $deliveryMethod = $this->deliveryMethods[$data['delivery']['method']];
                    $rules = array_merge($rules, $deliveryMethod->getValidationRules());
                }

                if (sCommerce::config('basic.payments_on', 1) != 1) {
                    unset($rules['payment.method']);
                }
                break;
        }

        $rules['products'] = ['array'];
        $rules['products.*.quantity'] = ['required', 'integer', 'min:1'];

        Event::dispatch('sCommerce.CheckoutValidationRules', [['data' => $data, 'rules' => &$rules, 'context' => $context]]);
        return $rules;
    }

    /**
     * Whether the checkout needs a delivery method: deliveries are enabled and at least one
     * cart line is shipped. Lines without the `requires_shipping` key are shipped.
     *
     * @since 1.4.0
     */
    public function requiresDelivery(): bool
    {
        if (sCommerce::config('basic.deliveries_on', 1) != 1) {
            return false;
        }
        $lines = $this->orderData['products'] ?? (sCart::getMiniCart()['items'] ?? []);
        if (!is_array($lines) || $lines === []) {
            return true;
        }
        foreach ($lines as $line) {
            if (!is_array($line) || OrderLineIdentity::requiresShipping($line)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Initialize the checkout process.
     *
     * Prepares order data for the user, including cart items, delivery, and payment preferences.
     * Redirects if the cart is empty. The result also contains `requiresDelivery`, so templates
     * can hide the delivery step of a services-only cart.
     *
     * @return array The prepared order data.
     */
    public function initCheckout(): array
    {
        $cartData = sCart::getMiniCart();

        if (count($cartData['items']) === 0) {
            return evo()->sendRedirect(back()->getTargetUrl());
        }

        $userId = evo()->getLoginUserID('web') ?: evo()->getLoginUserID('mgr'); // Checking if the user is authorized
        $user = evo()->getUserInfo($userId ?: 0) ?: [];
        $user = array_merge($user, evo()->getUserSettings());

        $userData = [
            'id' => $user['id'] ?? 0,
            'first_name' => $user['first_name'] ?? '',
            'middle_name' => $user['middle_name'] ?? '',
            'last_name' => $user['last_name'] ?? '',
            'email' => $user['email'] ?? '',
            'phone' => $user['phone'] ?? '',
            'address' => [
                'country' => $user['country'] ?? '',
                'state' => $user['state'] ?? '',
                'city' => $user['city'] ?? '',
                'street' => $user['street'] ?? '',
                'zip' => $user['zip'] ?? '',
            ],
        ];

        $this->orderData = [
            'user' => $userData,
            'products' => $cartData['items'],
            'cost' => $cartData['totalSum'],
            'currency' => sCommerce::currentCurrency(),
            'preferences' => [
                'language' => $user['language'] ?? evo()->getLocale(),
                'currency' => $user['currency'] ?? sCommerce::currentCurrency(),
            ],
        ];

        $_SESSION['sCheckout'] = $this->orderData;

        return $this->orderData + ['requiresDelivery' => $this->requiresDelivery()];
    }

    /**
     * Retrieve all available delivery methods.
     *
     * This method returns a list of all registered delivery methods with their details.
     * The returned array includes the name, title, description, rendered widget HTML,
     * and additional settings for each delivery method. `cost` is a fresh server quote
     * in `currency` (the checkout currency), using the same conversion as final checkout.
     * Quotes use only the candidate method's admitted address and never update the session.
     * Set $withQuote to false for manager labels that must not call carrier pricing APIs.
     *
     * @param bool $withQuote Include calculated cost/currency; false returns metadata only.
     * @return array An array of delivery methods, where each method includes:
     *               - `name` (string): The unique identifier of the delivery method.
     *               - `title` (string): The localized title of the delivery method.
     *               - `description` (string): The localized description of the delivery method.
     *               - `widget` (string): The rendered HTML widget for the delivery method.
     *               - `cost` (float): Nonnegative finite amount, rounded to two decimal places.
     *               - `currency` (string): Uppercase checkout currency code.
     *               - Additional settings specific to each delivery method.
     * @throws \Throwable When present address data is invalid or a carrier quote fails.
     */
    public function getDeliveries(bool $withQuote = true): array
    {
        $methods = [];

        if (sCommerce::config('basic.deliveries_on', 1) == 1) {
            $reservedKeys = ['name', 'title', 'description', 'widget', 'cost', 'currency'];

            foreach ($this->deliveryMethods as $methodName => $methodInstance) {
                $settings = $methodInstance->getSettings();

                $conflictingKeys = array_intersect(array_keys($settings), $reservedKeys);
                if (!empty($conflictingKeys)) {
                    $className = get_class($methodInstance);
                    $classPath = (new \ReflectionClass($methodInstance))->getFileName();

                    evo()->logEvent(
                        0,
                        2,
                        "Conflict in delivery method '{$methodName}': reserved keys detected (" . implode(', ', $conflictingKeys) . ").<br>" .
                        "Class: <code>{$className}</code><br>File: <code>{$classPath}</code>",
                        'Delivery Method Key Conflict'
                    );
                }

                $filteredSettings = array_diff_key($settings, array_flip($reservedKeys));

                $methods[] = array_merge([
                    'name' => $methodInstance->getName(),
                    'title' => $methodInstance->getTitle(),
                    'description' => $methodInstance->getDescription(),
                    'widget' => $methodInstance->renderWidget($this->orderData),
                ], $withQuote ? $this->deliveryQuote($methodInstance) : [], $filteredSettings);
            }
        }
        return $methods;
    }

    /**
     * Retrieve the details of a specific delivery method by its name.
     *
     * This method fetches the details of a registered delivery method based on its unique name.
     * If the delivery method is not found, an exception is thrown.
     * Cost/currency use the same server calculation as getDeliveries() and final checkout;
     * flattened settings cannot override them. This payload still omits widget HTML.
     *
     * Example usage:
     * ```php
     * $delivery = $sCheckout->getDelivery('courier');
     * ```
     *
     * @param string $methodName The unique name of the delivery method to retrieve.
     * @return array An associative array containing the delivery method details:
     *               - `name` (string): The unique identifier of the delivery method.
     *               - `title` (string): The localized title of the delivery method.
     *               - `description` (string): The localized description of the delivery method.
     *               - `cost` (float): The fresh delivery amount in the checkout currency.
     *               - `currency` (string): Uppercase checkout currency code.
     *               - Additional settings are flattened into the same array.
     *
     * @throws \InvalidArgumentException If the delivery method is not found.
     * @throws \Throwable When present address data is invalid or a carrier quote fails.
     */
    public function getDelivery(string $methodName): array
    {
        if (sCommerce::config('basic.deliveries_on', 1) != 1) {
            return [];
        }

        $methodInstance = $this->deliveryMethods[$methodName] ?? null;

        if (!$methodInstance) {
            throw new \InvalidArgumentException("Delivery method '{$methodName}' not found.");
        }

        $reservedKeys = ['name', 'title', 'description', 'widget', 'cost', 'currency'];
        $settings = $methodInstance->getSettings();
        $filteredSettings = array_diff_key($settings, array_flip($reservedKeys));

        return array_merge([
            'name' => $methodInstance->getName(),
            'title' => $methodInstance->getTitle(),
            'description' => $methodInstance->getDescription(),
        ], $this->deliveryQuote($methodInstance), $filteredSettings);
    }

    /**
     * Retrieve all available payment methods.
     *
     * This method returns a list of all registered payment methods with their details.
     * Each instance has a canonical `key` from getIdentifier() (name plus identifier
     * for BasePaymentMethod). Consumers must use this key for selection/filtering;
     * several instances can share a name. Flattened provider settings cannot replace
     * the system id/key/name/title/description fields.
     *
     * @return array An array of payment methods, where each method includes:
     *               - `key` (string): The unique checkout key of this instance.
     *               - `name` (string): The provider name, shared by its instances.
     *               - `title` (string): The localized title of the payment method.
     *               - `description` (string): The localized description of the payment method.
     *               - Additional settings are flattened into the same array.
     */
    public function getPayments(): array
    {
        $methods = [];

        if (sCommerce::config('basic.payments_on', 1) == 1) {
            $reservedKeys = ['id', 'key', 'name', 'title', 'description'];

            foreach ($this->paymentMethods as $methodName => $methodInstance) {
                $settings = $methodInstance->getSettings();

                $conflictingKeys = array_intersect(array_keys($settings), $reservedKeys);
                if (!empty($conflictingKeys)) {
                    $className = get_class($methodInstance);
                    $classPath = (new \ReflectionClass($methodInstance))->getFileName();

                    evo()->logEvent(
                        0,
                        2,
                        "Conflict in payment method '{$methodName}': reserved keys detected (" . implode(', ', $conflictingKeys) . ").<br>" .
                        "Class: <code>{$className}</code><br>File: <code>{$classPath}</code>",
                        'Payment Method Key Conflict'
                    );
                }

                $filteredSettings = array_diff_key($settings, array_flip($reservedKeys));

                $methods[] = array_merge([
                    'id' => $methodInstance->getId(),
                    'key' => $methodInstance->getIdentifier(),
                    'name' => $methodInstance->getName(),
                    'title' => $methodInstance->getTitle(),
                    'description' => $methodInstance->getDescription(),
                ], $filteredSettings);
            }
        }
        return $methods;
    }

    /**
     * Retrieve the details of a specific payment instance by its complete checkout key.
     *
     * The key must match getIdentifier(), including the configured identifier.
     * Provider settings cannot override system metadata, including `key`.
     * If the payment instance is not found, an exception is thrown.
     *
     * Example usage:
     * ```php
     * $payment = $sCheckout->getPayment('cash');
     * ```
     *
     * @param string $methodName The complete checkout key of the payment instance.
     * @return array An associative array containing the payment method details:
     *               - `key` (string): The unique checkout key of this instance.
     *               - `name` (string): The provider name, shared by its instances.
     *               - `title` (string): The localized title of the payment method.
     *               - `description` (string): The localized description of the payment method.
     *               - Additional settings are flattened into the same array.
     *
     * @throws \InvalidArgumentException If the payment method is not found.
     */
    public function getPayment(string $methodName): array
    {
        if (sCommerce::config('basic.payments_on', 1) !== 1) {
            return [];
        }

        $methodInstance = $this->paymentMethods[$methodName] ?? null;

        if (!$methodInstance) {
            throw new \InvalidArgumentException("Payment method '{$methodName}' not found.");
        }

        $reservedKeys = ['id', 'key', 'name', 'title', 'description'];
        $settings = $methodInstance->getSettings();
        $filteredSettings = array_diff_key($settings, array_flip($reservedKeys));

        return array_merge([
            'id' => $methodInstance->getId(),
            'key' => $methodInstance->getIdentifier(),
            'name' => $methodInstance->getName(),
            'title' => $methodInstance->getTitle(),
            'description' => $methodInstance->getDescription(),
        ], $filteredSettings);
    }

    /**
     * Validate and set order data.
     *
     * Merge partial input using the effective method's rules. A method switch drops
     * its previous address; explicit address leaves form the delivery DTO. Cart
     * lines and quote/shipment state never come from this setter's payload.
     * Validation errors use the actual bracketed HTML input names for nested fields.
     *
     * @param array $data User input data to validate and merge.
     * @return array The updated order data.
     * @throws \Throwable When the selected provider cannot quote; local/session state is retained.
     */
    public function setOrderData(array $data): array
    {
        unset($data['products'], $data['cost'], $data['currency']);
        if (isset($data['user']['phone'])) {
            $phone = preg_replace('/[^\d+]/', '', $data['user']['phone']);
            $data['user']['phone'] = $phone;
        }

        $base = $this->orderData;
        $incomingMethod = is_array($data['delivery'] ?? null) ? ($data['delivery']['method'] ?? null) : null;
        if (is_string($incomingMethod) && $incomingMethod !== ($base['delivery']['method'] ?? null)) { $base['delivery'] = []; }
        $candidate = array_replace_recursive($base, $data);
        $method = is_array($candidate['delivery'] ?? null) && is_string($candidate['delivery']['method'] ?? null) ? $candidate['delivery']['method'] : null;
        $rules = DeliveryInput::rules($this->getValidationRules($candidate), $method, array_keys($this->deliveryMethods), $this->requiresDelivery());
        $filteredRules = array_filter(array_intersect_key($rules, \Illuminate\Support\Arr::dot($data)), static fn ($path) => $path !== 'delivery' && !str_starts_with($path, 'delivery.'), ARRAY_FILTER_USE_KEY);
        $filteredRules = array_merge($filteredRules, DeliveryInput::partialRules($rules));
        $input = $data;
        if (array_key_exists('delivery', $candidate)) { $input['delivery'] = $candidate['delivery']; }
        $validator = Validator::make($input, $filteredRules);

        if ($validator->fails()) {
            $errors = $validator->errors();
            $formattedErrors = [];
            foreach ($errors->messages() as $key => $messages) {
                $formattedKey = preg_replace('/\.([^.]+)/', '[$1]', $key);
                $formattedErrors[$formattedKey] = $messages;
            }
            return [
                'success' => false,
                'messages' => $formattedErrors,
            ];
        }

        $validatedData = $validator->validated();
        $delivery = DeliveryInput::project(is_array($validatedData['delivery'] ?? null) ? $validatedData['delivery'] : [], $rules, $this->requiresDelivery() ? $method : null);
        unset($validatedData['delivery']);
        $next = array_replace_recursive($base, $validatedData);
        $next['delivery'] = $delivery;
        $previous = $this->orderData;
        $this->orderData = $next;

        // Recalculated on every change, so an address changed after the method keeps no stale cost.
        try {
            if (($deliveryMethod = $this->selectedDeliveryMethod()) !== null) { $this->orderData['delivery']['cost'] = $this->deliveryCost($deliveryMethod); }
        } catch (\Throwable $exception) { $this->orderData = $previous; throw $exception; }

        $_SESSION['sCheckout'] = $this->orderData;

        return array_merge(['success' => true], $this->orderData);
    }

    /**
     * Process the order and optionally trigger payment handling.
     *
     * Flow:
     * 1. Validate the order with getValidationRules(), then resolve the trusted checkout context.
     * 2. Validate delivery/payment methods if they are enabled. A cart without shipped lines
     *    needs no delivery method and stores `delivery_info = {method: '', required: false, cost: 0}`.
     * 3. Save the order and issue a bounded guest-session receipt for its private payment view.
     * 4. Call {@see PaymentMethodInterface::processPayment()} for the selected method with the context
     *    in `checkout_context`; with a payment schedule, only an installment due at checkout is passed
     *    as `payment_request`.
     * 5. Merge payment data into `payment_info` and return it inside the `payment` key.
     * 6. Send notifications (test orders: only to the context's test recipients) and clear checkout session data.
     * Explicit Idempotency-Key/form keys use durable replay protection; legacy unkeyed
     * calls retain this flow. Replays never rerun payment or notifications.
     * A legacy raw success key in a saved replay is translated only in the response.
     *
     * @return array{
     *     success: bool,
     *     message: string,
     *     order: \Seiger\sCommerce\Models\sOrder,
     *     payment?: array{success?: bool} & array<string, mixed>,
     *     redirectTo?: string
     * }
     */
    public function processOrder(): array
    {
        $result = CheckoutSubmission::run('checkout', request()->all(), fn () => $this->processOrderOnce());
        if (($result['success'] ?? false) === true && ($result['message'] ?? null) === 'sCommerce::order.success') {
            $result['message'] = self::orderSuccessMessage();
        }
        return $result;
    }

    /**
     * Execute one checkout after any opt-in replay reservation has been claimed.
     * Successful responses use the shared localized order message; payment failures
     * retain their provider message. No translation fallback changes order/payment state.
     * @since 1.5.0
     */
    private function processOrderOnce(): array
    {
        // One scope: the order and its payment_info update produce a single OrderCreated.
        $scope = EventScope::begin('storefront', (int)($this->orderData['user']['id'] ?? 0));
        // A failed attempt leaves the checkout as it was, so a retry never adds the delivery twice.
        $initial = $this->orderData;
        $hadSession = isset($_SESSION) && array_key_exists('sCheckout', $_SESSION);
        $initialSession = $_SESSION['sCheckout'] ?? null;
        $rollback = function () use ($initial, $hadSession, $initialSession): void {
            $this->orderData = $initial;
            if ($hadSession) {
                $_SESSION['sCheckout'] = $initialSession;
            } else {
                unset($_SESSION['sCheckout']);
            }
        };
        try {
            if (empty($this->orderData['products']) || !is_array($this->orderData['products'])) {
                throw new \Exception("Invalid products in Order.");
            }
            $method = is_string($this->orderData['delivery']['method'] ?? null) ? $this->orderData['delivery']['method'] : null;
            $initialRules = DeliveryInput::rules($this->getValidationRules($this->orderData), $method, array_keys($this->deliveryMethods), $this->requiresDelivery());
            Validator::make($this->orderData, $initialRules)->validate();

            if (($changed = $this->refreshProducts()) !== null) {
                return $changed;
            }

            // Validate delivery again against authoritative fulfilment flags, then drop
            // opaque/legacy session fields before any provider quote or order write.
            $method = is_string($this->orderData['delivery']['method'] ?? null) ? $this->orderData['delivery']['method'] : null;
            $deliveryRules = DeliveryInput::rules($this->getValidationRules($this->orderData), $method, array_keys($this->deliveryMethods), $this->requiresDelivery());
            $validated = Validator::make($this->orderData, $deliveryRules)->validate();
            $this->orderData['delivery'] = DeliveryInput::project(is_array($validated['delivery'] ?? null) ? $validated['delivery'] : [], $deliveryRules, $this->requiresDelivery() ? $method : null);

            $this->checkoutContext = CheckoutContext::resolve($this->orderData, 'storefront', self::trustedActorId());

            $paymentMethod = null;
            $paymentOutcome = null;
            $paymentSuccess = true;

            if ($this->requiresDelivery()) {
                $deliveryMethod = $this->selectedDeliveryMethod();

                if (!$deliveryMethod) {
                    throw new \Exception('Invalid delivery method.');
                }

                // Never the cost stored in the session: the address or currency may have changed since.
                $this->orderData['delivery']['cost'] = $this->deliveryCost($deliveryMethod);
                $this->orderData['cost'] += $this->orderData['delivery']['cost'];
            } elseif (sCommerce::config('basic.deliveries_on', 1) == 1) {
                $this->orderData['delivery'] = ['method' => '', 'required' => false, 'cost' => 0];
            }

            if (sCommerce::config('basic.payments_on', 1) == 1) {
                $paymentMethod = $this->paymentMethods[$this->orderData['payment']['method']] ?? null;

                if (!$paymentMethod || !$paymentMethod->validatePayment($this->orderData)) {
                    evo()->logEvent(0, 3, 'Payment method ' . $this->orderData['payment']['method'] . ' is Invalid or not available. Please check your API credentials.', 'sCommerce: Payment ' . $this->orderData['payment']['method'] . ' Failed');
                    Log::channel('scommerce')->error("Order processing failed: Payment method {$this->orderData['payment']['method']} is Invalid or not available. Please check your API credentials.", ['order_data' => $this->orderData]);
                    $rollback();

                    return [
                        'success' => false,
                        'message' => 'The selected payment method is currently unavailable. Please try again later.',
                        'error_code' => 0,
                    ];
                }
            }

            $_SESSION['sCheckout'] = $this->orderData;
            $order = $this->saveOrder();
            PaymentView::remember($order);

            evo()->logEvent(0, 1, "Order #{$order->id} successfully created.", "sCommerce: Order #{$order->id} Created");
            Log::channel('scommerce')->info("Order #{$order->id} successfully created.", ['order_id' => $order->id, 'total_cost' => $order->cost, 'user_id' => $order->user_id]);

            $paymentData = $order->toArray();
            $paymentData['checkout_context'] = $this->checkoutContext;
            $schedule = PaymentSchedule::of($order);
            if ($paymentMethod && $schedule) {
                // Only an installment due at checkout is charged now; the amount never comes from the client.
                $installment = (new PaymentFlow())->summary($order)->nextInstallment;
                if ($installment && $installment['due'] === 'checkout') {
                    $paymentData['payment_request'] = PaymentSchedule::paymentRequest($order, $installment);
                } else {
                    $paymentMethod = null;
                }
            }

            if ($paymentMethod) {
                try {
                    $paymentOutcome = $paymentMethod->processPayment($paymentData);

                    if (is_array($paymentOutcome)) {
                        $paymentSuccess = (bool)($paymentOutcome['success'] ?? true);

                        $paymentInfo = $order->payment_info ?? [];
                        $paymentInfo = is_array($paymentInfo) ? $paymentInfo : [];
                        $paymentInfo = array_merge($paymentInfo, $paymentOutcome);
                        if ($schedule) {
                            $paymentInfo['schedule'] = $schedule;
                        }
                        $order->payment_info = $paymentInfo;
                        $history = $order->history;
                        $history[] = [
                            'payment_status' => sOrder::PAYMENT_STATUS_AWAITING_CONFIRMATION,
                            'timestamp' => now()->toDateTimeString(),
                            'user_id' => $order->user_id,
                        ];
                        $order->history = $history;
                        $order->save();
                    } elseif ($paymentOutcome === false) {
                        $paymentSuccess = false;
                    }
                } catch (\Throwable $paymentException) {
                    $paymentSuccess = false;
                    $paymentOutcome = [
                        'success' => false,
                        'message' => $paymentException->getMessage(),
                    ];

                    Log::channel('scommerce')->error(
                        "Payment processing failed for order #{$order->id}: {$paymentException->getMessage()}",
                        ['order_id' => $order->id, 'payment_method' => $paymentMethod->getName(), 'trace' => $paymentException->getTraceAsString()]
                    );
                }
            }

            if (sCommerce::config('notifications.email_template_admin_order_on', 0)) {
                self::notifyOrder($this->checkoutContext, sCommerce::adminNotificationEmails(), 'notifications.email_template_admin_order', $order);
            }

            if (sCommerce::config('notifications.email_template_customer_order_on', 0)) {
                if (!empty($order->user_info['email'])) {
                    self::notifyOrder($this->checkoutContext, $order->user_info['email'], 'notifications.email_template_customer_order', $order);
                }
            }

            unset($_SESSION['sCheckout'], $_SESSION['sCart']);
            $this->orderData = [];

            $response = [
                'success' => $paymentSuccess,
                'message' => $paymentSuccess ? self::orderSuccessMessage() : ($paymentOutcome['message'] ?? 'Payment processing failed.'),
                'order' => $order,
            ];

            if (isset($paymentOutcome['redirectTo'])) {
                $response['redirectTo'] = $paymentOutcome['redirectTo'];
            }

            return $response;
        } catch (CheckoutContextException $e) {
            $rollback();
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'error_code' => 0,
            ];
        } catch (\Exception $e) {
            $rollback();
            evo()->logEvent(0, 3, $e->getMessage(), 'sCommerce: Order Processing Failed');
            Log::channel('scommerce')->error("Order processing failed: {$e->getMessage()}", ['order_data' => $this->orderData, 'error' => $e->getTraceAsString()]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'error_code' => $e->getCode(),
            ];
        } finally {
            $scope->end();
        }
    }

    /**
     * Process a quick order with one validation of input and prepared product lines.
     *
     * This method validates the input data, creates a new order for a quick purchase,
     * and saves it in the database. If product is 0, it will fetch products from the cart.
     * Piece quantities remain uncast for validation; integer conversion and single-product totals
     * (including container deposits) are calculated only after the validator accepts them.
     * Measured lines retain base-unit normalization and scaled-price totals after validation.
     * The trusted checkout context is resolved before the order is built.
     * A saved guest quick order receives a bounded session receipt for its private payment view.
     * Legacy raw success keys in replay responses use the current translation without
     * changing the stored receipt or repeating order/notification work.
     * An explicit Idempotency-Key/form key replays the saved result without creating
     * or notifying twice; unkeyed callers retain the legacy behavior.
     *
     * @param array $data The data from the request, including productId, optionId, quantity, exchange (empty returnable
     *                    containers handed over), phone, and/or email. For products sold by measure, `quantity` is in
     *                    base units and an `amount` in the price unit (`2.53` metres) takes precedence; the quantity
     *                    is fitted to the minimum and step of the product.
     * @return array An array containing the result of the operation with success status and a message.
     */
    public static function quickOrder(array $data)
    {
        $input = $data;
        unset($data['idempotency_key']);
        $result = CheckoutSubmission::run('quick', $input, static fn () => self::quickOrderOnce($data));
        if (($result['success'] ?? false) === true && ($result['message'] ?? null) === 'sCommerce::order.success') {
            $result['message'] = self::orderSuccessMessage();
        }
        return $result;
    }

    /**
     * Build and save one quick order after opt-in replay admission.
     * A successful quick order uses the same translated placement message as checkout;
     * it does not imply that payment has been completed.
     * @since 1.5.0
     */
    private static function quickOrderOnce(array $data): array
    {
        // Product lines are built by the server below, never accepted from the request.
        unset($data['products']);
        // No product id means the cart; anything but a whole number is an unknown product.
        $rawProductId = $data['productId'] ?? 0;
        $productId = is_int($rawProductId) || (is_string($rawProductId) && ctype_digit(trim($rawProductId))) ? (int)$rawProductId
            : (in_array($rawProductId, [null, ''], true) ? 0 : -1);
        $data['productId'] = $productId;
        $product = $productId > 0 ? sCommerce::getProduct($productId) : null;
        $userId = evo()->getLoginUserID('web') ?: evo()->getLoginUserID('mgr'); // Checking if the user is authorized
        $user = evo()->getUserInfo($userId ?: 0) ?: [];
        $user = array_merge($user, evo()->getUserSettings());

        $userData = [
            'id' => $user['id'] ?? 0,
            'first_name' => $data['first_name'] ?? ($user['first_name'] ?? ''),
            'middle_name' => $data['middle_name'] ?? ($user['middle_name'] ?? ''),
            'last_name' => $data['last_name'] ?? ($user['last_name'] ?? ''),
            'email' => $data['email'] ?? ($user['email'] ?? ''),
            'phone' => $data['phone'] ?? ($user['phone'] ?? ''),
            'address' => [
                'country' => $user['country'] ?? '',
                'state' => $user['state'] ?? '',
                'city' => $user['city'] ?? '',
                'street' => $user['street'] ?? '',
                'zip' => $user['zip'] ?? '',
            ],
        ];

        if (empty($userData['phone']) && empty($userData['email'])) {
            return [
                'success' => false,
                // Never the product row: it holds wholesale prices, stock and unpublished products.
                'product' => StorefrontGuard::purchasable($product)
                    ? ['id' => (int)$product->id, 'title' => (string)($product->title ?? ''), 'link' => (string)($product->link ?? '')] : [],
                'message' => 'Either phone number or email is required.',
                'errors' => ['User is undefined'],
            ];
        }

        try {
            $context = CheckoutContext::resolve($data, 'storefront_quick', self::trustedActorId());
        } catch (CheckoutContextException $e) {
            return [
                'success' => false,
                'product' => max(0, $productId),
                'message' => $e->getMessage(),
            ];
        }

        if ($productId === 0) {
            $cartData = sCart::getMiniCart();
            if (empty($cartData['items'])) {
                return [
                    'success' => false,
                    'message' => 'Cart is empty. Cannot create a quick order.',
                ];
            }

            $productsData = $cartData['items'];
            $cost = $cartData['totalSum'];
        } else {
            if (!StorefrontGuard::purchasable($product)) {
                return [
                    'success' => false,
                    'message' => 'Product not found.',
                ];
            }

            $quantity = $data['quantity'] ?? 1;
            $optionId = max(0, (int)($data['optionId'] ?? 0));
            $rules = MeasuredQuantity::rules($product);
            if ($rules->isMeasured()) {
                try {
                    if (is_scalar($data['amount'] ?? null) && trim((string)$data['amount']) !== '') {
                        $quantity = MeasuredQuantity::normalize(MeasuredQuantity::parseAmount((string)$data['amount'], $rules), $rules);
                    }
                } catch (MeasuredQuantityException $e) {
                    return [
                        'success' => false,
                        'product' => max(0, $productId),
                        'message' => $e->translated(),
                    ];
                }
            }
            $pricing = static::resolveProductPricing($product, $optionId);

            $productData = [
                'id' => $product->id,
                'title' => $product->title,
                'link' => $product->link,
                'coverSrc' => $product->coverSrc,
                'category' => $product->category,
                'sku' => $product->sku,
                'inventory' => $product->inventory,
                'price' => $pricing['price'],
                'priceAsFloat' => $pricing['priceAsFloat'],
                'oldPrice' => $pricing['oldPrice'],
                'oldPriceAsFloat' => $pricing['oldPriceAsFloat'],
                'quantity' => $quantity,
            ];

            if (isset($pricing['priceMode'])) {
                $productData['priceMode'] = $pricing['priceMode'];
            }
            $productData = array_merge($productData, app(OrderLineIdentity::class)->snapshot($product, $optionId));
            $productData = array_merge($productData, $physical = $product->physicalPayload());
            $productsData = [$productData];
        }

        $validationData = array_replace($data, ['products' => $productsData, 'user' => $userData]);
        $validator = Validator::make($validationData, app(static::class)->getValidationRules($validationData, 'quick'));
        if ($validator->fails()) {
            return ['success' => false, 'message' => $validator->errors()->first(),
                'errors' => $validator->errors(), 'error_code' => 'checkout_validation'];
        }

        if ($productId > 0) {
            // Quantity-dependent totals are calculated only after the raw quantity has passed validation.

            if ($rules->isMeasured()) {
                $quantity = MeasuredQuantity::normalize($quantity, $rules);
            } elseif ($quantity > $rules->max) {
                return ['success' => false, 'message' => __('sCommerce::global.quantity_too_large', ['max' => $rules->max]),
                    'error_code' => 'checkout_validation'];
            } else {
                $quantity = (int) $quantity;
            }
            if (($shortages = sCart::shortages([$productId => [$optionId => $quantity]])) !== []) {
                return self::outOfStock($shortages);
            }
            $productData = $productsData[0];
            $productData['quantity'] = $quantity;
            // A negative price from a listener never lowers the order total.
            $price = max(0.0, (float) $pricing['priceAsFloat']);
            $cost = $rules->isMeasured()
                ? MeasuredQuantity::lineTotalMinor(MeasuredQuantity::scalePrice($price), $quantity, $rules->factor) / 100
                : $price * $quantity;

            // Units exchanged for empty returnable containers carry no new deposit.
            $productData = array_merge($productData, ContainerDeposit::lineFields(
                ContainerDeposit::unit($product, $optionId), $quantity,
                ContainerDeposit::exchangeEnabled() ? max(0, (int)($data['exchange'] ?? 0)) : 0
            ));
            $cost += (float) ($productData['deposit_amount'] ?? 0);

            $productData += MeasuredQuantity::lineFields($rules, $quantity, (string)($pricing['price'] ?? ''), (int)($physical['weight'] ?? 0));
            if ($rules->isMeasured()) {
                $productData['sumAsFloat'] = round($cost, 3);
                $productData['sum'] = sCommerce::convertPrice($productData['sumAsFloat']);
            }
            $productsData = [$productData];
            // A split entry, e.g. by stock lots, is priced part by part like the cart.
            if (CartLineParts::resolve($product, $optionId, $quantity, $pricing, sCommerce::currentCurrency()) !== null) {
                $exchange = ContainerDeposit::exchangeEnabled() ? max(0, (int)($data['exchange'] ?? 0)) : 0;
                $cart = sCart::getCartFor([$productId => [$optionId => $exchange > 0 ? ['quantity' => $quantity, 'exchange' => $exchange] : $quantity]]);
                $productsData = array_map(static fn (array $line) => $line + $physical, $cart['items']);
                $cost = $cart['totalSum'];
            }
        } elseif (($shortages = sCart::shortages()) !== []) {
            return self::outOfStock($shortages);
        }

        do {
            $identifier = Str::random(rand(32, 64));
        } while (sOrder::where('identifier', $identifier)->exists());

        $adminNotes = [
            [
                'comment' => "Quick order created by user " . implode(' ',
                    [
                        trim($userData['first_name']),
                        trim($userData['middle_name']),
                        trim($userData['last_name']),
                        trim($userData['phone']),
                        trim($userData['email']),
                    ]) . '.',
                'timestamp' => now()->toDateTimeString(),
                'user_id' => (int)$userData['id'],
            ]
        ];

        $history = [
            [
                'status' => sOrder::ORDER_STATUS_NEW,
                'timestamp' => now()->toDateTimeString(),
                'user_id' => 0,
            ]
        ];

        $order = new sOrder();
        $order->user_id = (int)$userData['id'];
        $order->identifier = $identifier;
        $order->user_info = $userData;
        $order->products = $productsData;
        $order->cost = $cost;
        $order->currency = sCommerce::currentCurrency();
        $order->lang = evo()->getLocale();
        $order->domain = trim((string)evo()->getConfig('site_key', 'default'));
        $order->is_quick = true;
        $order->manager_notes = $adminNotes;
        $order->history = $history;

        try {
            self::prepareNewOrder($order, $data, 'storefront_quick', $context);
            $schedule = PaymentSchedule::resolve($order);
        } catch (\InvalidArgumentException|CheckoutContextException $e) {
            return [
                'success' => false,
                'product' => max(0, $productId),
                'message' => $e->getMessage(),
            ];
        }
        if ($schedule) {
            $order->payment_info = ['schedule' => $schedule];
        }

        EventScope::run('storefront_quick', (int)$userData['id'], static function () use ($order): void {
            DB::transaction(function () use ($order): void {
                $order->save();
                self::assignBusinessReference($order);
                CheckoutSubmission::attach($order);
            });
        });
        PaymentView::remember($order);

        if ($productId === 0) {
            unset($_SESSION['sCheckout'], $_SESSION['sCart']);
        }

        evo()->logEvent(0, 1, "Order #{$order->id} successfully created.", "sCommerce: Order #{$order->id} By Click Created");
        Log::channel('scommerce')->info("Order By Click #{$order->id} successfully created.", ['order_id' => $order->id, 'total_cost' => $order->cost, 'user_id' => $order->user_id]);

        if (sCommerce::config('notifications.email_template_admin_fast_order_on', 0)) {
            self::notifyOrder($context, sCommerce::adminNotificationEmails(), 'notifications.email_template_admin_fast_order', $order);
        }

        if (sCommerce::config('notifications.email_template_customer_fast_order_on', 0)) {
            if (!empty($order->user_info['email'])) {
                self::notifyOrder($context, $order->user_info['email'], 'notifications.email_template_customer_fast_order', $order);
            }
        }

        return [
            'success' => true,
            'message' => self::orderSuccessMessage(),
            'order' => $order,
        ];
    }

    /**
     * Resolve the placement message while preserving the existing project override key.
     *
     * The translator's current/fallback locale wins, then its English override. If
     * the CMS has no fallback or an override is empty/malformed, bundled English
     * prevents returning a raw key after an order has already been saved. This does
     * not mutate the translator's locale or fallback, or imply payment confirmation.
     *
     * @return string Human-readable order placement message
     * @since 1.5.0
     */
    private static function orderSuccessMessage(): string
    {
        $key = 'sCommerce::order.success';
        foreach ([null, 'en'] as $locale) {
            $message = __($key, [], $locale);
            if (is_string($message) && trim($message) !== '' && $message !== $key) { return $message; }
        }
        $english = require dirname(__DIR__, 2) . '/lang/en/order.php';
        return $english['success'];
    }

    /**
     * Authorize a pay action and pass only persisted order data to its configured method.
     *
     * Account orders require their web owner; the opaque identifier is a guest order's
     * capability. URL/body method selectors must agree with the saved method. Client
     * totals, products, user data, metadata, context and payment requests are discarded.
     * Schedules and balance requests come from PaymentFlow; legacy partial payments
     * without ledger evidence and terminal financial states cannot be charged again.
     * Canceled, returned and deleted fulfillment states also prohibit a new payment.
     *
     * Gateways recheck under their own locks and reserve before external calls; this
     * method deliberately opens no encompassing transaction that could undo a durable
     * creation reservation. Boolean offline outcomes are normalized to the array contract.
     *
     * @param string|null $method Optional configured method key from the URL.
     * @param array<string, mixed> $data Request containing the opaque `order` identifier.
     * @return array<string, mixed> Payment outcome or a rejection before provider calls.
     */
    public function payOrder(?string $method, array $data): array
    {
        $notFound = ['success' => false, 'message' => __('sCommerce::global.order_not_found'), 'code' => 404];
        $nothingDue = ['success' => false, 'message' => __('sCommerce::global.payment_nothing_due'), 'code' => 409];
        $identifier = $data['order'] ?? null;
        if (!is_string($identifier) || $identifier === '' || strlen($identifier) > 128
            || preg_match('/[\x00-\x20\x7f]/', $identifier)) { return $notFound; }
        $orders = sOrder::whereIdentifier($identifier)->limit(2)->get();
        $order = $orders->count() === 1 ? $orders->first() : null;
        $actor = (int)evo()->getLoginUserID('web');
        if (!$order || ((int)$order->user_id !== 0 && (int)$order->user_id !== $actor)) { return $notFound; }
        if (!$order->allowsPaymentCollection()) { return $nothingDue; }

        $info = is_array($order->payment_info) ? $order->payment_info : [];
        $savedMethod = $info['method'] ?? null;
        if (!is_string($savedMethod) || $savedMethod === '' || strlen($savedMethod) > 128) { return $nothingDue; }
        foreach ([$method, $data['payment_method'] ?? null] as $selector) {
            if ($selector !== null && $selector !== '' && $selector !== $savedMethod) { return $nothingDue; }
        }
        $paymentMethod = $this->paymentMethods[$savedMethod] ?? null;
        if (!$paymentMethod || $paymentMethod->getIdentifier() !== $savedMethod) {
            return ['success' => false, 'message' => 'Payment method not found or invalid.', 'code' => 404];
        }
        $supportsParts = PaymentSchedule::supports($paymentMethod);
        if (PaymentSchedule::of($order) && !$supportsParts) {
            return [
                'success' => false,
                'message' => __('sCommerce::global.payment_schedule_unsupported'),
                'code' => 422,
            ];
        }
        $status = (int)$order->payment_status;
        if (in_array($status, [sOrder::PAYMENT_STATUS_PAID, sOrder::PAYMENT_STATUS_REFUND_REQUESTED,
            sOrder::PAYMENT_STATUS_REFUNDED, sOrder::PAYMENT_STATUS_PARTIALLY_REFUNDED, sOrder::PAYMENT_STATUS_DISPUTED,
            sOrder::PAYMENT_STATUS_PENDING_VERIFICATION], true)) {
            return $nothingDue;
        }
        $summary = (new PaymentFlow())->summary($order);
        $fullCostAllocated = !$supportsParts && ($summary->allocatedMinor() > 0
            || in_array($status, [sOrder::PAYMENT_STATUS_PARTIALLY_PAID, sOrder::PAYMENT_STATUS_AUTHORIZED], true));
        $unknownLegacyAmount = $supportsParts && (($status === sOrder::PAYMENT_STATUS_PARTIALLY_PAID && $summary->capturedMinor === 0)
            || ($status === sOrder::PAYMENT_STATUS_AUTHORIZED && $summary->authorizedMinor === 0));
        if ($summary->totalMinor <= 0 || $summary->refundedMinor > 0 || $summary->disputed || $summary->unresolvedLegacyRefunds > 0
            || $fullCostAllocated || $unknownLegacyAmount) { return $nothingDue; }

        $paymentData = $order->toArray();
        $paymentData['order'] = $order->identifier;
        $paymentData['payment_method'] = $savedMethod;
        $paymentData['payment'] = $info;
        $paymentData['checkout_context'] = CheckoutContext::of($order);
        unset($paymentData['payment_request']);
        if ($supportsParts) {
            $installment = PaymentSchedule::nextPayment($order, $summary);
            if (!$installment || !PaymentSchedule::isDue($installment, $order)) {
                return [
                    'success' => false,
                    'message' => __('sCommerce::global.payment_nothing_due'),
                    'code' => 409,
                ];
            }
            $paymentData['payment_request'] = PaymentSchedule::paymentRequest($order, $installment);
        }

        if (method_exists($paymentMethod, 'processPayment')) {
            $outcome = EventScope::run('storefront_pay', $actor, fn () => $paymentMethod->processPayment($paymentData));
            if (is_array($outcome)) { $outcome['success'] = (bool)($outcome['success'] ?? true); }
            if (is_array($outcome) && !$outcome['success']) {
                // A failed or stale creation can carry internal reconciliation proof.
                // Keep that in storage; a pay response exposes only the error contract.
                return array_intersect_key($outcome, array_flip(['success', 'code', 'error_code', 'message']));
            }
            return is_array($outcome) ? $outcome : ($outcome === true ? ['success' => true, 'code' => 200] : $nothingDue);
        }

        return [
            'success' => false,
            'message' => 'Payment method does not support processing.',
            'code' => 501,
        ];
    }

    /**
     * Register a delivery method.
     *
     * Adds a delivery method instance to the list of available methods.
     *
     * @param \Seiger\sCommerce\Interfaces\DeliveryMethodInterface $method The delivery method instance.
     */
    public function registerDeliveryMethod(DeliveryMethodInterface $method): void
    {
        $this->deliveryMethods[$method->getName()] = $method;
    }

    /**
     * Register a payment method.
     *
     * Adds a payment method instance to the list of available methods.
     *
     * @param \Seiger\sCommerce\Interfaces\PaymentMethodInterface $method The payment method instance.
     */
    public function registerPaymentMethod(PaymentMethodInterface $method): void
    {
        $this->paymentMethods[$method->getIdentifier()] = $method;
    }

    /** Manager choices need only identifiers and labels, without rendering checkout widgets or quoting delivery. */
    public function methodTitles(bool $payment): array
    {
        if (!sCommerce::config($payment ? 'basic.payments_on' : 'basic.deliveries_on', 1)) {
            return [];
        }

        $titles = [];
        foreach (($payment ? $this->paymentMethods : $this->deliveryMethods) as $key => $method) {
            $titles[$key] = $method->getTitle();
        }
        return $titles;
    }

    /**
     * Re-price the checkout lines with current prices, publication and stock before the order is saved.
     *
     * The checkout keeps the lines priced when it started. When a line, its quantity, the currency
     * or the total differs from the current catalog, the lines are replaced with current ones and
     * the attempt fails with `cart_changed`, so the customer confirms the new total.
     *
     * @return array<string, mixed>|null Failure response, or null when the order may be saved.
     */
    private function refreshProducts(): ?array
    {
        $lineKey = static fn (array $line, int $productId, int $optionId): string => is_string($line['line_key'] ?? null) ? $line['line_key'] : $productId . ':' . $optionId;
        $cartData = [];
        $stored = [];
        foreach ($this->orderData['products'] as $line) {
            $productId = is_array($line) ? (int)($line['product_id'] ?? $line['id'] ?? 0) : 0;
            $optionId = is_array($line) ? (int)($line['option_id'] ?? 0) : 0;
            $quantity = is_array($line) ? (int)($line['quantity'] ?? 0) : 0;
            $stored[] = [is_array($line) ? $lineKey($line, $productId, $optionId) : '', $quantity];
            if ($productId > 0 && $quantity > 0) {
                // Parts of a split cart entry add up to the entry again.
                $entry = $cartData[$productId][$optionId] ?? ['quantity' => 0, 'exchange' => 0];
                $cartData[$productId][$optionId] = ['quantity' => $entry['quantity'] + $quantity,
                    'exchange' => $entry['exchange'] + (int)($line['exchange_quantity'] ?? 0)];
            }
        }
        foreach ($cartData as $productId => $entries) {
            foreach ($entries as $optionId => $entry) {
                $cartData[$productId][$optionId] = $entry['exchange'] > 0 ? $entry : $entry['quantity'];
            }
        }

        if (($shortages = sCart::shortages($cartData)) !== []) {
            return self::outOfStock($shortages);
        }

        $cart = sCart::getCartFor($cartData);
        // A changed split, e.g. a stock lot sold out meanwhile, changes the line keys.
        $current = array_map(static fn (array $line) => [$lineKey($line, (int)$line['product_id'], (int)$line['option_id']), (int)$line['quantity']], $cart['items']);
        sort($stored);
        sort($current);
        $currency = sCommerce::currentCurrency();
        if ($current !== $stored || ($this->orderData['currency'] ?? $currency) !== $currency
            || abs((float)$cart['totalSum'] - (float)($this->orderData['cost'] ?? 0)) >= 0.005) {
            $this->orderData['products'] = $cart['items'];
            $this->orderData['cost'] = $cart['totalSum'];
            $this->orderData['currency'] = $currency;
            $_SESSION['sCheckout'] = $this->orderData;

            return [
                'success' => false,
                'message' => __('sCommerce::global.checkout_cart_changed'),
                'error_code' => 'cart_changed',
                'products' => $cart['items'],
                'cost' => $cart['totalSum'],
            ];
        }
        $this->orderData['products'] = $cart['items'];

        return null;
    }

    /**
     * Delivery method chosen in the checkout data while a delivery is needed.
     */
    private function selectedDeliveryMethod(): ?DeliveryMethodInterface
    {
        $method = $this->orderData['delivery']['method'] ?? null;

        return $this->requiresDelivery() && is_string($method) ? ($this->deliveryMethods[$method] ?? null) : null;
    }

    /**
     * Preview a candidate method with its current admitted address, without selecting it.
     *
     * Switching methods drops the old delivery branch just as setOrderData() does.
     * Partial validation permits an unfinished address; supplied values still obey the
     * method/extension rules. Final checkout validates and quotes again after cart refresh.
     * No delivery is charged for a cart that does not require shipping.
     *
     * @return array{cost: float, currency: string} Finite amount in the checkout currency.
     * @throws \Throwable For invalid present address fields or an unavailable provider quote.
     * @since 1.5.0
     */
    private function deliveryQuote(DeliveryMethodInterface $method): array
    {
        $currency = $this->deliveryCurrency();
        if (!$this->requiresDelivery()) {
            return ['cost' => 0.0, 'currency' => $currency];
        }
        $data = $this->orderData;
        $name = $method->getName();
        if (($data['delivery']['method'] ?? null) !== $name) {
            $data['delivery'] = [];
        }
        $data['delivery']['method'] = $name;
        $rules = DeliveryInput::rules($this->getValidationRules($data), $name, array_keys($this->deliveryMethods), true);
        $validated = Validator::make($data, DeliveryInput::partialRules($rules))->validate();
        $data['delivery'] = DeliveryInput::project($validated['delivery'] ?? [], $rules, $name);

        return ['cost' => $this->deliveryCost($method, $data), 'currency' => $currency];
    }

    /**
     * Normalized target currency for delivery quotes and the final checkout charge.
     *
     * The order currency is server-owned; a missing legacy snapshot uses the shop's
     * current currency. Provider settings must not replace this response field.
     *
     * @since 1.5.0
     */
    private function deliveryCurrency(): string
    {
        return strtoupper(trim((string)($this->orderData['currency'] ?? '')))
            ?: strtoupper(trim((string)sCommerce::currentCurrency()));
    }

    /**
     * Delivery cost in the order currency, shared by previews, setter and final checkout.
     *
     * A method states its cost in its settings-row currency (`getCostCurrency()`),
     * else in the main shop currency. Negative/non-finite source or converted costs
     * count as zero. Rounding occurs once after conversion, never in the frontend.
     *
     * @param array<string, mixed>|null $data Projected preview data, or the current validated checkout.
     */
    private function deliveryCost(DeliveryMethodInterface $method, ?array $data = null): float
    {
        $cost = (float)$method->calculateCost($data ?? $this->orderData);
        if (!is_finite($cost) || $cost <= 0) {
            return 0.0;
        }
        $from = method_exists($method, 'getCostCurrency') ? strtoupper(trim((string)$method->getCostCurrency())) : '';
        $from = $from !== '' ? $from : strtoupper(trim((string)sCommerce::config('basic.main_currency', 'USD')));
        $to = $this->deliveryCurrency();

        $converted = $from === $to ? $cost : (float)sCommerce::convertPriceNumber($cost, $from, $to);
        return is_finite($converted) && $converted > 0 ? round($converted, 2) : 0.0;
    }

    /**
     * Failure response for lines with less stock than ordered.
     *
     * @param list<string> $titles Product titles.
     */
    private static function outOfStock(array $titles): array
    {
        return [
            'success' => false,
            'message' => __('sCommerce::global.product_title_is_out_of_stock', ['title' => implode(', ', $titles)]),
            'error_code' => 'out_of_stock',
        ];
    }

    /**
     * Load order data from the session or database.
     *
     * @return array The order data.
     */
    protected function loadOrderData(): array
    {
        return $_SESSION['sCheckout'] ?? [];
    }

    /**
     * Load delivery methods from the database.
     *
     * Dynamically loads delivery method classes and registers them if they implement
     * the `DeliveryMethodInterface`.
     */
    protected function loadDeliveryMethods(): void
    {
        $methods = sDeliveryMethod::active()->orderBy('position')->get();

        foreach ($methods as $method) {
            if (isset($this->deliveryMethods[$method->name])) {
                continue;
            }

            if (class_exists($method->class)) {
                $className = $method->class;
                $instance = new $className();

                if ($instance instanceof DeliveryMethodInterface) {
                    $this->registerDeliveryMethod($instance);
                }
            }
        }
    }

    /**
     * Load payment methods from the database.
     *
     * Dynamically loads payment method classes and registers them if they implement
     * the `PaymentMethodInterface`.
     */
    protected function loadPaymentMethods(): void
    {
        $methods = sPaymentMethod::active()->orderBy('position')->get();

        foreach ($methods as $method) {
            if (isset($this->paymentMethods[$method->name . $method->identifier])) {
                continue;
            }

            if (class_exists($method->class)) {
                $className = $method->class;
                $instance = new $className($method->identifier);

                if ($instance instanceof PaymentMethodInterface) {
                    $this->registerPaymentMethod($instance);
                }
            }
        }
    }

    /**
     * Save the order to the database and return the order model.
     *
     * This method processes the order data stored in `$this->orderData` and saves it as a new record
     * in the `s_orders` table. It ensures the `identifier` is unique to avoid conflicts.
     * The checkout context is stored in `meta.integration`, tax data from `sCommerce.ResolveOrderTaxes`
     * in the lines and `totals`, and the payment schedule from `sCommerce.ResolvePaymentSchedule`
     * in `payment_info.schedule`.
     *
     * @return \Seiger\sCommerce\Models\sOrder The newly created order model.
     * @throws \InvalidArgumentException When the schedule is invalid or the payment method does not support installments.
     * @throws CheckoutContextException When the context cannot be resolved or stored.
     */
    protected function saveOrder(): sOrder
    {
        do {
            $identifier = Str::random(rand(32, 64));
        } while (sOrder::where('identifier', $identifier)->exists());

        $history = [
            [
                'status' => sOrder::ORDER_STATUS_NEW,
                'timestamp' => now()->toDateTimeString(),
                'user_id' => 0,
            ]
        ];

        $order = new sOrder();
        $order->user_id = $this->orderData['user']['id'] ?? 0;
        $order->user_info = $this->orderData['user'] ?? [];
        $order->delivery_info = $this->orderData['delivery'] ?? [];
        $order->payment_info = $this->orderData['payment'] ?? [];
        $order->products = $this->orderData['products'] ?? [];
        $order->cost = $this->orderData['cost'] ?? 0;
        $order->currency = $this->orderData['currency'] ?? sCommerce::currentCurrency();
        $order->status = sOrder::ORDER_STATUS_NEW;
        $order->do_not_call = intval($this->orderData['do_not_call'] ?? 0);
        $order->comment = $this->orderData['comment'] ?? '';
        if (Schema::hasColumn((new sOrder)->getTable(), 'marketing')) {
            $order->marketing = sCommerce::marketingTags() ?: null;
        }
        $order->lang = evo()->getLocale();
        $order->domain = trim((string)evo()->getConfig('site_key', 'default'));
        $order->identifier = $identifier;
        $order->history = $history;

        $context = $this->checkoutContext ?: CheckoutContext::resolve($this->orderData, 'storefront', self::trustedActorId());
        self::prepareNewOrder($order, $this->orderData, 'storefront', $context);

        $schedule = PaymentSchedule::resolve($order);
        if ($schedule) {
            $paymentMethod = $this->paymentMethods[$this->orderData['payment']['method'] ?? ''] ?? null;
            if (sCommerce::config('basic.payments_on', 1) == 1 && !PaymentSchedule::supports($paymentMethod)) {
                throw new \InvalidArgumentException(__('sCommerce::global.payment_schedule_unsupported'));
            }
            $paymentInfo = is_array($order->payment_info) ? $order->payment_info : [];
            $order->payment_info = array_merge($paymentInfo, ['schedule' => $schedule]);
        }

        DB::transaction(function () use ($order): void {
            $order->save();
            self::assignBusinessReference($order);
            CheckoutSubmission::attach($order);
        });

        $_SESSION['orderNumber'] = $order->id;

        return $order;
    }

    /**
     * Bind the checkout context and collect tax data and project fields of an unsaved order.
     *
     * `sCommerce.BeforeOrderCreate` listeners may set order attributes, e.g. `meta.booking`;
     * they cannot change `meta.integration`.
     *
     * @param array<string, mixed> $data Checkout data of the order.
     * @param array<string, mixed> $context Resolved checkout context.
     * @throws CheckoutContextException When a test context cannot be stored.
     */
    private static function prepareNewOrder(sOrder $order, array $data, string $source, array $context): void
    {
        $canStore = $order->hasOptionalColumn('meta');
        if (!$canStore && ($context['environment'] ?? CheckoutContext::LIVE) !== CheckoutContext::LIVE) {
            Log::channel('scommerce')->error('sCommerce cannot store a test checkout context: run the sCommerce migrations', ['source' => $source]);
            throw new CheckoutContextException(__('sCommerce::global.checkout_context_unavailable'));
        }
        if ($canStore) {
            CheckoutContext::apply($order, $context);
        }
        // VAT display values depend on the visitor's mode and the cart entry quantity is a cart control; they are not order data.
        if (is_array($order->products)) {
            $display = array_flip([...VatDisplay::keys(), CartLineParts::CART_QUANTITY]);
            $order->products = OrderTaxes::applyRetailExcise(array_map(static fn ($line) => is_array($line) ? array_diff_key($line, $display) : $line, $order->products));
        }

        OrderTaxes::apply($order, $source);
        Event::dispatch('sCommerce.BeforeOrderCreate', [['order' => $order, 'data' => CheckoutContext::withoutClientFlags($data), 'source' => $source]]);

        if ($canStore) {
            CheckoutContext::apply($order, $context);
        } elseif ($order->meta !== null) {
            Log::channel('scommerce')->warning('sCommerce order meta was not stored: run the sCommerce migrations', ['source' => $source]);
            $order->offsetUnset('meta');
        }
    }

    /**
     * Send an order notification; a test order reaches only the context's test recipients.
     *
     * @param array<string, mixed> $context Checkout context of the order.
     * @param string|array<int, string> $recipients Live recipients.
     */
    private static function notifyOrder(array $context, string|array $recipients, string $templateKey, sOrder $order): void
    {
        $recipients = CheckoutContext::recipients($context, $recipients);
        if ($recipients === [] || $recipients === '') {
            return;
        }

        sCommerce::notifyEmail($recipients, sCommerce::config($templateKey, ''), ['order' => $order]);
    }

    /**
     * Authenticated web or manager user of the request; never taken from posted data.
     */
    private static function trustedActorId(): int
    {
        return (int)(evo()->getLoginUserID('web') ?: evo()->getLoginUserID('mgr'));
    }

    /**
     * Assign an immutable business reference after the order receives its database id.
     *
     * The reference is derived from the persisted order id and written only when empty.
     * This keeps local checkout numbering stable while still allowing collision fallback
     * against existing imported references.
     *
     * @since 1.0.12
     * @param sOrder $order Persisted order model.
     */
    private static function assignBusinessReference(sOrder $order): void
    {
        if (!empty($order->reference)) {
            return;
        }

        /** @var \Seiger\sCommerce\Services\OrderReferenceGenerator $gen */
        $gen = app(\Seiger\sCommerce\Services\OrderReferenceGenerator::class);
        $reference = $gen->generate(is_numeric($order->id) ? (int)$order->id : null);

        if ($reference === '') {
            return;
        }

        $order->reference = $reference;
        $order->save();
    }

    private static function resolveProductPricing(object $product, int $optionId = 0): array
    {
        $priceMode = static::resolveProductPriceMode($product, $optionId);
        return app(sPriceResolver::class)->resolve($product, sCommerce::currentCurrency(), $priceMode, $optionId);
    }

    private static function resolveProductPriceMode(object $product, int $optionId = 0): string
    {
        $priceMode = static::getSessionPriceMode();

        foreach (Event::dispatch('sCommerce.ResolveProductPriceMode', [[
            'product' => $product,
            'optionId' => $optionId,
            'priceMode' => $priceMode,
        ]]) as $override) {
            if (is_string($override) && trim($override) !== '') {
                $priceMode = static::normalizePriceMode($override);
                break;
            }
        }

        return $priceMode;
    }

    private static function getSessionPriceMode(): string
    {
        $sessionPriceMode = is_array($_SESSION['sCommerce'] ?? null)
            ? ($_SESSION['sCommerce']['priceMode'] ?? null)
            : null;

        return static::normalizePriceMode(
            (string)($sessionPriceMode ?? $_SESSION['sCommercePriceMode'] ?? 'auto')
        );
    }

    private static function normalizePriceMode(string $priceMode = 'auto'): string
    {
        $priceMode = strtolower(trim($priceMode));

        return in_array($priceMode, ['wholesale', 'opt'], true) ? 'wholesale' : 'auto';
    }
}
