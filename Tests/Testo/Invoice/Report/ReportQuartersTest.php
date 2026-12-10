<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Report;

use App\Infrastructure\Persistence\Client\Client;
use App\Invoice\Helpers\ClientHelper;
use App\Invoice\Inv\InvRepository;
use App\Invoice\InvAmount\InvAmountRepository;
use App\Invoice\Report\QuartersClientContext;
use App\Invoice\Report\ReportController;
use ReflectionClass;
use ReflectionMethod;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;

/**
 * The tax-year report's quarters: a client's year is split into four quarters of three months each, and the whole
 * year's period runs from the start of the first quarter to the end of the fourth. Virtual data only.
 *
 * @see ReportController
 */
#[Test]
final class ReportQuartersTest
{
    /** @return array<string, mixed> */
    private function quarters(int $clientId): array
    {
        $client = new Client();
        $clientHelper = TypedMock::of(ClientHelper::class);
        $clientHelper->shouldReceive('formatClient')->andReturn('Virtual Client');
        $invoices = TypedMock::of(InvRepository::class);
        $invoices->shouldReceive('repoCountByClient')->andReturn(0);
        $amounts = TypedMock::of(InvAmountRepository::class);

        $controller = (new ReflectionClass(ReportController::class))->newInstanceWithoutConstructor(); // NOSONAR: php:S3011
        $method = new ReflectionMethod(ReportController::class, 'quarters');
        /** @var array<string, mixed> $year */
        $year = $method->invoke(
            $controller,
            [],
            new \DateTimeImmutable('2026-04-06'),
            new \DateTimeImmutable('2026-04-06'),
            new QuartersClientContext($client, $clientHelper, $clientId),
            $invoices,
            $amounts,
        );

        return $year;
    }

    public function aYearIsSplitIntoFourQuartersOfThreeMonths(): void
    {
        $year = $this->quarters(7);

        /** @var array<string, array<string, mixed>> $quarters */
        $quarters = $year['quarters'];
        Assert::same(array_keys($quarters), ['first', 'second', 'third', 'fourth']);
        Assert::same($quarters['first']['beginning'], '2026-04-07');
        Assert::same($quarters['first']['end'], '2026-07-06');
        Assert::same($quarters['fourth']['end'], '2027-04-06');
    }

    public function theYearsNameAndPeriodComeFromTheClientAndTheQuarters(): void
    {
        $year = $this->quarters(7);

        Assert::same($year['Name'], 'Virtual Client');
        Assert::same($year['year'], '2026');
        Assert::same($year['period_sales_no_tax'], 0.00);
    }

    public function aClientWithoutAnIdHasNoQuarters(): void
    {
        Assert::same($this->quarters(0), []);
    }
}
