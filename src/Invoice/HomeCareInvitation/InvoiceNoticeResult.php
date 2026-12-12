<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

/**
 * What sending a customer's first invoice link did: whether the customer's message was accepted, whether a copy went to
 * their relative (null when no copy was due: no relative, or the customer did not agree), and the first error, if any.
 *
 * @api
 */
final readonly class InvoiceNoticeResult
{
    public function __construct(
        public bool $customerSent,
        public ?bool $relativeSent,
        public ?string $error,
    ) {
    }

    public function failed(): bool
    {
        return !$this->customerSent || false === $this->relativeSent;
    }
}
