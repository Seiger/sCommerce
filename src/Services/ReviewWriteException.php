<?php namespace Seiger\sCommerce\Services;

/** Expected manager review refusal, containing translation keys rather than submitted text. @since 1.5.0 */
final class ReviewWriteException extends \RuntimeException
{
    /**
     * Describe a validation, missing-row or concurrent-edit refusal without changing data.
     * @param string $messageKey Package translation key.
     * @param int $status HTTP status for the manager adapter.
     * @param string|null $field Known editable field to mark in the error response.
     * @since 1.5.0
     */
    public function __construct(public readonly string $messageKey, public readonly int $status = 422, public readonly ?string $field = null)
    {
        parent::__construct($messageKey);
    }
}
