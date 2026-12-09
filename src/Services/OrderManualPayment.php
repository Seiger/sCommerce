<?php namespace Seiger\sCommerce\Services;

use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Models\sOrderPayment;
use Seiger\sCommerce\Payment\LedgerEntry;
use Seiger\sCommerce\Payment\PaymentFlow;

/**
 * Record an eligible bulk manual receipt inside a transaction with the order locked.
 * Closed fulfillment states cannot receive new money; provider transactions are never changed.
 */
final class OrderManualPayment
{
    /**
     * Fill an eligible offline balance with one manual receipt, or replay an already paid state.
     *
     * The caller must supply the current order under its row lock. Closed orders are
     * refused before any ledger or payment-status write, including legacy orders without a ledger.
     */
    public function apply(sOrder $order, int $managerId): bool
    {
        if ((int) $order->payment_status === sOrder::PAYMENT_STATUS_PAID) return false;
        $info = is_array($order->payment_info) ? $order->payment_info : [];
        if (!$order->allowsPaymentCollection() || !in_array($info['method'] ?? '', ['', 'cash', 'bank_invoice'], true)
            || !in_array((int) $order->payment_status, [sOrder::PAYMENT_STATUS_PENDING, sOrder::PAYMENT_STATUS_AWAITING_CONFIRMATION, sOrder::PAYMENT_STATUS_PARTIALLY_PAID], true)
            || !is_numeric($order->cost) || (float) $order->cost <= 0 || !preg_match('/\A[A-Z]{3}\z/', (string) $order->currency)) {
            throw new \DomainException(__('sCommerce::global.bulk_paid_ineligible'));
        }
        $flow = new PaymentFlow();
        $paymentId = null;
        if ($flow->ledgerAvailable()) {
            $payments = sOrderPayment::query()->where('order_id', $order->id)->lockForUpdate()->get();
            foreach ($payments as $payment) {
                if ((string) $payment->provider !== 'manual' || $payment->currency !== $order->currency || (float) $payment->amount < 0
                    || !in_array($payment->kind, ['manual', 'deposit', 'final'], true)
                    || !in_array($payment->status, ['pending', 'captured', 'failed', 'canceled', 'expired', 'rejected'], true)) {
                    throw new \DomainException(__('sCommerce::global.bulk_paid_ineligible'));
                }
            }
            $captured = (float) $payments->where('status', 'captured')->sum('amount');
            // The payment ledger persists amounts with two decimal places.
            $remaining = max(0, round((float) $order->cost - $captured, 2));
            // A legacy partial status without ledger amounts cannot be safely completed in bulk.
            if ((int) $order->payment_status === sOrder::PAYMENT_STATUS_PARTIALLY_PAID && $captured <= 0) {
                throw new \DomainException(__('sCommerce::global.bulk_paid_ineligible'));
            }
            if ($remaining > 0) {
                $paymentId = $flow->record($order, new LedgerEntry('manual', 'captured', $remaining, (string) $order->currency, 'manual', null, null,
                    ['source' => 'manager_bulk_paid', 'manager_user_id' => $managerId]))->payment->id;
            } else {
                $flow->syncOrderPaymentStatusFromLedger($order);
            }
            if ((int) $order->payment_status !== sOrder::PAYMENT_STATUS_PAID) {
                throw new \DomainException(__('sCommerce::global.bulk_paid_ineligible'));
            }
        } elseif ((int) $order->payment_status === sOrder::PAYMENT_STATUS_PARTIALLY_PAID) {
            throw new \DomainException(__('sCommerce::global.bulk_paid_ineligible'));
        }
        $history = is_array($order->history) ? $order->history : [];
        $history[] = ['payment_status' => sOrder::PAYMENT_STATUS_PAID, 'timestamp' => now()->toDateTimeString(),
            'user_id' => $managerId, 'source' => 'manager_bulk_paid', 'payment_id' => $paymentId];
        $order->history = $history;
        $order->payment_status = sOrder::PAYMENT_STATUS_PAID;
        if (!$order->save()) throw new \RuntimeException('Order payment save canceled');
        return true;
    }
}
