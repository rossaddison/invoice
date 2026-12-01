<?php

declare(strict_types=1);

namespace App\Invoice\PaymentInformation\Service;

/**
 * The outcome of StripeKeySettingsGuard::check(): which posted settings must not be saved, and the messages to
 * show about them. Messages are translation keys (see StripeKeyMessage), not sentences, so the caller translates
 * them in the user's language.
 */
final readonly class StripeKeyCheck
{
    /**
     * @param list<string> $rejectedKeys setting names that must not be saved
     * @param list<StripeKeyMessage> $errors reasons a key was rejected
     * @param list<StripeKeyMessage> $warnings notices about a key that was accepted
     */
    public function __construct(
        public array $rejectedKeys,
        public array $errors,
        public array $warnings,
    ) {
    }
}
