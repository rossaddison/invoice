<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

/** What happened when a customer, or a worker for them, confirmed an invitation. */
enum ConfirmOutcome: string
{
    case Confirmed = 'confirmed';
    case AlreadyConfirmed = 'already.confirmed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case NotFound = 'not.found';
    // staff must sort the house out: it has more than one client, or has gone
    case HouseTaken = 'house.taken';

    public function translationKey(): string
    {
        return "homecare.invite.result." . $this->value;
    }
}
