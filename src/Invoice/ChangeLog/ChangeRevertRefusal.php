<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

/**
 * Why a logged change cannot be put back. Each case has an English message
 * key, shown on the confirmation page.
 */
enum ChangeRevertRefusal: string
{
    case AlreadyReverted = 'reverted';
    case NotAnUpdate = 'not.update';
    case Masked = 'masked';
    case PaidStatus = 'paid';
    case RecordMissing = 'missing';
    case ChangedSince = 'changed';
    case Unreadable = 'unreadable';

    public function messageKey(): string
    {
        return 'change.log.refuse.' . $this->value;
    }
}
