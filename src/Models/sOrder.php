<?php namespace Seiger\sCommerce\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ReflectionClass;
use Seiger\sCommerce\Checkout\CheckoutContext;
use Seiger\sCommerce\Events\DomainEventRecorder;
use Seiger\sCommerce\Events\OrderCancelled;
use Seiger\sCommerce\Events\OrderCreated;
use Seiger\sCommerce\Events\OrderDeleted;
use Seiger\sCommerce\Events\OrderPaymentStatusChanged;
use Seiger\sCommerce\Events\OrderStatusChanged;
use Seiger\sCommerce\Events\OrderUpdated;
use Seiger\sCommerce\Payment\PaymentFlow;
use Seiger\sCommerce\Services\OfflineSettlement;
use Seiger\sCommerce\Services\OrderReferenceFormatter;
use Seiger\sCommerce\Services\MeasuredQuantity;
use Seiger\sCommerce\Services\StockCommitter;

/**
 * Class sOrder
 * This class represents an order in the system.
 *
 * @package Seiger\sCommerce
 *
 * @method Builder|sOrder search()
 */
class sOrder extends Model
{
    use SoftDeletes;
    /**
     * Order status constants.
     */
    const ORDER_STATUS_DELETED = 0; // Замовлення видалено
    const ORDER_STATUS_NEW = 1; // Нове замовлення
    const ORDER_STATUS_PROCESSING = 2; // У процесі обробки
    const ORDER_STATUS_CONFIRMED = 3; // Підтверджено
    const ORDER_STATUS_PACKING = 4; // Упаковується
    const ORDER_STATUS_READY_FOR_SHIPMENT = 5; // Готове до відправлення
    const ORDER_STATUS_SHIPPED = 6; // Відправлено
    const ORDER_STATUS_DELIVERED = 7; // Доставлено
    const ORDER_STATUS_COMPLETED = 8; // Виконано (замовлення завершено)
    const ORDER_STATUS_CANCELED = 9; // Скасовано
    const ORDER_STATUS_ON_HOLD = 10; // Заморожено
    const ORDER_STATUS_RETURN_REQUESTED = 11; // Запит на повернення
    const ORDER_STATUS_RETURNED = 12; // Повернено
    const ORDER_STATUS_FAILED = 13; // Невдале замовлення (технічна проблема)

    /**
     * Payment status constants.
     */
    const PAYMENT_STATUS_PENDING = 0; // Очікує оплати
    const PAYMENT_STATUS_AWAITING_CONFIRMATION = 1; // Очікує підтвердження
    const PAYMENT_STATUS_PARTIALLY_PAID = 2; // Частково оплачено
    const PAYMENT_STATUS_PAID = 3; // Оплачено
    const PAYMENT_STATUS_FAILED = 4; // Помилка оплати
    const PAYMENT_STATUS_REFUND_REQUESTED = 5; // Запит на повернення коштів
    const PAYMENT_STATUS_REFUNDED = 6; // Повернено
    const PAYMENT_STATUS_PARTIALLY_REFUNDED = 7; // Частково повернено
    const PAYMENT_STATUS_DISPUTED = 8; // Спір
    const PAYMENT_STATUS_CANCELED = 9; // Оплату скасовано
    const PAYMENT_STATUS_REJECTED = 10; // Оплату відхилено
    const PAYMENT_STATUS_AUTHORIZED = 11; // Авторизовано (очікує списання)
    const PAYMENT_STATUS_PENDING_VERIFICATION = 12; // Очікує верифікації
    const PAYMENT_STATUS_EXPIRED = 13; // Термін дії платежу минув

    /**
     * Cast attributes to specific types.
     *
     * @var array
     */
    protected $casts = [
        'user_info' => 'array',
        'delivery_info' => 'array',
        'payment_info' => 'array',
        'products' => 'array',
        'manager_info' => 'array',
        'manager_notes' => 'array',
        'history' => 'array',
        'marketing' => 'array',
        'totals' => 'array',
        'meta' => 'array',
        'do_not_call' => 'boolean',
        'inventory_committed_at' => 'datetime',
    ];

    /** @var array<string, true> `connection.table.column` keys of optional columns known to exist. */
    private static array $knownColumns = [];

    /** A manager supplied a reasoned status together with this cost change. Never persisted. */
    public bool $manualPaymentStatus = false;

    /**
     * Fill the public UUID, keep the checkout context immutable, record domain events after commit,
     * schedule offline settlement on status changes and stock commitment or release.
     *
     * @since 1.3.15
     */
    protected static function booted(): void
    {
        static::creating(function (sOrder $order) {
            if (empty($order->uuid) && $order->hasOptionalColumn('uuid')) {
                $order->uuid = (string)Str::uuid();
            }
            StockCommitter::creating($order);
        });
        static::updating(function (sOrder $order) {
            if ($order->isDirty('meta')) {
                self::keepCheckoutContext($order);
            }
            StockCommitter::updating($order);
        });
        static::created(function (sOrder $order) {
            DomainEventRecorder::instance()->record(OrderCreated::from($order), $order->getConnection());
            StockCommitter::saved($order);
        });
        static::updated(function (sOrder $order) {
            $changes = OrderUpdated::diff($order);
            if ($changes === []) {
                return;
            }
            $recorder = DomainEventRecorder::instance();
            $connection = $order->getConnection();
            $recorder->record(OrderUpdated::from($order, $changes), $connection);
            if (isset($changes['status'])) {
                $recorder->record(OrderStatusChanged::from($order, (int)$changes['status']['old'], (int)$order->status), $connection);
            }
            if (isset($changes['payment_status'])) {
                $recorder->record(OrderPaymentStatusChanged::from($order, (int)$changes['payment_status']['old'], (int)$order->payment_status), $connection);
            }
            if (isset($changes['status']) && (int)$order->status === self::ORDER_STATUS_CANCELED) {
                $recorder->record(OrderCancelled::from($order, (int)$changes['status']['old']), $connection);
            }
            if (isset($changes['status'])) {
                OfflineSettlement::schedule($order);
            }
            if ((isset($changes['cost']) || isset($changes['currency'])) && !$order->manualPaymentStatus) {
                PaymentFlow::resyncAfterCostChange($order);
            }
            $order->manualPaymentStatus = false;
            StockCommitter::saved($order);
        });
        static::deleting(fn (sOrder $order) => StockCommitter::deleting($order));
        static::deleted(function (sOrder $order) {
            DomainEventRecorder::instance()->record(OrderDeleted::from($order, $order->isForceDeleting()), $order->getConnection());
            StockCommitter::deleted($order);
        });
    }

    /**
     * `meta.integration` is written once at creation; later writes keep the original binding.
     */
    private static function keepCheckoutContext(sOrder $order): void
    {
        $original = $order->getOriginal('meta');
        $meta = is_array($order->meta) ? $order->meta : [];
        if (is_array($original) && array_key_exists(CheckoutContext::META_KEY, $original)) {
            $meta[CheckoutContext::META_KEY] = $original[CheckoutContext::META_KEY];
        } else {
            unset($meta[CheckoutContext::META_KEY]);
        }
        $order->meta = $meta ?: null;
    }

    /**
     * Whether new money may be collected for the current fulfillment state.
     *
     * Canceled, returned and deleted orders retain their ledger and refund rights,
     * but cannot be charged. Reopening restores collection against the net balance;
     * completion alone does not forgive an unpaid delivery.
     *
     * @since 1.5.0
     */
    public function allowsPaymentCollection(): bool
    {
        return !$this->trashed() && !in_array((int)$this->status, [
            self::ORDER_STATUS_DELETED, self::ORDER_STATUS_CANCELED, self::ORDER_STATUS_RETURNED,
        ], true);
    }

    /**
     * Shipments of the order, in creation order.
     *
     * @since 1.4.0
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(sOrderShipment::class, 'order_id')->orderBy('sequence')->orderBy('id');
    }

    /**
     * Return a list of order statuses with labels.
     *
     * @return array
     */
    public static function listOrderStatuses(): array
    {
        return self::extractStatusConstants('ORDER_STATUS_');
    }

    /**
     * Return a list of payment statuses with labels.
     *
     * @return array
     */
    public static function listPaymentStatuses(): array
    {
        return self::extractStatusConstants('PAYMENT_STATUS_');
    }

    /**
     * Get the readable name of the order status.
     *
     * @param int $status
     * @return string
     */
    public static function getOrderStatusName(int $status): string
    {
        $statuses = self::listOrderStatuses();

        return $statuses[$status] ?? __('Unknown');
    }

    /**
     * Get the readable name of the payment status.
     *
     * @param int $status
     * @return string
     */
    public static function getPaymentStatusName(int $status): string
    {
        $statuses = self::listPaymentStatuses();

        return $statuses[$status] ?? __('Unknown');
    }

    /**
     * Stable, untranslated machine key of an order status, e.g. `canceled`.
     *
     * @param int $status Order status constant value.
     * @return string Lowercase constant name without the `ORDER_STATUS_` prefix, or `unknown`.
     * @since 1.3.15
     */
    public static function orderStatusKey(int $status): string
    {
        return self::statusConstantKeys('ORDER_STATUS_')[$status] ?? 'unknown';
    }

    /**
     * Stable, untranslated machine key of a payment status, e.g. `paid`.
     *
     * @param int $status Payment status constant value.
     * @return string Lowercase constant name without the `PAYMENT_STATUS_` prefix, or `unknown`.
     * @since 1.3.15
     */
    public static function paymentStatusKey(int $status): string
    {
        return self::statusConstantKeys('PAYMENT_STATUS_')[$status] ?? 'unknown';
    }

    /**
     * Get the formatted order number for display purposes.
     *
     * This accessor returns a human-readable order number derived from the
     * immutable `reference` field using {@see OrderReferenceFormatter}.
     *
     * The returned value is intended for UI, emails, and external integrations.
     * It does NOT represent the internal primary key (`id`) and MUST NOT be used
     * for database lookups or mutations.
     *
     * If the order does not have a reference assigned, the method returns null.
     *
     * @return string|null Formatted order number or null if reference is missing.
     */
    public function getOrderNumberAttribute(): ?string
    {
        return OrderReferenceFormatter::orderNumber($this->reference ?? null);
    }

    /** Attributes the storefront may show the customer; manager notes, history and `meta` stay internal. */
    public const CUSTOMER_KEYS = ['id', 'uuid', 'identifier', 'reference', 'user_info', 'delivery_info', 'payment_info', 'products',
        'cost', 'currency', 'status', 'payment_status', 'is_quick', 'comment', 'totals', 'created_at'];

    /**
     * The order as the storefront returns it to the customer who placed it.
     *
     * @return array<string, mixed>
     * @since 1.4.0
     */
    public function toCustomerArray(): array
    {
        return ['order_number' => $this->order_number] + array_intersect_key($this->toArray(), array_flip(self::CUSTOMER_KEYS));
    }

    /**
     * Orders of the live environment: everything except trusted test checkouts.
     *
     * @since 1.4.0
     */
    public function scopeLive(Builder $query): Builder
    {
        if (!$this->hasOptionalColumn('meta')) {
            return $query;
        }
        $path = 'meta->' . CheckoutContext::META_KEY . '->environment';

        return $query->where(static fn (Builder $q) => $q->whereNull('meta')->orWhereNull($path)->orWhere($path, CheckoutContext::LIVE));
    }

    /**
     * Orders created by trusted test checkouts.
     *
     * @since 1.4.0
     */
    public function scopeTest(Builder $query): Builder
    {
        if (!$this->hasOptionalColumn('meta')) {
            return $query->whereRaw('1 = 0');
        }
        $path = 'meta->' . CheckoutContext::META_KEY . '->environment';

        return $query->whereNotNull($path)->where($path, '!=', CheckoutContext::LIVE);
    }

    /**
     * Whether the order was created by a trusted test checkout.
     *
     * @since 1.4.0
     */
    public function isTest(): bool
    {
        return !CheckoutContext::isLive($this);
    }

    /**
     * Apply search filters to the query
     *
     * @param \Illuminate\Database\Eloquent\Builder $query The query builder object
     *
     * @return \Illuminate\Database\Eloquent\Builder The modified query builder object
     */
    public function scopeSearch($query)
    {
        $raw = trim((string)request()->input('search', ''));
        if ($raw === '') {
            return $query;
        }

        $raw = strip_tags($raw);
        $raw = preg_replace('/\s{2,}/', ' ', $raw) ?? $raw;

        return $query->where(function ($q) use ($raw) {
            $digits = OrderReferenceFormatter::extractTrailingDigits($raw);
            $phoneDigits = preg_replace('/\D+/', '', $raw);

            $date = \DateTimeImmutable::createFromFormat('!d.m.Y', $raw) ?: \DateTimeImmutable::createFromFormat('!Y-m-d', $raw);
            if ($date !== false) {
                $q->orWhereDate('created_at', $date->format('Y-m-d'));
            }

            if (preg_match('/^\d+(?:[.,]\d{1,2})?$/', $raw)) {
                $q->orWhere('cost', (float) str_replace(',', '.', $raw));
            }

            if (ctype_digit($raw)) {
                $num = (int)$raw;
                $q->orWhere('id', $num);

                $q->orWhere('reference', $raw)->orWhere('reference', 'like', '%' . $raw);
            } elseif ($digits !== null) {
                $q->orWhere('reference', $digits)->orWhere('reference', 'like', '%' . $digits);
            }

            $q->orWhere('reference', 'like', '%' . $raw . '%')
                ->orWhere('identifier', 'like', '%' . $raw . '%')
                ->orWhere('uuid', 'like', '%' . $raw . '%')
                ->orWhere('comment', 'like', '%' . $raw . '%')
                ->orWhere('delivery_info', 'like', '%' . $raw . '%')
                ->orWhere('payment_info', 'like', '%' . $raw . '%');

            $q->orWhereRaw(
                "CONCAT_WS(' ', JSON_UNQUOTE(JSON_EXTRACT(user_info, '$.first_name')), JSON_UNQUOTE(JSON_EXTRACT(user_info, '$.middle_name')), JSON_UNQUOTE(JSON_EXTRACT(user_info, '$.last_name'))) LIKE ?",
                ['%' . $raw . '%']
            );

            if ($phoneDigits !== '') {
                $q->orWhereRaw(
                    "REPLACE(REPLACE(REPLACE(REPLACE(JSON_UNQUOTE(JSON_EXTRACT(user_info, '$.phone')), ' ', ''), '(', ''), ')', ''), '-', '') LIKE ?",
                    ['%' . $phoneDigits . '%']
                );
            }

            $q->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(user_info, '$.email')) LIKE ?", ['%' . $raw . '%']);
        });
    }

    /**
     * Extract constants based on a prefix and return them as a list.
     *
     * @param string $prefix
     * @return array
     */
    private static function extractStatusConstants(string $prefix): array
    {
        $list = [];

        foreach (self::statusConstantKeys($prefix) as $value => $key) {
            $list[$value] = __('sCommerce::global.' . strtolower($prefix) . $key);
        }

        return $list;
    }

    /**
     * Map status values to untranslated keys derived from constant names.
     *
     * @param string $prefix Constant prefix, e.g. `ORDER_STATUS_`.
     * @return array<int, string>
     */
    private static function statusConstantKeys(string $prefix): array
    {
        $list = [];
        $class = new ReflectionClass(__CLASS__);

        foreach ($class->getConstants() as $constant => $value) {
            if (str_starts_with($constant, $prefix)) {
                $list[$value] = strtolower(substr($constant, strlen($prefix)));
            }
        }

        return $list;
    }

    /**
     * Largest amount an authorize-then-capture payment may reserve: `cost` plus, for each measured
     * line with a tolerance, the line total times the tolerance, rounded half up to cents.
     *
     * The actual quantity of a cut or weighed line may exceed the ordered one by its tolerance
     * ({@see \Seiger\sCommerce\Services\OrderActualQuantity}). Opt-in for payment methods; sCommerce
     * does not change how existing methods compute their amount.
     *
     * @since 1.4.0
     */
    public function authorizationCeiling(): float
    {
        $extra = 0;
        foreach (is_array($this->products) ? $this->products : [] as $line) {
            if (!is_array($line) || (int)($line['quantity_tolerance'] ?? 0) <= 0 || !isset($line['measure'])) {
                continue;
            }
            $price = $line['priceNumber'] ?? $line['priceAsFloat'] ?? $line['price'] ?? 0;
            $rules = MeasuredQuantity::fromLine($line);
            $total = MeasuredQuantity::lineTotalMinor(MeasuredQuantity::scalePrice(is_numeric($price) ? max(0.0, (float)$price) : 0.0),
                max(0, (int)($line['quantity'] ?? 0)), $rules->factor);
            $extra += intdiv(2 * $total * $rules->tolerance + 10000, 20000);
        }

        return round((float)$this->cost + $extra / 100, 2);
    }

    /**
     * Whether a column added by a later migration exists; only positive results are cached.
     *
     * @since 1.4.0
     */
    public function hasOptionalColumn(string $column): bool
    {
        $key = $this->getConnectionName() . '.' . $this->getTable() . '.' . $column;
        if (!isset(self::$knownColumns[$key]) && $this->getConnection()->getSchemaBuilder()->hasColumn($this->getTable(), $column)) {
            self::$knownColumns[$key] = true;
        }

        return isset(self::$knownColumns[$key]);
    }
}
