<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\CompanyPrivate;

use App\Infrastructure\Persistence\CompanyPrivate\CompanyPrivate;
use App\Invoice\CompanyPrivate\CompanyLogoChooser;
use DateTime;
use DateTimeImmutable;
use Testo\Assert;
use Testo\Test;

/**
 * Which logo wins when several are current: a scheduled logo beats the
 * permanent default whatever the row order. Virtual data only.
 */
#[Test]
final class CompanyLogoChooserTest
{
    private function day(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-26 15:30');
    }

    private function logo(
        int $id,
        string $file,
        ?string $start,
        ?string $end,
        int $company = 1,
    ): CompanyPrivate {
        $logo = new CompanyPrivate(company_id: $company, logo_filename: $file);
        $logo->setId($id);
        $logo->setStartDate(null === $start ? null : new DateTime($start));
        $logo->setEndDate(null === $end ? null : new DateTime($end));

        return $logo;
    }

    /** @param list<CompanyPrivate> $logos */
    private function chosen(array $logos, int $company = 1): ?string
    {
        return (new CompanyLogoChooser())
            ->choose($logos, $company, $this->day())
            ?->getLogoFilename();
    }

    public function noRecordsChoosesNothing(): void
    {
        Assert::same($this->chosen([]), null);
    }

    public function anExpiredOrFutureLogoIsNotChosen(): void
    {
        $logos = [
            $this->logo(1, 'old.png', '2020-01-01', '2020-12-31'),
            $this->logo(2, 'next.png', '2027-01-01', '2027-12-31'),
        ];

        Assert::same($this->chosen($logos), null);
    }

    public function anotherCompaniesLogoIsNotChosen(): void
    {
        $logos = [$this->logo(1, 'other.png', null, null, 2)];

        Assert::same($this->chosen($logos), null);
    }

    public function aSingleCurrentLogoIsChosen(): void
    {
        $logos = [$this->logo(1, 'brand.png', '2026-01-01', '2027-01-01')];

        Assert::same($this->chosen($logos), 'brand.png');
    }

    public function aScheduledLogoBeatsTheUndatedDefaultWhicheverRowComesLast(): void
    {
        $default = $this->logo(1, 'default.png', null, null);
        $seasonal = $this->logo(2, 'seasonal.png', '2026-12-01', '2027-01-06');

        Assert::same($this->chosen([$default, $seasonal]), 'seasonal.png');
        Assert::same($this->chosen([$seasonal, $default]), 'seasonal.png');
    }

    public function theUndatedDefaultIsChosenWhenNothingIsScheduled(): void
    {
        $logos = [
            $this->logo(1, 'default.png', null, null),
            $this->logo(2, 'summer.png', '2026-06-01', '2026-08-31'),
        ];

        Assert::same($this->chosen($logos), 'default.png');
    }

    public function theLaterStartDateWinsBetweenTwoScheduledLogos(): void
    {
        $earlier = $this->logo(1, 'year.png', '2026-01-01', '2027-12-31');
        $later = $this->logo(2, 'winter.png', '2026-12-01', '2027-01-06');

        Assert::same($this->chosen([$earlier, $later]), 'winter.png');
        Assert::same($this->chosen([$later, $earlier]), 'winter.png');
    }

    public function aLogoWithOnlyAnEndDateCountsAsScheduled(): void
    {
        $default = $this->logo(1, 'default.png', null, null);
        $ending = $this->logo(2, 'ending.png', null, '2027-01-01');

        Assert::same($this->chosen([$ending, $default]), 'ending.png');
    }

    public function theHigherIdWinsAnExactTie(): void
    {
        $first = $this->logo(1, 'a.png', null, null);
        $second = $this->logo(2, 'b.png', null, null);

        Assert::same($this->chosen([$first, $second]), 'b.png');
        Assert::same($this->chosen([$second, $first]), 'b.png');
    }

    public function somethingThatIsNotARecordIsSkipped(): void
    {
        $logos = [new \stdClass(), $this->logo(1, 'brand.png', null, null)];

        Assert::same(
            (new CompanyLogoChooser())->choose($logos, 1, $this->day())
                ?->getLogoFilename(),
            'brand.png',
        );
    }
}
