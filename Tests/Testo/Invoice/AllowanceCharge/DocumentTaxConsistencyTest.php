<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\AllowanceCharge;

use App\Infrastructure\Persistence\AllowanceCharge\AllowanceCharge;
use App\Infrastructure\Persistence\InvAllowanceCharge\InvAllowanceCharge;
use App\Infrastructure\Persistence\QuoteAllowanceCharge\QuoteAllowanceCharge;
use App\Infrastructure\Persistence\SalesOrderAllowanceCharge\SalesOrderAllowanceCharge;
use App\Infrastructure\Persistence\TaxRate\TaxRate;
use App\Invoice\AllowanceCharge\AllowanceChargeRepository;
use App\Invoice\InvAllowanceCharge\InvAllowanceChargeRepository;
use App\Invoice\InvAllowanceCharge\InvAllowanceChargeService;
use App\Invoice\Quote\QuoteRepository;
use App\Invoice\QuoteAllowanceCharge\QuoteAllowanceChargeRepository;
use App\Invoice\QuoteAllowanceCharge\QuoteAllowanceChargeService;
use App\Invoice\SalesOrder\SalesOrderRepository;
use App\Invoice\SalesOrder\SalesOrderToInvoiceConverter;
use App\Invoice\SalesOrder\SoToInvoiceDependencies;
use App\Invoice\SalesOrderAllowanceCharge\SalesOrderAllowanceChargeRepository;
use App\Invoice\SalesOrderAllowanceCharge\SalesOrderAllowanceChargeService;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\FormModel\FormHydrator;

/**
 * A document level charge of 12.50 at the catalogue's 20% rate carries VAT
 * of 2.50 on a quote, on a sales order and on an invoice, and the
 * conversion to an invoice keeps the VAT the sales order recorded. As long
 * as the tax rate has not changed in between, the three documents agree.
 */
#[Test]
final class DocumentTaxConsistencyTest
{
    private const float AMOUNT = 12.5;

    private const float VAT = 2.5;

    private function charge(float $rate): AllowanceCharge
    {
        $charge = new AllowanceCharge(
            identifier: true,
            reason_code: 'FC',
            reason: 'Freight',
            amount: 12,
        );
        $charge->setId(3);
        $charge->setTaxRate(
            new TaxRate('S', 'S', '', 'Standard', $rate, true),
        );
        return $charge;
    }

    private function catalogue(
        float $rate = 20.0,
    ): AllowanceChargeRepository {
        $repository = TypedMock::of(AllowanceChargeRepository::class);
        $repository->shouldReceive('repoAllowanceChargequery')
            ->with(3)->andReturn($this->charge($rate));
        return $repository;
    }

    public function quoteSalesOrderAndInvoiceCarryTheSameVat(): void
    {
        $row = ['allowance_charge_id' => 3, 'amount' => self::AMOUNT];

        $quoteRepository = TypedMock::of(
            QuoteAllowanceChargeRepository::class,
        );
        $quoteRepository->shouldReceive('save');
        $quotes = TypedMock::of(QuoteRepository::class);
        $quotes
            ->shouldReceive('repoQuoteUnLoadedquery')->andReturn(null);
        $quote = new QuoteAllowanceCharge();
        (new QuoteAllowanceChargeService(
            $quoteRepository,
            $this->catalogue(),
            $quotes,
        ))->saveQuoteAllowanceCharge($quote, $row + ['quote_id' => 5]);

        $orderRepository = TypedMock::of(
            SalesOrderAllowanceChargeRepository::class,
        );
        $orderRepository->shouldReceive('save');
        $orders = TypedMock::of(SalesOrderRepository::class);
        $orders->shouldReceive('repoSalesOrderUnLoadedquery')
            ->andReturn(null);
        $order = new SalesOrderAllowanceCharge();
        (new SalesOrderAllowanceChargeService(
            $orderRepository,
            $this->catalogue(),
            $orders,
        ))->saveSalesOrderAllowanceCharge(
            $order,
            $row + ['sales_order_id' => 7],
        );

        $invoice = $this->convert(new SalesOrderAllowanceCharge(
            sales_order_id: 7,
            allowance_charge_id: 3,
            amount: self::AMOUNT,
            vat_or_tax: self::VAT,
        ), 20.0);

        Assert::same(self::VAT, $quote->getVatOrTax());
        Assert::same(self::VAT, $order->getVatOrTax());
        Assert::same(self::VAT, $invoice->getVatOrTax());
    }

    public function conversionKeepsTheVatTheSalesOrderRecorded(): void
    {
        $source = new SalesOrderAllowanceCharge(
            sales_order_id: 7,
            allowance_charge_id: 3,
            amount: self::AMOUNT,
            vat_or_tax: self::VAT,
        );

        $invoice = $this->convert($source, 20.0);

        Assert::same($source->getAmount(), $invoice->getAmount());
        Assert::same($source->getVatOrTax(), $invoice->getVatOrTax());
    }

    public function conversionKeepsTheRecordedVatWhenTheRateLaterChanges(): void
    {
        $source = new SalesOrderAllowanceCharge(
            sales_order_id: 7,
            allowance_charge_id: 3,
            amount: self::AMOUNT,
            vat_or_tax: self::VAT,
        );

        $invoice = $this->convert($source, 10.0);

        Assert::same(self::VAT, $invoice->getVatOrTax());
    }

    private function convert(
        SalesOrderAllowanceCharge $source,
        float $catalogueRate,
    ): InvAllowanceCharge {
        $reader = TypedMock::of(EntityReader::class);
        $reader->shouldReceive('getIterator')->andReturnUsing(
            static function () use ($source): \Generator {
                yield $source;
            },
        );
        $orders = TypedMock::of(SalesOrderAllowanceChargeRepository::class);
        $orders->shouldReceive('repoACSOquery')->andReturn($reader);
        $hydrator = TypedMock::of(FormHydrator::class);
        $hydrator->shouldReceive('populateAndValidate')->andReturn(true);
        $saved = null;
        $invoices = TypedMock::of(InvAllowanceChargeRepository::class);
        $invoices->shouldReceive('save')->once()->andReturnUsing(
            static function (InvAllowanceCharge $model) use (&$saved): void {
                $saved = $model;
            },
        );
        $converter = TypedMock::build(
            SalesOrderToInvoiceConverter::class,
            ['invAllowanceChargeService' => new InvAllowanceChargeService(
                $invoices,
                $this->catalogue($catalogueRate),
            )],
        );
        $deps = TypedMock::build(
            SoToInvoiceDependencies::class,
            ['acsoR' => $orders],
        );

        $converter->soToInvoiceSoAllowanceCharges(7, 11, $deps, $hydrator);

        Assert::notNull($saved);
        return $saved;
    }
}
