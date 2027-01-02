<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareRunSheetEmail;

enum RunSheetEmailStatus: string
{
    case Sent = 'sent';
    case DryRun = 'dry-run';
    case NoRun = 'no-run';
    case AlreadySent = 'already-sent';
    case NoTemplate = 'no-template';
    case NoSender = 'no-sender';
    case NoRecipients = 'no-recipients';
    case Failed = 'failed';

    /** Nothing to send is not a failure: cron must not report it as one. */
    public function isFailure(): bool
    {
        return match ($this) {
            self::Sent, self::DryRun, self::NoRun, self::AlreadySent => false,
            default => true,
        };
    }
}
