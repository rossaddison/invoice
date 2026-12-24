<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ItemTax;

use App\Infrastructure\Persistence\AllowanceCharge\AllowanceCharge;
use App\Infrastructure\Persistence\InvItemAllowanceCharge\InvItemAllowanceCharge;
use App\Infrastructure\Persistence\QuoteItemAllowanceCharge\QuoteItemAllowanceCharge;
use App\Infrastructure\Persistence\SalesOrderItemAllowanceCharge\{
    SalesOrderItemAllowanceCharge,
};
use App\Invoice\InvItem\InvItemAmountData;
use App\Invoice\InvItem\InvItemController;
use App\Invoice\InvItem\InvItemService;
use App\Invoice\InvItemAllowanceCharge\InvItemAllowanceChargeRepository;
use App\Invoice\InvItemAmount\InvItemAmountRepository;
use App\Invoice\InvItemAmount\InvItemAmountService;
use App\Invoice\QuoteItem\QuoteItemService;
use App\Invoice\QuoteItemAllowanceCharge\QuoteItemAllowanceChargeRepository;
use App\Invoice\QuoteItemAmount\QuoteItemAmountRepository;
use App\Invoice\QuoteItemAmount\QuoteItemAmountService;
use App\Invoice\SalesOrderItem\SalesOrderItemService;
use App\Invoice\SalesOrderItemAllowanceCharge\{
    SalesOrderItemAllowanceChargeRepository,
};
use App\Invoice\SalesOrderItemAmount\SalesOrderItemAmountRepository;
use App\Invoice\SalesOrderItemAmount\SalesOrderItemAmountService;
use App\Invoice\Setting\SettingRepository;
use ReflectionClass;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;

/**
 * Pins what each item-tax path produces today, for one item and the same
 * charge and allowance, so a change to any formula shows up here on purpose.
 * See docs/QUOTE_ITEM_TAX_AND_EARLY_SETTLEMENT_DECEMBER_2026.md.
 *
 * The item: quantity 2, price 100, discount 10 per unit (20 in all), 20% rate.
 * One charge of 10 (its own VAT 2.00) and one allowance of 5 (VAT 1.00).
 * The correct figure on paper is (200 - 20) x 20% + 2.00 - 1.00 = 37.00.
 *
 * These tests do not say the figures are right. Where a path gives 38.00 it
 * is recording a known fault, not endorsing it.
 */
#[Test]
final class ItemTaxFormulasTest
{
    private const float QTY = 2.0;
    private const float PRICE = 100.0;
    private const float DISCOUNT = 10.0;
    private const float RATE = 20.0;

    /** @return EntityReader<array-key, array|object>&\Mockery\MockInterface */
    private function reader(array $items): object
    {
        $reader = TypedMock::of(EntityReader::class);
        // getIterator() is declared to return a Generator, so give a fresh
        // one on each call.
        $reader->shouldReceive('getIterator')->andReturnUsing(
            static function () use ($items): \Generator {
                yield from $items;
            }
        );
        return $reader;
    }

    private function ac(bool $charge): AllowanceCharge
    {
        return new AllowanceCharge(identifier: $charge);
    }

    /**
     * @param array<string, float|int|string|null> $row
     * @return array{subtotal: float, taxtotal: float, total: float}
     */
    private function figures(array $row): array
    {
        return [
            'subtotal' => round((float) ($row['subtotal'] ?? 0.0), 2),
            'taxtotal' => round((float) ($row['taxtotal'] ?? 0.0), 2),
            'total' => round((float) ($row['total'] ?? 0.0), 2),
        ];
    }

    private function quoteAcs(float $chargeVat, float $allowanceVat): array
    {
        $charge = new QuoteItemAllowanceCharge();
        $charge->setAllowanceCharge($this->ac(true));
        $charge->setAmount(10.0);
        $charge->setVatOrTax($chargeVat);
        $allowance = new QuoteItemAllowanceCharge();
        $allowance->setAllowanceCharge($this->ac(false));
        $allowance->setAmount(5.0);
        $allowance->setVatOrTax($allowanceVat);
        return [$charge, $allowance];
    }

    private function invAcs(float $chargeVat, float $allowanceVat): array
    {
        $charge = new InvItemAllowanceCharge();
        $charge->setAllowanceCharge($this->ac(true));
        $charge->setAmount(10.0);
        $charge->setVatOrTax($chargeVat);
        $allowance = new InvItemAllowanceCharge();
        $allowance->setAllowanceCharge($this->ac(false));
        $allowance->setAmount(5.0);
        $allowance->setVatOrTax($allowanceVat);
        return [$charge, $allowance];
    }

    private function soAcs(float $chargeVat, float $allowanceVat): array
    {
        $charge = new SalesOrderItemAllowanceCharge();
        $charge->setAllowanceCharge($this->ac(true));
        $charge->setAmount(10.0);
        $charge->setVatOrTax($chargeVat);
        $allowance = new SalesOrderItemAllowanceCharge();
        $allowance->setAllowanceCharge($this->ac(false));
        $allowance->setAmount(5.0);
        $allowance->setVatOrTax($allowanceVat);
        return [$charge, $allowance];
    }

    /** @return array{subtotal: float, taxtotal: float, total: float} */
    private function quoteItem(float $chargeVat, float $allowanceVat): array
    {
        $acqiR = TypedMock::of(QuoteItemAllowanceChargeRepository::class);
        $acqiR->shouldReceive('repoQuoteItemquery')->andReturn(
            $this->reader($this->quoteAcs($chargeVat, $allowanceVat))
        );
        $service = (new ReflectionClass(QuoteItemService::class))
            ->newInstanceWithoutConstructor();
        $prop = new \ReflectionProperty(QuoteItemService::class, 'acqiR');
        $prop->setValue($service, $acqiR);
        $qiar = TypedMock::of(QuoteItemAmountRepository::class);
        $qiar->shouldReceive('repoCount')->andReturn(0);
        $captured = [];
        $qias = TypedMock::of(QuoteItemAmountService::class);
        $qias->shouldReceive('saveQuoteItemAmountNoForm')->andReturnUsing(
            /** @param array<string, float|int|string|null> $array */
            static function (object $model, array $array) use (&$captured): void {
                $captured = $array;
            }
        );
        $service->saveQuoteItemAmount(
            42,
            self::QTY,
            self::PRICE,
            self::DISCOUNT,
            self::RATE,
            $qiar,
            $qias,
        );
        return $this->figures($captured);
    }

    /** @return array{subtotal: float, taxtotal: float, total: float} */
    private function invItemService(
        float $chargeVat,
        float $allowanceVat,
    ): array {
        $aciiR = TypedMock::of(InvItemAllowanceChargeRepository::class);
        $aciiR->shouldReceive('repoInvItemquery')->andReturn(
            $this->reader($this->invAcs($chargeVat, $allowanceVat))
        );
        $service = (new ReflectionClass(InvItemService::class))
            ->newInstanceWithoutConstructor();
        $prop = new \ReflectionProperty(InvItemService::class, 'aciiR');
        $prop->setValue($service, $aciiR);
        $iiar = TypedMock::of(InvItemAmountRepository::class);
        $iiar->shouldReceive('repoInvItemAmountquery')->andReturn(null);
        $iiar->shouldReceive('repoCount')->andReturn(0);
        $captured = [];
        $iias = TypedMock::of(InvItemAmountService::class);
        $iias->shouldReceive('saveInvItemAmountNoForm')->andReturnUsing(
            /** @param array<string, float|int|string|null> $array */
            static function (object $model, array $array) use (&$captured): void {
                $captured = $array;
            }
        );
        $service->saveInvItemAmount(
            42,
            self::QTY,
            self::PRICE,
            self::DISCOUNT,
            self::RATE,
            $iias,
            $iiar,
        );
        return $this->figures($captured);
    }

    /** @return array{subtotal: float, taxtotal: float, total: float} */
    private function invItemController(string $vatSetting): array
    {
        $s = TypedMock::of(SettingRepository::class);
        $s->shouldReceive('getSetting')
            ->with('enable_vat_registration')
            ->andReturn($vatSetting);
        $iiar = TypedMock::of(InvItemAmountRepository::class);
        $iiar->shouldReceive('repoCount')->andReturn(0);
        $captured = [];
        $iias = TypedMock::of(InvItemAmountService::class);
        $iias->shouldReceive('saveInvItemAmountNoForm')->andReturnUsing(
            /** @param array<string, float|int|string|null> $array */
            static function (object $model, array $array) use (&$captured): void {
                $captured = $array;
            }
        );
        $controller = (new ReflectionClass(InvItemController::class))
            ->newInstanceWithoutConstructor();
        $controller->saveInvItemAmount(
            new InvItemAmountData(
                42,
                self::QTY,
                self::PRICE,
                self::DISCOUNT,
                10.0,
                5.0,
                self::RATE,
            ),
            $iias,
            $iiar,
            $s,
        );
        return $this->figures($captured);
    }

    /** @return array{subtotal: float, taxtotal: float, total: float} */
    private function salesOrderItem(
        float $chargeVat,
        float $allowanceVat,
    ): array
    {
        $acsoiR = TypedMock::of(
            SalesOrderItemAllowanceChargeRepository::class
        );
        $acsoiR->shouldReceive('repoSalesOrderItemquery')
            ->andReturn(
                $this->reader($this->soAcs($chargeVat, $allowanceVat))
            );
        $service = (new ReflectionClass(SalesOrderItemService::class))
            ->newInstanceWithoutConstructor();
        $prop = new \ReflectionProperty(
            SalesOrderItemService::class,
            'acsoiR',
        );
        $prop->setValue($service, $acsoiR);
        $soiar = TypedMock::of(SalesOrderItemAmountRepository::class);
        $soiar->shouldReceive('repoCount')->andReturn(0);
        $captured = [];
        $soias = TypedMock::of(SalesOrderItemAmountService::class);
        $soias->shouldReceive('saveSalesOrderItemAmountNoForm')
            ->andReturnUsing(
                /** @param array<string, float|int|string|null> $array */
                static function (
                    object $model,
                    array $array,
                ) use (&$captured): void {
                    $captured = $array;
                }
            );
        $service->saveSalesOrderItemAmount(
            42,
            self::QTY,
            self::PRICE,
            self::DISCOUNT,
            self::RATE,
            $soiar,
            $soias,
        );
        return $this->figures($captured);
    }

    public function quoteItemServiceTaxesTheItemThenAddsEachVatOnce(): void
    {
        $row = $this->quoteItem(2.0, 1.0);

        Assert::same(205.0, $row['subtotal']);
        // (200 - 20) x 20% = 36, +2 -1 = 37, as the invoice item service.
        Assert::same(37.0, $row['taxtotal']);
        Assert::same(222.0, $row['total']);
    }

    public function invoiceItemServiceTaxesTheItemThenAddsEachVatOnce(): void
    {
        $row = $this->invItemService(2.0, 1.0);

        Assert::same(205.0, $row['subtotal']);
        // (200 - 20) x 20% = 36, +2 -1 = 37. The figure on paper.
        Assert::same(37.0, $row['taxtotal']);
        Assert::same(222.0, $row['total']);
    }

    public function invoiceControllerVatOnLeavesTheAllowanceInTheBase(): void
    {
        $row = $this->invItemController('1');

        Assert::same(205.0, $row['subtotal']);
        // (200 - 20 + 10) x 20% = 38; the allowance and its VAT are ignored.
        Assert::same(38.0, $row['taxtotal']);
        Assert::same(223.0, $row['total']);
    }

    public function invoiceControllerVatOffTakesTheAllowanceOffTheBase(): void
    {
        $row = $this->invItemController('0');

        Assert::same(205.0, $row['subtotal']);
        // (200 - 20 + 10 - 5) x 20% = 37, no allowance/charge VAT added.
        Assert::same(37.0, $row['taxtotal']);
        Assert::same(222.0, $row['total']);
    }

    public function salesOrderItemTaxesTheItemThenAddsEachVatOnce(): void
    {
        $row = $this->salesOrderItem(2.0, 1.0);

        Assert::same(205.0, $row['subtotal']);
        // (200 - 20) x 20% = 36, +2 -1 = 37, as the quote and the invoice.
        Assert::same(37.0, $row['taxtotal']);
        Assert::same(222.0, $row['total']);
    }

    public function salesOrderQuoteAndInvoiceAgreeWhenTheChargeRateDiffers(): void
    {
        // A charge and an allowance on a 5% rate while the item is on 20%:
        // VAT 0.50 on the charge of 10 and 0.25 on the allowance of 5.
        // (200 - 20) x 20% + 0.50 - 0.25 = 36.25 on every document.
        Assert::same(36.25, $this->invItemService(0.5, 0.25)['taxtotal']);
        Assert::same(36.25, $this->quoteItem(0.5, 0.25)['taxtotal']);
        Assert::same(36.25, $this->salesOrderItem(0.5, 0.25)['taxtotal']);
    }

    public function salesOrderKeepsAnExemptChargeUntaxed(): void
    {
        // A charge of 10 carrying no VAT of its own: the item's rate applies
        // to the item only, so the tax is (200 - 20) x 20% = 36, not 38.
        $row = $this->salesOrderItem(0.0, 0.0);

        Assert::same(36.0, $row['taxtotal']);
        Assert::same(36.0, $this->quoteItem(0.0, 0.0)['taxtotal']);
    }
}
