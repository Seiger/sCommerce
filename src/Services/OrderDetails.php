<?php namespace Seiger\sCommerce\Services;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Seiger\sCommerce\Facades\sCheckout;
use Seiger\sCommerce\Models\sOrder;

/** Data shared by the manager view and the editor. Never send method settings to the browser. */
final class OrderDetails
{
    /** @return array{id: int|null, number: string} A permanently removed source has no link target. */
    public static function repeatSource(int $sourceId): array
    {
        $source = sOrder::withTrashed()->find($sourceId, ['id', 'reference']);
        return ['id' => $source?->id, 'number' => $source?->order_number ?? (string)$sourceId];
    }

    /** Read the original creation events, including copies made before the reverse link was introduced. */
    public static function copyEvents(int $sourceId): array
    {
        // Only repeat drafts saved by OrderRepeatController have this indexed identifier prefix.
        $copies = sOrder::withTrashed()
            ->where('identifier', 'like', 'repeat_%')
            ->where('history->[0]->repeated_from', $sourceId)
            ->orderBy('id')
            ->get(['id', 'reference', 'created_at', 'history->[0]->timestamp as repeated_at', 'history->[0]->user_id as repeated_by']);

        return $copies->map(static fn (sOrder $copy) => [
            'repeat_copy' => ['id' => $copy->id, 'number' => $copy->order_number ?? (string)$copy->id],
            'timestamp' => $copy->repeated_at ?? (string)$copy->created_at,
            'user_id' => (int)$copy->repeated_by,
        ])->all();
    }

    /** Keep terminal exceptions last in manager menus without changing the API order. */
    public static function statusOptions(): array
    {
        $statuses = sOrder::listOrderStatuses();
        $last = [
            sOrder::ORDER_STATUS_CANCELED => $statuses[sOrder::ORDER_STATUS_CANCELED],
            sOrder::ORDER_STATUS_DELETED => $statuses[sOrder::ORDER_STATUS_DELETED],
        ];

        return array_diff_key($statuses, $last) + $last;
    }

    /** Match the multisite dot and choose the higher-contrast black or white foreground. */
    public static function domainBadge(?string $color): array
    {
        $color = trim((string)$color);
        if (!preg_match('/^#[0-9a-f]{3}([0-9a-f]{3})?$/i', $color)) {
            $color = '#60a5fa';
        }
        $channels = str_split(substr($color, 1), strlen($color) === 4 ? 1 : 2);
        [$r, $g, $b] = array_map(static function (string $hex): float {
            $value = hexdec(strlen($hex) === 1 ? $hex . $hex : $hex) / 255;
            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, $channels);
        $luminance = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;

        return ['background' => $color, 'text' => $luminance > 0.179 ? '#000' : '#fff'];
    }

    public static function methods(bool $payment): array
    {
        try {
            return sCheckout::methodTitles($payment);
        } catch (\Throwable $exception) {
            \Illuminate\Support\Facades\Log::warning('sCommerce order methods unavailable', [
                'payment' => $payment, 'error' => $exception->getMessage(),
            ]);
            return [];
        }
    }

    public static function shipping(array $info): array
    {
        $method = (string)($info['method'] ?? '');
        $address = array_replace($info, (array)($info['address'] ?? []), (array)($info[$method] ?? []));
        $value = static function (array $keys) use ($address): string {
            foreach ($keys as $key) {
                if (is_scalar($address[$key] ?? null) && trim((string)$address[$key]) !== '') {
                    return trim((string)$address[$key]);
                }
            }
            return '';
        };
        return [
            'method' => $method,
            'city' => $value(['city']),
            'city_ref' => $value(['city_ref']),
            'warehouse' => $value(['warehouse', 'department', 'street', 'address']),
            'warehouse_ref' => $value(['warehouse_ref']),
            'tracking' => $value(['ttn', 'tracking_number', 'trackingNumber', 'waybill', 'declaration']),
            'payer' => $info['payer'] ?? 'order',
            'cost' => round((float)($info['cost'] ?? 0), 2),
        ];
    }

    public static function paymentClass(int $status): string
    {
        return match ($status) {
            sOrder::PAYMENT_STATUS_AUTHORIZED, sOrder::PAYMENT_STATUS_PARTIALLY_PAID => 'authorized',
            sOrder::PAYMENT_STATUS_PAID => 'paid',
            sOrder::PAYMENT_STATUS_REFUND_REQUESTED, sOrder::PAYMENT_STATUS_REFUNDED,
            sOrder::PAYMENT_STATUS_PARTIALLY_REFUNDED => 'refunded',
            sOrder::PAYMENT_STATUS_FAILED, sOrder::PAYMENT_STATUS_REJECTED,
            sOrder::PAYMENT_STATUS_EXPIRED, sOrder::PAYMENT_STATUS_DISPUTED => 'failed',
            sOrder::PAYMENT_STATUS_CANCELED => 'canceled',
            default => 'pending',
        };
    }

    public static function phone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            $digits = '38' . $digits;
        }
        return preg_match('/^380\d{9}$/', $digits)
            ? sprintf('+38 (%s) %s-%s-%s', substr($digits, 2, 3), substr($digits, 5, 3), substr($digits, 8, 2), substr($digits, 10))
            : trim($phone);
    }

    public static function url(mixed $value): string
    {
        if (!is_string($value) || preg_match('/[\x00-\x20\\\\]/', $value)) {
            return '';
        }
        return in_array(strtolower((string)parse_url($value, PHP_URL_SCHEME)), ['', 'http', 'https'], true) ? $value : '';
    }

    public static function note(string $text, bool $markdown): string|HtmlString
    {
        if (!$markdown) {
            return function_exists('sanitize_rich_html') ? sanitize_rich_html($text) : $text;
        }
        $html = Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 12]);
        return function_exists('sanitize_rich_html') ? sanitize_rich_html($html) : $text;
    }

    public static function date(mixed $value, bool $seconds = false): string
    {
        if (!$value) {
            return '—';
        }
        try {
            $date = $value instanceof \DateTimeInterface ? $value : new \DateTimeImmutable((string)$value);
            return $date->format($seconds ? 'd.m.Y H:i:s' : 'd.m.Y H:i');
        } catch (\Exception) {
            return (string)$value;
        }
    }
}
