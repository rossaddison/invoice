<?php

declare(strict_types=1);

namespace App\Invoice\PaymentInformation\Service;

/**
 * Checks the Stripe keys on the Settings form before they are saved.
 *
 * Stripe has no sandbox host or checkbox: the key prefix alone decides whether a payment is a test or takes real
 * money, so a `sk_live_` key saved by mistake charges real customers (this happened on 2026-11-29). The Settings
 * form posts every setting on each save and an empty password field means "leave unchanged", so only keys that
 * actually changed are judged, against the key that stays in force for the other field.
 *
 * A changed key is rejected (not saved) when:
 *  - the secret key is not `sk_test_`, `sk_live_` or a restricted `rk_test_` / `rk_live_` key;
 *  - the publishable key is not `pk_test_` or `pk_live_`;
 *  - the secret and publishable keys that would be in force are for different modes.
 *
 * A changed key that is accepted and is a live key produces a warning, since live keys are legitimate in
 * production but must never be saved while testing.
 */
final class StripeKeySettingsGuard
{
    public const string SECRET_KEY = 'gateway_stripe_secretKey';
    public const string PUBLISHABLE_KEY = 'gateway_stripe_publishableKey';

    /**
     * @param array<string, string> $posted the posted settings, keyed by setting name
     * @param string $storedSecretKey the secret key currently saved, already decrypted ('' when none)
     * @param string $storedPublishableKey the publishable key currently saved, already decrypted ('' when none)
     */
    public static function check(array $posted, string $storedSecretKey, string $storedPublishableKey): StripeKeyCheck
    {
        $newSecret = trim($posted[self::SECRET_KEY] ?? '');
        $newPublishable = trim($posted[self::PUBLISHABLE_KEY] ?? '');
        $secretChanged = $newSecret !== '' && $newSecret !== $storedSecretKey;
        $publishableChanged = $newPublishable !== '' && $newPublishable !== $storedPublishableKey;
        if (!$secretChanged && !$publishableChanged) {
            return new StripeKeyCheck([], [], []);
        }

        // the keys that would be in force after the save
        $secret = $newSecret !== '' ? $newSecret : $storedSecretKey;
        $publishable = $newPublishable !== '' ? $newPublishable : $storedPublishableKey;

        [$rejected, $errors] = self::wrongKindErrors($secret, $publishable, $secretChanged, $publishableChanged);
        if ($rejected === []) {
            [$rejected, $errors] = self::modeMismatchErrors($secret, $publishable, $secretChanged, $publishableChanged);
        }

        return new StripeKeyCheck(
            $rejected,
            $errors,
            self::liveWarnings($secret, $publishable, $secretChanged, $publishableChanged, $rejected),
        );
    }

    /**
     * A changed secret key that is not a secret key, or a changed publishable key that is not a publishable key.
     *
     * @return array{0: list<string>, 1: list<StripeKeyMessage>} the setting names to refuse, and why
     */
    private static function wrongKindErrors(
        string $secret,
        string $publishable,
        bool $secretChanged,
        bool $publishableChanged,
    ): array {
        $rejected = [];
        $errors = [];
        if ($secretChanged && preg_match('/^(sk|rk)_(test|live)_/', $secret) !== 1) {
            $rejected[] = self::SECRET_KEY;
            $errors[] = new StripeKeyMessage('stripe.key.secret.invalid');
        }
        if ($publishableChanged && preg_match('/^pk_(test|live)_/', $publishable) !== 1) {
            $rejected[] = self::PUBLISHABLE_KEY;
            $errors[] = new StripeKeyMessage('stripe.key.publishable.invalid');
        }
        return [$rejected, $errors];
    }

    /**
     * The secret and publishable keys that would be in force are for different modes: refuse whichever changed.
     *
     * @return array{0: list<string>, 1: list<StripeKeyMessage>}
     */
    private static function modeMismatchErrors(
        string $secret,
        string $publishable,
        bool $secretChanged,
        bool $publishableChanged,
    ): array {
        if ($secret === '' || $publishable === ''
                || StripeKeyMode::fromKey($secret) === StripeKeyMode::fromKey($publishable)) {
            return [[], []];
        }
        $rejected = array_values(array_filter([
            $secretChanged ? self::SECRET_KEY : null,
            $publishableChanged ? self::PUBLISHABLE_KEY : null,
        ]));
        return [$rejected, [new StripeKeyMessage('stripe.keys.mode.mismatch', [
            self::modeKey(StripeKeyMode::fromKey($secret)),
            self::modeKey(StripeKeyMode::fromKey($publishable)),
        ])]];
    }

    /**
     * A live key that is being saved (and was not refused) is allowed, with a warning.
     *
     * @param list<string> $rejected
     * @return list<StripeKeyMessage>
     */
    private static function liveWarnings(
        string $secret,
        string $publishable,
        bool $secretChanged,
        bool $publishableChanged,
        array $rejected,
    ): array {
        $liveSecret = $secretChanged && !in_array(self::SECRET_KEY, $rejected, true)
            && StripeKeyMode::fromKey($secret) === StripeKeyMode::Live;
        $livePublishable = $publishableChanged && !in_array(self::PUBLISHABLE_KEY, $rejected, true)
            && StripeKeyMode::fromKey($publishable) === StripeKeyMode::Live;
        return $liveSecret || $livePublishable ? [new StripeKeyMessage('stripe.key.live.saved')] : [];
    }

    /** Translation key of the mode's name, used inside the mismatch message. */
    private static function modeKey(StripeKeyMode $mode): string
    {
        return match ($mode) {
            StripeKeyMode::Test => 'stripe.key.mode.test',
            StripeKeyMode::Live => 'stripe.key.mode.live',
            StripeKeyMode::Unknown => 'stripe.key.mode.unknown',
        };
    }
}
