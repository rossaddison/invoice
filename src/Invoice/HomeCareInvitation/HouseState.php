<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

/** Where a house stands for inviting: what the worker sees beside each house number. */
enum HouseState: string
{
    // nobody is there yet: invite
    case Free = 'free';
    // an invitation is waiting for the customer
    case Invited = 'invited';
    // the customer confirmed
    case Customer = 'customer';
    // staff already hold one client for this house (the run import made it): an invitation joins that client
    case Known = 'known';
    // more than one client on the house: for staff to sort out, so it cannot be invited
    case Several = 'several';

    public function translationKey(): string
    {
        return 'homecare.invite.house.' . $this->value;
    }

    public function canInvite(): bool
    {
        return self::Free === $this || self::Known === $this;
    }
}
