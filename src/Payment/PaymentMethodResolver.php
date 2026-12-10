<?php namespace Seiger\sCommerce\Payment;

use Illuminate\Support\Facades\Log;
use Seiger\sCommerce\Interfaces\PaymentMethodInterface;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Models\sOrderPayment;
use Seiger\sCommerce\Models\sPaymentOperation;
use Seiger\sCommerce\Models\sPaymentMethod;

/**
 * Resolves configured payment instances, including inactive rows:
 * refunds, settlements and webhooks continue after a method is disabled.
 * Ledger-row operations use immutable method key/id bindings, never the current
 * order selector. An unbound legacy provider must identify exactly one row.
 *
 * @since 1.5.0
 */
final class PaymentMethodResolver
{
    /** @var array<string, PaymentMethodInterface|null> Instances by method key for this request. */
    private static array $instances = [];

    /**
     * Payment method of an order, from `payment_info.method`.
     *
     * @since 1.5.0
     */
    public static function forOrder(sOrder $order): ?PaymentMethodInterface
    {
        $info = is_array($order->payment_info) ? $order->payment_info : [];

        return is_string($info['method'] ?? null) ? self::forKey($info['method']) : null;
    }

    /**
     * Trusted method key and database id attached to a money fact, or no valid binding.
     *
     * @return array{method_key: string, method_id: int}|null
     * @since 1.5.0
     */
    public static function reference(sOrderPayment $payment): ?array
    {
        $metadata = PaymentFlow::normalizeMetadata($payment->getAttributes()['metadata'] ?? null);
        $context = $metadata[PaymentFlow::CONTEXT_KEY] ?? [];
        if (!is_array($context)) { return null; }
        if (!is_string($context['method_key'] ?? null) || $context['method_key'] === ''
            || filter_var($context['method_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            return null;
        }
        return ['method_key' => $context['method_key'], 'method_id' => (int)$context['method_id']];
    }

    /**
     * Resolve credentials for this ledger row. Missing/replaced/ambiguous instances fail closed.
     *
     * Namespaced providers need an explicit binding. Legacy fallback matches the provider
     * name only when exactly one configured row exists, including inactive rows.
     *
     * @since 1.5.0
     */
    public static function forPayment(sOrderPayment $payment): ?PaymentMethodInterface
    {
        $metadata = PaymentFlow::normalizeMetadata($payment->getAttributes()['metadata'] ?? null);
        $context = $metadata[PaymentFlow::CONTEXT_KEY] ?? [];
        if (!is_array($context)) { return null; }
        if (array_key_exists('method_key', $context) || array_key_exists('method_id', $context)) {
            return self::fromReference(self::reference($payment));
        }
        $rows = sPaymentMethod::query()->get()->filter(static fn (sPaymentMethod $row) => strtolower((string)$row->name) === (string)$payment->provider);
        if ($rows->count() !== 1) { return null; }
        $row = $rows->first();
        return self::fromReference(['method_key' => (string)$row->name . (string)$row->identifier, 'method_id' => (int)$row->id]);
    }

    /**
     * Resume through the same instance reserved when the operation was claimed.
     *
     * A later order method switch or added account cannot redirect an uncertain request.
     * Old operations without a snapshot use the ledger's fail-closed resolver.
     *
     * @since 1.5.0
     */
    public static function forOperation(sPaymentOperation $operation): ?PaymentMethodInterface
    {
        $payment = sOrderPayment::query()->find($operation->payment_id);
        if (!$payment || (int)$payment->order_id !== (int)$operation->order_id) { return null; }
        $context = is_array($operation->context) ? $operation->context : [];
        if (!array_key_exists('method_key', $context) && !array_key_exists('method_id', $context)) { return self::forPayment($payment); }
        $reference = self::reference($payment);
        if ($reference !== null && ($reference['method_key'] !== ($context['method_key'] ?? null) || $reference['method_id'] !== ($context['method_id'] ?? null))) { return null; }
        return self::fromReference($context);
    }

    /**
     * Check a saved key and id together so deleting/recreating a key cannot select a new account.
     *
     * @param array<string, mixed>|null $reference Trusted ledger/operation context.
     * @since 1.5.0
     */
    private static function fromReference(?array $reference): ?PaymentMethodInterface
    {
        if (!is_string($reference['method_key'] ?? null) || !is_int($reference['method_id'] ?? null)) { return null; }
        $row = sPaymentMethod::query()->find($reference['method_id']);
        if (!$row || (string)$row->name . (string)$row->identifier !== $reference['method_key']) { return null; }
        $method = self::forKey($reference['method_key']);
        return $method && $method->getId() === $reference['method_id'] ? $method : null;
    }

    /**
     * Payment method by checkout key: method name followed by the row identifier.
     * Concatenated-key collisions and duplicate rows are ambiguous and return null.
     *
     * @since 1.5.0
     */
    public static function forKey(string $key): ?PaymentMethodInterface
    {
        if ($key === '') {
            return null;
        }
        if (array_key_exists($key, self::$instances)) {
            return self::$instances[$key];
        }

        $rows = sPaymentMethod::query()->get()->filter(static fn (sPaymentMethod $row) => $row->name . $row->identifier === $key);
        if ($rows->count() !== 1) { return self::$instances[$key] = null; }
        $row = $rows->first();
        $className = trim((string)($row->class ?? ''));
        $instance = null;
        if ($className !== '' && class_exists($className)) {
            try {
                $candidate = new $className((string)$row->identifier);
                $instance = $candidate instanceof PaymentMethodInterface && $candidate->getIdentifier() === $key
                    && $candidate->getId() === (int)$row->id ? $candidate : null;
            } catch (\Throwable $exception) {
                Log::channel('scommerce')->warning('sCommerce payment method could not be instantiated', ['method' => $key, 'error' => $exception->getMessage()]);
            }
        }

        return self::$instances[$key] = $instance;
    }

    /**
     * Forget instances, e.g. after settings change in a long-running worker.
     *
     * @since 1.5.0
     */
    public static function flush(): void
    {
        self::$instances = [];
    }
}
