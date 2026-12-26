<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\CompanyPrivate;

use App\Infrastructure\Persistence\CompanyPrivate\CompanyPrivate;
use DateTime;
use DateTimeImmutable;
use Testo\Assert;
use Testo\Test;

/**
 * When a company's logo is the one to show: both dates are inclusive, and a
 * date left blank does not limit it. Virtual data only.
 */
#[Test]
final class CompanyPrivateLogoDatesTest
{
    private const string TODAY = '2026-12-26';

    private function record(?string $start, ?string $end): CompanyPrivate
    {
        $record = new CompanyPrivate(company_id: 1, logo_filename: 'logo.png');
        $record->setStartDate(null === $start ? null : new DateTime($start));
        $record->setEndDate(null === $end ? null : new DateTime($end));

        return $record;
    }

    private function shown(?string $start, ?string $end): bool
    {
        return $this->record($start, $end)
            ->isLogoCurrentOn(new DateTimeImmutable(self::TODAY . ' 15:30'));
    }

    public function aDayBetweenTheDatesShowsTheLogo(): void
    {
        Assert::true($this->shown('2026-01-01', '2027-01-01'));
    }

    public function theStartDayItselfShowsTheLogo(): void
    {
        Assert::true($this->shown(self::TODAY, '2027-01-01'));
    }

    public function theEndDayItselfShowsTheLogo(): void
    {
        Assert::true($this->shown('2026-01-01', self::TODAY));
    }

    public function aSingleDayRecordShowsTheLogoThatDay(): void
    {
        Assert::true($this->shown(self::TODAY, self::TODAY));
    }

    public function beforeTheStartDateHidesTheLogo(): void
    {
        Assert::false($this->shown('2026-12-27', '2027-01-01'));
    }

    public function afterTheEndDateHidesTheLogo(): void
    {
        Assert::false($this->shown('2026-01-01', '2026-12-25'));
    }

    public function aBlankEndDateMeansNoEnd(): void
    {
        Assert::true($this->shown('2026-01-01', null));
        Assert::false($this->shown('2026-12-27', null));
    }

    public function aBlankStartDateMeansFromTheBeginning(): void
    {
        Assert::true($this->shown(null, '2027-01-01'));
        Assert::false($this->shown(null, '2026-12-25'));
    }

    public function bothDatesBlankAlwaysShowsTheLogo(): void
    {
        Assert::true($this->shown(null, null));
    }
}
