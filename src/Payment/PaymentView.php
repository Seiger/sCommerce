<?php namespace Seiger\sCommerce\Payment;

use Seiger\sCommerce\Checkout\CheckoutContext;
use Seiger\sCommerce\Facades\sCommerce;
use Seiger\sCommerce\Interfaces\PaymentMethodInterface;
use Seiger\sCommerce\Models\sOrder;

/**
 * Read-only admission and persisted payment data for storefront renderers.
 * Guest lookup hints are not capabilities: authorization comes from the actual
 * request's opaque key or a bounded receipt issued by this session's checkout.
 * No provider request, financial mutation or session grant occurs during rendering.
 * @since 1.5.0
 */
final class PaymentView
{
    private const SESSION_KEY = 'sCommercePaymentViews';
    private const MAX_RECEIPTS = 20;

    /**
     * Resolve a saved order and authorize its web owner or guest capability.
     * Array totals, payment metadata and numeric IDs supply no authority. An
     * explicitly wrong request key is rejected even when a session receipt exists.
     * @param int|string|array<string, mixed> $data Lookup hints only.
     * @param string|null $method Exact configured method for direct gateway calls.
     * @return sOrder|null Authorized current model, never a caller-provided object.
     * @since 1.5.0
     */
    public static function order(int|string|array $data, ?string $method = null): ?sOrder
    {
        if (is_int($data)) {
            if ($data < 1) { return null; }
            $orders = sOrder::whereKey($data)->limit(2)->get();
        } else {
            $key = is_array($data) ? ($data['identifier'] ?? $data['order'] ?? null) : $data;
            if (!self::key($key) || (is_array($data) && isset($data['identifier'], $data['order']) && $data['identifier'] !== $data['order'])) { return null; }
            $orders = sOrder::whereIdentifier($key)->limit(2)->get();
        }
        if ($orders->count() !== 1) { return null; }
        $order = $orders->first();
        if (!self::key($order->identifier)) { return null; }
        if (is_int($data) && sOrder::whereIdentifier($order->identifier)->limit(2)->get()->count() !== 1) { return null; }
        if ($method !== null && ($order->payment_info['method'] ?? null) !== $method) { return null; }
        $input = request()->all();
        $hasRequestKey = array_key_exists('order', $input);
        if ($hasRequestKey && (!self::key($input['order']) || !hash_equals((string)$order->identifier, $input['order']))) { return null; }
        if ((int)$order->user_id !== 0) {
            return (int)$order->user_id === (int)evo()->getLoginUserID('web') ? $order : null;
        }
        if ($hasRequestKey) { return $order; }
        $receipts = $_SESSION[self::SESSION_KEY] ?? [];
        $receipt = is_array($receipts) ? ($receipts[(int)$order->id] ?? null) : null;
        return is_string($receipt) && hash_equals(hash('sha256', (string)$order->identifier), $receipt) ? $order : null;
    }

    /**
     * Issue a bounded session receipt only after a successful explicit order save.
     * Callers must pass the order just created by this checkout, never an order
     * found from request IDs. Account orders continue to require their web owner.
     * @since 1.5.0
     */
    public static function remember(sOrder $order): void
    {
        if (!$order->exists || (int)$order->user_id !== 0 || !self::key($order->identifier)) { return; }
        $receipts = $_SESSION[self::SESSION_KEY] ?? [];
        $receipts = is_array($receipts) ? $receipts : [];
        unset($receipts[(int)$order->id]);
        $receipts[(int)$order->id] = hash('sha256', $order->identifier);
        $_SESSION[self::SESSION_KEY] = array_slice($receipts, -self::MAX_RECEIPTS, null, true);
    }

    /**
     * Build read-only renderer data and an exact due installment from the ledger.
     * Paid/returned/disputed/unknown financial states never expose an action.
     * Only methods honoring payment_request may show an unpaid partial balance.
     * Closed fulfillment states never expose new payment instructions.
     * @return array<string, mixed>|null Stored fields and trusted due data, or no action.
     * @since 1.5.0
     */
    public static function data(sOrder $order, PaymentMethodInterface $method): ?array
    {
        if (!$order->allowsPaymentCollection() || (int)sCommerce::config('basic.payments_on', 1) !== 1 || !$method->isActive()
            || ($order->payment_info['method'] ?? null) !== $method->getIdentifier()) { return null; }
        $status = (int)$order->payment_status;
        if (in_array($status, [sOrder::PAYMENT_STATUS_PAID, sOrder::PAYMENT_STATUS_REFUND_REQUESTED,
            sOrder::PAYMENT_STATUS_REFUNDED, sOrder::PAYMENT_STATUS_PARTIALLY_REFUNDED, sOrder::PAYMENT_STATUS_DISPUTED,
            sOrder::PAYMENT_STATUS_PENDING_VERIFICATION], true)) { return null; }
        $supportsParts = PaymentSchedule::supports($method);
        if (PaymentSchedule::of($order) && !$supportsParts) { return null; }
        $summary = (new PaymentFlow())->summary($order);
        $fullCostAllocated = !$supportsParts && ($summary->allocatedMinor() > 0
            || in_array($status, [sOrder::PAYMENT_STATUS_PARTIALLY_PAID, sOrder::PAYMENT_STATUS_AUTHORIZED], true));
        $unknownAmount = $supportsParts && (($status === sOrder::PAYMENT_STATUS_PARTIALLY_PAID && $summary->capturedMinor === 0)
            || ($status === sOrder::PAYMENT_STATUS_AUTHORIZED && $summary->authorizedMinor === 0));
        if ($summary->totalMinor <= 0 || $summary->refundedMinor > 0 || $summary->disputed || $summary->unresolvedLegacyRefunds > 0
            || $fullCostAllocated || $unknownAmount) { return null; }
        $data = $order->toArray();
        unset($data['payment_request']);
        $data['order'] = $order->identifier;
        $data['payment'] = $order->payment_info;
        $data['payment_method'] = $method->getIdentifier();
        $data['checkout_context'] = CheckoutContext::of($order);
        if ($supportsParts) {
            $installment = PaymentSchedule::nextPayment($order, $summary);
            if (!$installment || !PaymentSchedule::isDue($installment, $order)) { return null; }
            $data['payment_request'] = PaymentSchedule::paymentRequest($order, $installment);
        }
        return $data;
    }

    /**
     * Render an admitted order's saved provider URL or local CSRF preparation form.
     * Call only after order()/data(); a provider adapter must validate any supplied
     * URL against its documented origin. This helper neither creates nor polls payment.
     * @since 1.5.0
     */
    public static function action(sOrder $order, PaymentMethodInterface $method, ?string $url = null): string
    {
        $label = htmlspecialchars(__('sCommerce::global.payment_view_pay'), ENT_QUOTES, 'UTF-8');
        if ($url !== null) { return '<a class="btn btn-primary" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">' . $label . '</a>'; }
        $action = route('sCommerce.payOrder', ['method' => $method->getIdentifier()]);
        return '<form method="post" action="' . htmlspecialchars($action, ENT_QUOTES, 'UTF-8') . '">' . csrf_field()
            . '<input type="hidden" name="order" value="' . htmlspecialchars($order->identifier, ENT_QUOTES, 'UTF-8') . '">'
            . '<button type="submit" class="btn btn-primary">' . $label . '</button></form>';
    }

    /** Accept an opaque key without normalization, array coercion or control bytes. @since 1.5.0 */
    private static function key(mixed $key): bool
    {
        return is_string($key) && $key !== '' && strlen($key) <= 128 && !preg_match('/[\x00-\x20\x7f]/', $key);
    }
}
