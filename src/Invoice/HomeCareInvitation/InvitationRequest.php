<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

/**
 * What the worker types: the house is chosen from the dwellings staff have entered, the numbers as typed.
 *
 * @api
 */
final readonly class InvitationRequest
{
    public function __construct(
        public int $dwellingId,
        public string $clientName,
        public string $clientSurname,
        public string $mobile,
        public string $relativeName,
        public string $relativeMobile,
        public int $price,
        public string $paymentOption,
        public string $service,
    ) {
    }
}
