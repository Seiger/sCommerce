<?php namespace Seiger\sCommerce\Checkout;

use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Payment\PaymentView;
use Seiger\sCommerce\Services\StorefrontGuard;

/**
 * At-most-once execution for opt-in checkout keys scoped to a trusted session and actor.
 *
 * The reservation commits before execution; the order link commits with the order.
 * Pending/uncertain attempts never expire or take over automatically: a provider
 * may already have accepted a request. Notifications/events remain best effort.
 * Unkeyed callers retain the legacy flow during migration.
 *
 * @since 1.5.0
 */
final class CheckoutSubmission
{
    private static ?string $activeId = null;

    /** Detect explicit opt-in, including malformed keys that must fail closed. @since 1.5.0 */
    public static function hasKey(): bool
    {
        return request()->headers->has('Idempotency-Key') || request()->request->has('idempotency_key') || request()->isJson() && request()->json()->has('idempotency_key');
    }

    /**
     * Claim one logical submit or replay its result without invoking checkout again.
     *
     * Input is the submitted request, not mutable session checkout data. Reusing a
     * key after editing that session still refers to the original saved order.
     * A new intent needs a new key. Raw keys/session IDs are never persisted.
     *
     * @param string $kind Server-defined checkout route kind.
     * @param array $input HTTP input used to detect incompatible key reuse.
     * @param callable(): array $execute The existing checkout implementation.
     * @return array Checkout result, optionally with idempotent_replay/http_status.
     * @since 1.5.0
     */
    public static function run(string $kind, array $input, callable $execute): array
    {
        if (!self::hasKey()) { return $execute(); }
        $key = request()->headers->has('Idempotency-Key') ? request()->header('Idempotency-Key') : request()->input('idempotency_key');
        if (!is_string($key) || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{15,127}$/D', $key)) {
            return self::error('checkout_submission_invalid', 422);
        }
        $identity = session_id();
        if ($identity === '' && request()->hasSession()) { $identity = request()->session()->getId(); }
        // Minimal Evolution bootstraps can expose only the server session token.
        if ($identity === '' && is_string($_SESSION['_token'] ?? null)) { $identity = $_SESSION['_token']; }
        if ($identity === '' || self::$activeId !== null) { return self::error('checkout_submission_unavailable', 503); }
        $actor = (int)(evo()->getLoginUserID('web') ?: evo()->getLoginUserID('mgr'));
        $id = hash('sha256', $identity . "\0" . $actor . "\0" . evo()->getConfig('site_key', 'default') . "\0" . $key);
        unset($input['_token'], $input['idempotency_key']);
        try {
            $hash = hash('sha256', json_encode(self::canonical($input), JSON_THROW_ON_ERROR));
            $db = (new sOrder())->getConnection();
            if ($db->transactionLevel() !== 0) { return self::error('checkout_submission_unavailable', 503); }
            $existing = $db->table('s_checkout_submissions')->useWritePdo()->where('id', $id)->first();
            if ($existing) { return self::replay($existing, $kind, $hash); }
            if (!StorefrontGuard::orderAllowed()) { return self::error('order_rate_limited', 429); }
            $claimed = $db->table('s_checkout_submissions')->insertOrIgnore([
                'id' => $id, 'kind' => $kind, 'request_hash' => $hash, 'state' => 'processing',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            if (!$claimed) {
                $existing = $db->table('s_checkout_submissions')->useWritePdo()->where('id', $id)->first();
                return $existing ? self::replay($existing, $kind, $hash) : self::error('checkout_submission_unavailable', 503);
            }
            // Charge new reservations, including validation failures, to bound receipt growth.
            StorefrontGuard::orderPlaced();
        } catch (\Throwable) {
            // Missing migration, malformed JSON or an unavailable DB must never fall through to execution.
            return self::error('checkout_submission_unavailable', 503);
        }

        self::$activeId = $id;
        try {
            try { $result = $execute(); }
            catch (\Throwable) { $result = self::error('checkout_submission_reconcile', 409); }
            $receipt = $db->table('s_checkout_submissions')->useWritePdo()->where('id', $id)->first();
            if ($receipt->order_id && !(($result['order'] ?? null) instanceof sOrder)) {
                $result = self::error('checkout_submission_reconcile', 409);
                $result['order'] = sOrder::query()->useWritePdo()->find($receipt->order_id);
            }
            if (($result['order'] ?? null) instanceof sOrder) { PaymentView::remember($result['order']); }
            $stored = $result;
            unset($stored['order'], $stored['idempotent_replay']);
            $db->table('s_checkout_submissions')->where('id', $id)->update([
                'state' => 'complete', 'result' => json_encode($stored, JSON_THROW_ON_ERROR), 'updated_at' => now(),
            ]);
            return $result;
        } catch (\Throwable) {
            // Keep a durable processing receipt; never re-run an ambiguous checkout.
            return self::error('checkout_submission_reconcile', 409);
        } finally { self::$activeId = null; }
    }

    /**
     * Link the order inside the same transaction that saves it and its reference.
     * A second order for one reservation is rejected and rolled back.
     *
     * @since 1.5.0
     */
    public static function attach(sOrder $order): void
    {
        if (self::$activeId === null) { return; }
        $db = $order->getConnection();
        if ($db->transactionLevel() < 1 || !$order->exists) { throw new \LogicException('Checkout order link requires its save transaction.'); }
        $changed = $db->table('s_checkout_submissions')->where('id', self::$activeId)->whereNull('order_id')->where('state', 'processing')
            ->update(['order_id' => $order->id, 'updated_at' => now()]);
        if ($changed !== 1) { throw new \LogicException('Checkout reservation already has an order.'); }
    }

    /** Return only this owner's saved response/order; never dispatch payment or notification work. @since 1.5.0 */
    private static function replay(object $receipt, string $kind, string $hash): array
    {
        if ($receipt->kind !== $kind || !hash_equals($receipt->request_hash, $hash)) {
            return self::error('checkout_submission_conflict', 409);
        }
        $order = $receipt->order_id ? sOrder::query()->useWritePdo()->find($receipt->order_id) : null;
        if ($receipt->order_id && !$order) { return self::error('checkout_submission_reconcile', 409); }
        $result = $receipt->state === 'complete' && is_string($receipt->result)
            ? json_decode($receipt->result, true, 512, JSON_THROW_ON_ERROR)
            : self::error($order ? 'checkout_submission_reconcile' : 'checkout_submission_pending', 409);
        if ($order) { $result['order'] = $order; PaymentView::remember($order); }
        $result['idempotent_replay'] = true;
        return $result;
    }

    /** Normalize object-key order while retaining the order of line-item lists. @since 1.5.0 */
    private static function canonical(array $input): array
    {
        if (!array_is_list($input)) { ksort($input); }
        foreach ($input as &$value) { if (is_array($value)) { $value = self::canonical($value); } }
        return $input;
    }

    /** Produce a localized, bounded refusal without exposing provider/DB diagnostics. @since 1.5.0 */
    private static function error(string $key, int $status): array
    {
        return ['success' => false, 'message' => __('sCommerce::global.' . $key), 'error_code' => $key, 'http_status' => $status];
    }
}
