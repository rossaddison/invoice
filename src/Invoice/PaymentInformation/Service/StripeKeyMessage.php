<?php

declare(strict_types=1);

namespace App\Invoice\PaymentInformation\Service;

/**
 * A message about a Stripe key setting, as a translation key rather than a sentence. The translated text is
 * filled with sprintf() using the translations of `argKeys` in order, the same pattern as `refund.recorded`.
 */
final readonly class StripeKeyMessage
{
    /**
     * @param string $key translation key of the message
     * @param list<string> $argKeys translation keys of the values to put into the message's %s placeholders
     */
    public function __construct(
        public string $key,
        public array $argKeys = [],
    ) {
    }
}
