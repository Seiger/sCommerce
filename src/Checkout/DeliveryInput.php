<?php namespace Seiger\sCommerce\Checkout;

use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Project declared client address leaves for one selected delivery method.
 *
 * Container array rules never grant implicit permission to unknown children.
 * Quote and shipment state remain server-owned even when extensions add rules.
 *
 * @since 1.5.0
 */
final class DeliveryInput
{
    private const SYSTEM_FIELDS = ['cost', 'currency', 'required', 'tracking', 'tracking_number', 'tracking_url',
        'shipment', 'shipments', 'shipment_id', 'status', 'label', 'label_url', 'provider', 'provider_id',
        'external_ref', 'source', 'created_at', 'updated_at', 'shipped_at', 'delivered_at', 'metadata'];

    /**
     * Retain non-delivery rules and the selected method's address rules. Explicit
     * legacy root address fields remain supported; inactive method branches do not.
     * Missing container rules are inferred; explicit union/container rules stay intact.
     * @since 1.5.0
     */
    public static function rules(array $rules, ?string $method, array $methods, bool $required): array
    {
        $result = [];
        foreach ($rules as $path => $rule) {
            if ($path !== 'delivery' && !str_starts_with($path, 'delivery.')) { $result[$path] = $rule; }
            elseif ($required && $method !== null && str_starts_with($path, 'delivery.')) {
                $head = explode('.', $path)[1];
                if ($head === '*') { continue; }
                if ($head !== $method && in_array($head, [...$methods, 'courier', 'pickup'], true)) { continue; }
                $result[$path] = $rule;
            }
        }
        if (!$required) { return $result; }
        $result['delivery'] = ['array'];
        $result['delivery.method'] = ['required', 'string', Rule::in($methods)];
        foreach (array_keys($result) as $path) {
            if (!str_starts_with($path, 'delivery.')) { continue; }
            $parts = explode('.', $path); array_pop($parts);
            while (count($parts) > 1) {
                $parent = implode('.', $parts);
                $result[$parent] ??= ['array'];
                array_pop($parts);
            }
        }
        return $result;
    }

    /** Validate present delivery data during multi-step updates; final submit uses full rules. @since 1.5.0 */
    public static function partialRules(array $rules): array
    {
        $result = [];
        foreach ($rules as $path => $rule) {
            if ($path !== 'delivery' && !str_starts_with($path, 'delivery.')) { continue; }
            $result[$path] = is_string($rule) ? 'sometimes|' . $rule : ['sometimes', ...(is_array($rule) ? $rule : [$rule])];
        }
        return $result;
    }

    /** Copy only explicitly declared scalar/null leaves; preserve safe wildcard list indices. @since 1.5.0 */
    public static function project(array $delivery, array $rules, ?string $method): array
    {
        if ($method === null) { return []; }
        $result = ['method' => $method];
        $protected = array_fill_keys(array_map(static fn ($field) => str_replace('_', '', $field), self::SYSTEM_FIELDS), true);
        $walk = static function (array $values, array $parts) use (&$walk, &$result, $rules, $protected): void {
            foreach ($values as $key => $value) {
                $key = (string)$key;
                if (strpbrk($key, ".*\0") !== false || isset($protected[str_replace(['_', '-'], '', strtolower($key))])) { continue; }
                $path = [...$parts, $key];
                if (count($path) === 1 && in_array(strtolower($key), ['method', 'id', 'uuid', 'name', 'title', 'description'], true)) { continue; }
                if (is_array($value)) { $walk($value, $path); continue; }
                if (!is_scalar($value) && $value !== null) { continue; }
                $field = 'delivery.' . implode('.', $path);
                foreach (array_keys($rules) as $pattern) {
                    if (!str_starts_with($pattern, 'delivery.')) { continue; }
                    $regex = '/\A' . str_replace('\\*', '[^.]+', preg_quote($pattern, '/')) . '\z/D';
                    if (preg_match($regex, $field)) { Arr::set($result, implode('.', $path), $value); break; }
                }
            }
        };
        $walk($delivery, []);
        return $result;
    }
}
