<?php namespace Seiger\sCommerce\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Textual house/apartment identifiers, with compatibility for old JSON integer values.
 *
 * Length is measured as Unicode characters, never as a numeric ceiling. Values are
 * validated without rewriting stored address types; optional nulls use `nullable`.
 *
 * @since 1.5.0
 */
final readonly class AddressText implements ValidationRule
{
    /**
     * Bound an address component while allowing forms such as 101, 12B or 10/2.
     *
     * @since 1.5.0
     */
    public function __construct(private int $maxLength = 32) {}

    /**
     * Accept strings and legacy integers, refusing containers, booleans and floats.
     *
     * @param Closure(string): \Illuminate\Translation\PotentiallyTranslatedString $fail Validation failure callback.
     * @since 1.5.0
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) && !is_int($value)) {
            $fail('validation.string')->translate();
        } elseif (mb_strlen((string)$value) > $this->maxLength) {
            $fail('validation.max.string')->translate(['max' => $this->maxLength]);
        }
    }
}
