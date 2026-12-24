<?php

declare(strict_types=1);

namespace App\Invoice\Helpers\StoreCove;

/**
 * Decides whether a cURL call to Storecove worked. A cURL error means the
 * request never got an answer; an HTTP status of 400 or more means Storecove
 * answered and refused it. cURL does not report the second as an error, so
 * checking curl_error() alone shows "successful" for a refused request.
 */
final class StoreCoveCallOutcome
{
    public const int FIRST_ERROR_STATUS = 400;

    public static function failed(string $curlError, int $httpStatus): bool
    {
        return $curlError !== ''
            || $httpStatus >= self::FIRST_ERROR_STATUS;
    }

    /**
     * Text for the warning badge: the cURL error if there is one, else the
     * (translated) refusal text followed by the HTTP status.
     */
    public static function reason(
        string $curlError,
        int $httpStatus,
        string $refusedText,
    ): string {
        return $curlError !== ''
            ? $curlError
            : $refusedText . ' ' . $httpStatus;
    }

    public static function badge(string $curlError, int $httpStatus): string
    {
        return self::failed($curlError, $httpStatus) ? 'warning' : 'success';
    }
}
