<?php

declare(strict_types=1);

namespace App\Invoice\PaymentInformation\Service;

/**
 * Stripe has no separate sandbox host: the key itself selects the mode, so a
 * `sk_live_` key takes real money against the same API a `sk_test_` key does
 * not. That is why, unlike the other gateways, there is no sandbox checkbox:
 * the mode is read from the key prefix, so it can never disagree with the key.
 *
 * Covers secret (`sk_`), publishable (`pk_`) and restricted (`rk_`) keys.
 * Anything else, including an empty string, is Unknown.
 */
enum StripeKeyMode: string
{
    case Test = 'test';
    case Live = 'live';
    case Unknown = 'unknown';

    public static function fromKey(string $key): self
    {
        return match (true) {
            preg_match('/^(sk|pk|rk)_test_/', $key) === 1 => self::Test,
            preg_match('/^(sk|pk|rk)_live_/', $key) === 1 => self::Live,
            default => self::Unknown,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Test => 'TEST MODE',
            self::Live => 'LIVE MODE',
            self::Unknown => 'UNKNOWN MODE',
        };
    }
}
