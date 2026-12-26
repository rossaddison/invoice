<?php

declare(strict_types=1);

namespace App\Invoice\CompanyPrivate;

use App\Infrastructure\Persistence\CompanyPrivate\CompanyPrivate;
use DateTimeImmutable;

/**
 * Picks the one logo to show for a company on a given day, so the layouts, the
 * config and the payment page never disagree.
 *
 * A record qualifies when its dates include the day (a blank date is open).
 * When several qualify, one with a date set (a scheduled logo) beats one with
 * none (the permanent default), whatever the order of the rows. Between two
 * scheduled logos the later start date wins, then the higher id.
 */
final readonly class CompanyLogoChooser
{
    /**
     * @param iterable<array-key, array|object> $records
     */
    public function choose(
        iterable $records,
        int $companyId,
        DateTimeImmutable $day,
    ): ?CompanyPrivate {
        $chosen = null;
        foreach ($records as $record) {
            if (!$record instanceof CompanyPrivate
                || $record->reqCompanyId() !== $companyId
                || !$record->isLogoCurrentOn($day)) {
                continue;
            }
            if (null === $chosen || $this->outranks($record, $chosen)) {
                $chosen = $record;
            }
        }

        return $chosen;
    }

    private function outranks(CompanyPrivate $a, CompanyPrivate $b): bool
    {
        $scheduled = $this->isScheduled($a) <=> $this->isScheduled($b);
        if (0 !== $scheduled) {
            return $scheduled > 0;
        }
        $start = $this->start($a) <=> $this->start($b);
        if (0 !== $start) {
            return $start > 0;
        }

        return $a->hasIdentity() && $b->hasIdentity()
            ? $a->reqId() > $b->reqId()
            : true;
    }

    private function isScheduled(CompanyPrivate $record): bool
    {
        return null !== $record->getStartDate()
            || null !== $record->getEndDate();
    }

    private function start(CompanyPrivate $record): string
    {
        return $record->getStartDate()?->format('Y-m-d') ?? '';
    }
}
