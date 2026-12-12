<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

/** Why an invitation could not be made. The value is the end of the translation key homecare.invite.refused.<value>. */
enum InvitationRefusal: string
{
    case NameMissing = 'name.missing';
    case MobileInvalid = 'mobile.invalid';
    case RelativeMobileInvalid = 'relative.mobile.invalid';
    case PriceNotAllowed = 'price.not.allowed';
    case PaymentOptionNotAllowed = 'payment.option.not.allowed';
    case DwellingNotFound = 'dwelling.not.found';
    case HouseHasSeveralClients = 'house.has.several.clients';
    case AlreadyInvited = 'already.invited';
    case AlreadyConfirmed = 'already.confirmed';

    public function translationKey(): string
    {
        return 'homecare.invite.refused.' . $this->value;
    }
}
