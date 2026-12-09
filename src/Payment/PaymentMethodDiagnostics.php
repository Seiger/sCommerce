<?php namespace Seiger\sCommerce\Payment;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Keep manager method failures observable without exposing provider diagnostics.
 *
 * Exception messages, traces and objects can contain credentials or request data.
 * Only the stage, configured class identifier and exception type reach the existing
 * scommerce channel. A logger failure must not stop the remaining methods.
 *
 * @since 1.5.0
 */
final class PaymentMethodDiagnostics
{
    /**
     * Record a skipped manager candidate, registration or list row without output.
     *
     * Class metadata may be malformed in a saved record. Do not stringify objects
     * or pass arbitrary values to the log; anonymous exception types omit paths.
     *
     * @param string $stage Fixed manager operation supplied by package code
     * @param mixed $class Configured class name, not provider settings
     * @param Throwable $error Catchable failure whose type alone is retained
     * @return void
     * @since 1.5.0
     */
    public static function report(string $stage, mixed $class, Throwable $error): void
    {
        $className = is_string($class) && strlen($class) <= 255
            && preg_match('/\A[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*\z/D', str_replace('\\', '_', $class)) === 1
            ? $class : '[unavailable]';

        try {
            Log::channel('scommerce')->warning('sCommerce payment method was skipped', [
                'stage' => $stage,
                'method_class' => $className,
                'exception_type' => get_debug_type($error),
            ]);
        } catch (Throwable) {
            // Diagnostics must not turn one unavailable method into a failed page.
        }
    }
}
