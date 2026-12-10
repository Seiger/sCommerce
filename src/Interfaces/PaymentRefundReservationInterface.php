<?php namespace Seiger\sCommerce\Interfaces;

use Seiger\sCommerce\Models\sOrderPayment;

/**
 * Local unledgered refund reservations owned by a delegated operation store.
 *
 * Implement alongside DelegatedPaymentOperationsInterface to admit new refunds.
 * Read durable local state only, without provider I/O or writes. Exclude amounts
 * already represented by pending/refunded ledger rows, which sCommerce counts.
 * The delegated pipeline must reserve/recheck under the same order row lock and
 * deduplicate its request before provider I/O. Missing/failed reporting fails closed.
 *
 * @since 1.5.0
 */
interface PaymentRefundReservationInterface
{
    /**
     * Minor units reserved for this parent; optionally exclude this same retry key.
     *
     * @since 1.5.0
     */
    public function reservedRefundMinor(sOrderPayment $payment, ?string $exceptKey = null): int;
}
