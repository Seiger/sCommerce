<?php namespace Seiger\sCommerce\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Seiger\sCommerce\Models\sOrder;

/**
 * Apply confirmed manager edits within the order column limits.
 *
 * The caller persists the order. Existing optional totals are synchronized for
 * known amounts; derived tax values are removed when their basis changes.
 *
 * @since 1.5.0
 */
final class OrderDetailsEditor
{
    /**
     * Validate dialog input and update amounts, optional totals and audit history.
     *
     * @param sOrder $order Order instance to edit without saving.
     * @param array<string, mixed> $changes Confirmed delivery, payment and custom-field edits.
     * @param int $manager Manager ID recorded in history.
     * @return void
     * @since 1.5.0
     */
    public static function apply(sOrder $order, array $changes, int $manager): void
    {
        $history = $order->history ?? [];
        $record = static function (string $field, mixed $before, mixed $after, string $reason = '') use (&$history, $manager): void {
            if ($before === $after) {
                return;
            }
            $history[] = [
                'detail' => $field, 'from' => $before, 'to' => $after, 'reason' => $reason,
                'timestamp' => now()->toDateTimeString(), 'user_id' => $manager,
            ];
        };
        if (isset($changes['payment'])) {
            $payment = $changes['payment'];
            self::require(is_array($payment));
            self::require(ManagerAccess::has('scommerce_payment_record'), 403);
            if (array_key_exists('currency', $payment)) {
                $from = (string)$order->currency;
                $to = self::text($payment['currency'], 3);
                self::require(($payment['source_currency'] ?? null) === $from, 409);
                if ($to !== $from) {
                    $rate = OrderCurrency::options($from)[$to]['rate'] ?? null;
                    self::require($rate !== null && $to !== '');
                    // Refuse a stale preview instead of saving a different price.
                    self::require(is_numeric($payment['rate'] ?? null) && (float)$payment['rate'] === $rate, 409);
                    // The order total is stored as DECIMAL(12,5).
                    self::boundedAmount(round((float)$order->cost * $rate, 2));
                    OrderCurrency::convert($order, $to, $rate);
                    $record('currency', $from, $to, '1 ' . $from . ' = ' . $rate . ' ' . $to);
                }
            }
        }
        if (isset($changes['delivery'])) {
            $data = $changes['delivery'];
            self::require(is_array($data));
            $info = $order->delivery_info ?? [];
            $old = OrderDetails::shipping($info);
            $method = self::text($data['method'] ?? null, 128);
            self::require($method !== '');
            $methods = OrderDetails::methods(false);
            self::require($method === $old['method'] || isset($methods[$method]));
            $payer = self::text($data['payer'] ?? null, 16);
            self::require(in_array($payer, ['order', 'carrier', 'seller'], true));
            $cost = self::amount($data['cost'] ?? null);
            $before = $old['payer'] === 'order' ? $old['cost'] : 0;
            $after = $payer === 'order' ? $cost : 0;
            $total = self::boundedAmount(max(0, round((float)$order->cost - $before + $after, 2)));
            $address = $method === $old['method'] ? (array)($info[$method] ?? []) : [];
            foreach (['city', 'warehouse', 'city_ref', 'warehouse_ref'] as $key) {
                $address[$key] = self::text($data[$key] ?? '');
            }
            $tracking = self::text($data['tracking'] ?? '', 128);
            if ($method !== $old['method']) {
                unset($info['address'], $info['title'], $info['name']);
            }
            foreach (['ttn', 'tracking_number', 'trackingNumber', 'waybill', 'declaration'] as $key) {
                if (array_key_exists($key, $address)) {
                    $address[$key] = $tracking;
                }
                if (array_key_exists($key, $info)) {
                    $info[$key] = $tracking;
                }
                if (isset($info['address'][$key])) {
                    $info['address'][$key] = $tracking;
                }
            }
            if (is_array($info['address'] ?? null)) {
                $info['address'] = array_replace($info['address'], $address);
            }
            $info['method'] = $method;
            if (array_key_exists('required', $info)) {
                $info['required'] = true;
            }
            $info['title'] = $methods[$method] ?? $info['title'] ?? $method;
            $info[$method] = $address;
            $info['ttn'] = $tracking;
            $info['payer'] = $payer;
            $info['cost'] = $cost;
            $order->delivery_info = $info;
            $order->cost = $total;
            if ($order->totals) {
                $totals = $order->totals;
                if ($before !== $after || $method !== $old['method']) {
                    // Tax policy belongs to the integration, not the manager editor.
                    unset($totals['shipping_net'], $totals['shipping_tax_rate'], $totals['tax_total']);
                }
                $order->totals = array_replace($totals, ['shipping_gross' => $after, 'grand_total' => $total]);
            }
            $record('delivery', $old, OrderDetails::shipping($info));
        }

        if (isset($changes['fields']) || isset($changes['fields_confirmed'])) {
            $fields = $changes['fields'] ?? [];
            self::require(is_array($fields) && count($fields) <= 50);
            $values = [];
            foreach ($fields as $row) {
                self::require(is_array($row));
                $key = self::text($row['name'] ?? null, 100);
                self::require($key !== '' && !isset($values[$key]));
                $values[$key] = self::text($row['value'] ?? null, 1000);
            }
            // Manager-entered labels never overwrite checkout context or integration metadata.
            $info = $order->manager_info ?? [];
            $record('fields', $info['fields'] ?? [], $values);
            $info['fields'] = $values;
            $order->manager_info = $info;
        }

        if (isset($changes['payment'])) {
            $data = $changes['payment'];
            $info = $order->payment_info ?? [];
            $method = self::text($data['method'] ?? $info['method'] ?? '');
            $previous = (string)($info['method'] ?? '');
            if ($method !== $previous) {
                $methods = OrderDetails::methods(true);
                self::require(isset($methods[$method]));
                $record('method', $info['title'] ?? $previous, $methods[$method]);
                $order->payment_info = array_replace($info, ['method' => $method, 'title' => $methods[$method]]);
            }
            if (isset($data['total'])) {
                $amount = self::amount($data['total']);
                $reason = self::text($data['amount_reason'] ?? null, 1000);
                self::require($reason !== '');
                $record('adjustment', (float)$order->cost, $amount, $reason);
                if ($order->totals && $amount !== (float)$order->cost) {
                    // An arbitrary agreed amount has no known tax/discount allocation.
                    $order->totals = ['grand_total' => $amount];
                }
                $order->cost = $amount;
            }
            if (isset($data['status'])) {
                $status = filter_var($data['status'], FILTER_VALIDATE_INT);
                self::require($status !== false && isset(sOrder::listPaymentStatuses()[$status]));
                self::require(ManagerAccess::paymentStatus((int)$order->payment_status, $status), 403);
                $reason = self::text($data['status_reason'] ?? null, 1000);
                self::require($reason !== '');
                // A manual label cannot create a receipt or mutate an existing payment.
                $record('payment_status', (int)$order->payment_status, $status, $reason);
                $order->payment_status = $status;
                $order->manualPaymentStatus = true;
            }
        }
        $order->history = $history;
    }

    /**
     * Read a non-negative dialog amount with at most two fractional digits.
     *
     * @param mixed $value Submitted amount.
     * @return float Amount within the order column's range.
     * @since 1.5.0
     */
    private static function amount(mixed $value): float
    {
        self::require(is_scalar($value) && !is_bool($value) && preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', (string)$value));
        return self::boundedAmount(round((float)$value, 2));
    }

    /**
     * Refuse input and computed totals outside DECIMAL(12,5) before persistence.
     *
     * @param float $value Parsed or calculated monetary amount.
     * @return float The unchanged valid amount.
     * @since 1.5.0
     */
    private static function boundedAmount(float $value): float
    {
        self::require(is_finite($value) && $value >= 0 && $value < 10000000);
        return $value;
    }

    private static function text(mixed $value, int $limit = 255): string
    {
        self::require(is_string($value) && mb_strlen($value) <= $limit);
        return trim($value);
    }

    private static function require(bool $valid, int $code = 422): void
    {
        if (!$valid) {
            $message = $code === 409 ? 'sCommerce::order.currency_changed' : 'sCommerce::order.invalid';
            throw new HttpResponseException(new JsonResponse(['success' => false, 'message' => __($message)], $code));
        }
    }
}
