<?php

namespace EmailReputationAPI\Reputation\Exceptions;

use RuntimeException;
use Throwable;

/**
 * The API returned an error, or couldn't be reached (code "unavailable").
 * $errorCode is the API's stable error code, e.g. "quota_exceeded".
 */
class ReputationException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode,
        public readonly ?int $status = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status ?? 0, $previous);
    }

    public static function unavailable(Throwable $previous): self
    {
        return new self("Couldn't reach EmailReputationAPI: {$previous->getMessage()}", 'unavailable', null, $previous);
    }

    public function isUnavailable(): bool
    {
        return $this->errorCode === 'unavailable' || ($this->status !== null && $this->status >= 500);
    }

    public function isQuotaExceeded(): bool
    {
        return in_array($this->errorCode, ['quota_exceeded', 'report_quota_exceeded'], true);
    }
}
