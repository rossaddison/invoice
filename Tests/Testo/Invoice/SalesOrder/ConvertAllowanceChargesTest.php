<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\SalesOrder;

use App\Infrastructure\Persistence\InvAllowanceCharge\InvAllowanceCharge;
use App\Infrastructure\Persistence\QuoteAllowanceCharge\QuoteAllowanceCharge;
use App\Infrastructure\Persistence\SalesOrderAllowanceCharge\SalesOrderAllowanceCharge;
use App\Invoice\InvAllowanceCharge\InvAllowanceChargeService;
use App\Invoice\Quote\QuoteController;
use App\Invoice\QuoteAllowanceCharge\QuoteAllowanceChargeRepository;
use App\Invoice\SalesOrder\SalesOrderToInvoiceConverter;
use App\Invoice\SalesOrder\SoToInvoiceDependencies;
use App\Invoice\SalesOrderAllowanceCharge\SalesOrderAllowanceChargeRepository;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\FormModel\FormHydrator;

/**
 * Converting a sales order that carries a document level allowance or
 * charge used to stop with "AllowanceCharge not persisted": the converter
 * asked a brand new, empty invoice allowance charge for its allowance
 * charge id. The quote to invoice conversion had the same call.
 */
#[Test]
final class ConvertAllowanceChargesTest
{
    public function aSalesOrderChargeIsCopiedToTheInvoice(): void
    {
        $charge = new SalesOrderAllowanceCharge(
            sales_order_id: 7,
            allowance_charge_id: 3,
            amount: 12.5,
            vat_or_tax: 2.5,
        );
        $reader = TypedMock::of(EntityReader::class);
        $reader->shouldReceive('getIterator')->andReturnUsing(
            static function () use ($charge): \Generator {
                yield $charge;
            },
        );
        $acsoR = TypedMock::of(SalesOrderAllowanceChargeRepository::class);
        $acsoR->shouldReceive('repoACSOquery')->with(7)->andReturn($reader);
        $hydrator = TypedMock::of(FormHydrator::class);
        $hydrator->shouldReceive('populateAndValidate')->andReturn(true);
        $saved = [];
        $service = TypedMock::of(InvAllowanceChargeService::class);
        $service->shouldReceive('copyInvAllowanceCharge')->once()
            ->andReturnUsing(
                static function (
                    InvAllowanceCharge $model,
                    array $array,
                ) use (&$saved): void {
                    $saved = $array;
                },
            );
        $converter = TypedMock::build(
            SalesOrderToInvoiceConverter::class,
            ['invAllowanceChargeService' => $service],
        );
        $deps = TypedMock::build(
            SoToInvoiceDependencies::class,
            ['acsoR' => $acsoR],
        );

        $converter->soToInvoiceSoAllowanceCharges(7, 11, $deps, $hydrator);

        Assert::same(11, $saved['inv_id']);
        Assert::same(3, $saved['allowance_charge_id']);
        Assert::same(12.5, $saved['amount']);
        Assert::same(2.5, $saved['vat_or_tax']);
    }

    public function aQuoteChargeIsCopiedToTheInvoiceWithItsRecordedVat(): void
    {
        $charge = new QuoteAllowanceCharge(
            quote_id: 5,
            allowance_charge_id: 3,
            amount: 12.5,
            vat_or_tax: 2.5,
        );
        $reader = TypedMock::of(EntityReader::class);
        $reader->shouldReceive('getIterator')->andReturnUsing(
            static function () use ($charge): \Generator {
                yield $charge;
            },
        );
        $acqR = TypedMock::of(QuoteAllowanceChargeRepository::class);
        $acqR->shouldReceive('repoACQquery')->with(5)->andReturn($reader);
        $hydrator = TypedMock::of(FormHydrator::class);
        $hydrator->shouldReceive('populateAndValidate')->andReturn(true);
        $saved = [];
        $service = TypedMock::of(InvAllowanceChargeService::class);
        $service->shouldReceive('copyInvAllowanceCharge')->once()
            ->andReturnUsing(
                static function (
                    InvAllowanceCharge $model,
                    array $array,
                ) use (&$saved): void {
                    $saved = $array;
                },
            );
        $controller = (new ReflectionClass(QuoteController::class))
            ->newInstanceWithoutConstructor();
        (new ReflectionProperty(
            QuoteController::class,
            'inv_allowance_charge_service',
        ))->setValue($controller, $service);

        (new ReflectionMethod(
            QuoteController::class,
            'quoteToInvoiceQuoteAllowanceCharges',
        ))->invoke($controller, 5, 11, $acqR, $hydrator);

        Assert::same(11, $saved['inv_id']);
        Assert::same(3, $saved['allowance_charge_id']);
        Assert::same(12.5, $saved['amount']);
        Assert::same(2.5, $saved['vat_or_tax']);
    }

    public function noConverterAsksAnEmptyEntityForItsAllowanceChargeId(): void
    {
        $root = dirname(__DIR__, 4) . '/src/Invoice/';
        foreach (['SalesOrder/SalesOrderToInvoiceConverter.php',
            'Quote/Trait/QuoteToInvoice.php'] as $file) {
            Assert::false(
                str_contains(
                    (string) file_get_contents($root . $file),
                    'InvAllowanceChargeForm::show(',
                ),
            );
        }
    }
}
