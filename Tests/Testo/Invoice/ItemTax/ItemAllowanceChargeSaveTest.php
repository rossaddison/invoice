<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ItemTax;

use App\Infrastructure\Persistence\AllowanceCharge\AllowanceCharge;
use App\Infrastructure\Persistence\InvItem\InvItem;
use App\Infrastructure\Persistence\InvItemAllowanceCharge\InvItemAllowanceCharge;
use App\Infrastructure\Persistence\InvItemAmount\InvItemAmount;
use App\Infrastructure\Persistence\QuoteItem\QuoteItem;
use App\Infrastructure\Persistence\QuoteItemAllowanceCharge\QuoteItemAllowanceCharge;
use App\Infrastructure\Persistence\QuoteItemAmount\QuoteItemAmount;
use App\Infrastructure\Persistence\TaxRate\TaxRate;
use App\Invoice\AllowanceCharge\AllowanceChargeRepository;
use App\Invoice\Helpers\NumberHelper;
use App\Invoice\InvAmount\InvAmountService;
use App\Invoice\InvItemAllowanceCharge\InvItemAllowanceChargeController;
use App\Invoice\InvItemAllowanceCharge\InvItemAllowanceChargeRepository;
use App\Invoice\InvItemAllowanceCharge\InvItemAllowanceChargeService;
use App\Invoice\InvItemAllowanceCharge\IiacAddDeps;
use App\Invoice\InvItemAllowanceCharge\IiacEditDeps;
use App\Invoice\InvItemAmount\InvItemAmountRepository;
use App\Invoice\Quote\QuoteRepository;
use App\Invoice\QuoteAmount\QuoteAmountService;
use App\Invoice\QuoteItem\QuoteItemRepository;
use App\Invoice\QuoteItemAllowanceCharge\QiacAddDeps;
use App\Invoice\QuoteItemAllowanceCharge\QiacEditDeps;
use App\Invoice\QuoteItemAllowanceCharge\QuoteItemAllowanceChargeController;
use App\Invoice\QuoteItemAllowanceCharge\QuoteItemAllowanceChargeRepository;
use App\Invoice\QuoteItemAllowanceCharge\QuoteItemAllowanceChargeService;
use App\Invoice\QuoteItemAmount\QuoteItemAmountRepository;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use Psr\Http\Message\ResponseInterface;
use ReflectionClass;
use ReflectionProperty;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;

/**
 * Pins what the charge/allowance screens write to the item amount when a
 * charge or allowance is added, and when an existing one is edited, on a
 * quote and on an invoice. The same item and the same charge (10, VAT 2.00)
 * and allowance (5, VAT 1.00) as ItemTaxFormulasTest.
 *
 * Adding gives the figure on paper (37.00), and so does editing or deleting
 * on a quote, with VAT registration on or off. Editing on an invoice gives
 * 38.00 with VAT on and 37.00 with VAT off; that records a known fault, not
 * an endorsement. See
 * docs/QUOTE_ITEM_TAX_AND_EARLY_SETTLEMENT_DECEMBER_2026.md.
 */
#[Test]
final class ItemAllowanceChargeSaveTest
{
    private function reader(array $items): object
    {
        $reader = TypedMock::of(EntityReader::class);
        $reader->shouldReceive('getIterator')->andReturnUsing(
            static function () use ($items): \Generator {
                yield from $items;
            }
        );
        return $reader;
    }

    private function taxRate(): TaxRate
    {
        $rate = new TaxRate();
        $rate->setTaxRatePercent(20.0);
        return $rate;
    }

    /** @param class-string $class */
    private function setProperty(
        object $target,
        string $class,
        string $name,
        object $value,
    ): void {
        (new ReflectionProperty($class, $name))->setValue($target, $value);
    }

    private function webService(): WebControllerService
    {
        $web = TypedMock::of(WebControllerService::class);
        $web->shouldReceive('getRedirectResponse')
            ->andReturn(TypedMock::of(ResponseInterface::class));
        return $web;
    }

    private function settings(string $vat): SettingRepository
    {
        $s = TypedMock::of(SettingRepository::class);
        $s->shouldReceive('getSetting')
            ->with('enable_vat_registration')
            ->andReturn($vat);
        return $s;
    }

    /** @return array{0: float, 1: float, 2: float} subtotal, tax, total */
    private function quote(
        bool $edit,
        string $vat,
        bool $editAllowance = false,
        float $chargeVat = 2.0,
        float $allowanceVat = 1.0,
    ): array
    {
        $charge = new QuoteItemAllowanceCharge();
        $charge->setAllowanceCharge(new AllowanceCharge(identifier: true));
        $charge->setAmount(10.0);
        $charge->setVatOrTax($chargeVat);
        $allowance = new QuoteItemAllowanceCharge();
        $allowance->setAllowanceCharge(new AllowanceCharge(identifier: false));
        $allowance->setAmount(5.0);
        $allowance->setVatOrTax($allowanceVat);

        $item = new QuoteItem();
        $item->setQuantity(2.0);
        $item->setPrice(100.0);
        $item->setDiscountAmount(10.0);
        $item->setTaxRate($this->taxRate());
        $amount = new QuoteItemAmount();
        $amount->setQuoteItem($item);

        $acqiR = TypedMock::of(QuoteItemAllowanceChargeRepository::class);
        $acqiR->shouldReceive('repoQuoteItemquery')
            ->andReturn($this->reader([$charge, $allowance]));
        $qiaR = TypedMock::of(QuoteItemAmountRepository::class);
        $qiaR->shouldReceive('repoQuoteItemAmountquery')->andReturn($amount);
        // The calculated amount must be written back, exactly once.
        $qiaR->shouldReceive('save')->once()->with($amount);

        $service = TypedMock::of(QuoteItemAllowanceChargeService::class);
        $service->shouldReceive('saveQuoteItemAllowanceCharge');
        $quoteAmount = TypedMock::of(QuoteAmountService::class);
        $quoteAmount->shouldReceive('updateQuoteAmount');

        $class = QuoteItemAllowanceChargeController::class;
        $controller = (new ReflectionClass($class))
            ->newInstanceWithoutConstructor();
        $this->setProperty($controller, $class, 'acqiService', $service);
        $this->setProperty(
            $controller,
            $class,
            'quoteAmountService',
            $quoteAmount,
        );
        $this->setProperty(
            $controller,
            $class,
            'numberHelper',
            TypedMock::of(NumberHelper::class),
        );
        $parentClass = (new ReflectionClass($class))->getParentClass();
        $parent = $parentClass === false ? $class : $parentClass->name;
        $this->setProperty(
            $controller,
            $parent,
            'webService',
            $this->webService(),
        );
        $this->setProperty($controller, $parent, 'sR', $this->settings($vat));

        if ($edit) {
            $deps = TypedMock::build(QiacEditDeps::class, [
                'acqiR' => $acqiR,
                'qiaR' => $qiaR,
            ]);
            $method = new \ReflectionMethod($class, 'performEditSave');
            $edited = $editAllowance ? $allowance : $charge;
            $vatOrTax = $editAllowance ? $allowanceVat : $chargeVat;
            $method->invoke($controller, $edited, [], $vatOrTax, 1, 7, $deps);
        } else {
            $deps = TypedMock::build(QiacAddDeps::class, [
                'acqiR' => $acqiR,
                'qiaR' => $qiaR,
            ]);
            $method = new \ReflectionMethod($class, 'performAddSave');
            $method->invoke($controller, $charge, [], 2.0, 1, '7', $deps);
        }
        return [
            round((float) $amount->getSubtotal(), 2),
            round((float) $amount->getTaxTotal(), 2),
            round((float) $amount->getTotal(), 2),
        ];
    }

    /** @return array{0: float, 1: float, 2: float} subtotal, tax, total */
    private function invoice(
        bool $edit,
        string $vat,
        bool $editAllowance = false,
    ): array
    {
        $charge = new InvItemAllowanceCharge();
        $charge->setAllowanceCharge(new AllowanceCharge(identifier: true));
        $charge->setAmount(10.0);
        $charge->setVatOrTax(2.0);
        $allowance = new InvItemAllowanceCharge();
        $allowance->setAllowanceCharge(new AllowanceCharge(identifier: false));
        $allowance->setAmount(5.0);
        $allowance->setVatOrTax(1.0);

        $item = new InvItem();
        $item->setQuantity(2.0);
        $item->setPrice(100.0);
        $item->setDiscountAmount(10.0);
        $item->setTaxRate($this->taxRate());
        $amount = new InvItemAmount();
        $amount->setInvItem($item);

        $aciiR = TypedMock::of(InvItemAllowanceChargeRepository::class);
        $aciiR->shouldReceive('repoInvItemquery')
            ->andReturn($this->reader([$charge, $allowance]));
        $iiaR = TypedMock::of(InvItemAmountRepository::class);
        $iiaR->shouldReceive('repoInvItemAmountquery')->andReturn($amount);
        // The calculated amount must be written back, exactly once.
        $iiaR->shouldReceive('save')->once()->with($amount);

        $service = TypedMock::of(InvItemAllowanceChargeService::class);
        $service->shouldReceive('saveInvItemAllowanceCharge');
        $invAmount = TypedMock::of(InvAmountService::class);
        $invAmount->shouldReceive('updateInvAmount');

        $class = InvItemAllowanceChargeController::class;
        $controller = (new ReflectionClass($class))
            ->newInstanceWithoutConstructor();
        $this->setProperty($controller, $class, 'aciiService', $service);
        $this->setProperty(
            $controller,
            $class,
            'invAmountService',
            $invAmount,
        );
        $this->setProperty(
            $controller,
            $class,
            'numberHelper',
            TypedMock::of(NumberHelper::class),
        );
        $parentClass = (new ReflectionClass($class))->getParentClass();
        $parent = $parentClass === false ? $class : $parentClass->name;
        $this->setProperty(
            $controller,
            $parent,
            'webService',
            $this->webService(),
        );
        $this->setProperty($controller, $parent, 'sR', $this->settings($vat));

        if ($edit) {
            $deps = TypedMock::build(IiacEditDeps::class, [
                'aciiR' => $aciiR,
                'iiaR' => $iiaR,
            ]);
            $method = new \ReflectionMethod($class, 'performEditSave');
            $edited = $editAllowance ? $allowance : $charge;
            $vatOrTax = $editAllowance ? 1.0 : 2.0;
            $method->invoke($controller, $edited, [], $vatOrTax, 1, 7, $deps);
        } else {
            $deps = TypedMock::build(IiacAddDeps::class, [
                'aciiR' => $aciiR,
                'iiaR' => $iiaR,
            ]);
            $method = new \ReflectionMethod($class, 'performAddSave');
            $method->invoke($controller, $charge, [], 2.0, 1, '7', $deps);
        }
        return [
            round((float) $amount->getSubtotal(), 2),
            round((float) $amount->getTaxTotal(), 2),
            round((float) $amount->getTotal(), 2),
        ];
    }

    public function addingToAQuoteItemGivesTheFigureOnPaper(): void
    {
        // (200 - 20) x 20% + 2 - 1 = 37.
        Assert::same([205.0, 37.0, 222.0], $this->quote(false, '1'));
    }

    public function editingOnAQuoteItemAddsEachVatOnceWithVatOn(): void
    {
        // (200 - 20) x 20% = 36, +2 -1 = 37, as when it was added.
        Assert::same([205.0, 37.0, 222.0], $this->quote(true, '1'));
    }

    public function editingOnAQuoteItemGivesTheSameFigureWithVatOff(): void
    {
        // The setting makes no difference to the quote: (200 - 20) x 20% = 36,
        // +2 -1 = 37, as when the charge was added.
        Assert::same([205.0, 37.0, 222.0], $this->quote(true, '0'));
    }

    public function editingAnAllowanceOnAQuoteItemAddsEachVatOnce(): void
    {
        Assert::same([205.0, 37.0, 222.0], $this->quote(true, '1', true));
    }

    public function editingAnAllowanceOnAQuoteGivesTheSameWithVatOff(): void
    {
        Assert::same([205.0, 37.0, 222.0], $this->quote(true, '0', true));
    }

    public function editingAQuoteItemTaxesAChargeAtItsOwnRate(): void
    {
        // A charge of 10 at 5% (VAT 0.50) and an allowance of 5 at 5% (0.25)
        // on a 20% item: (200 - 20) x 20% + 0.50 - 0.25 = 36.25, VAT on or off.
        Assert::same(
            [205.0, 36.25, 221.25],
            $this->quote(true, '1', false, 0.5, 0.25),
        );
        Assert::same(
            [205.0, 36.25, 221.25],
            $this->quote(true, '0', false, 0.5, 0.25),
        );
    }

    public function deletingAnAllowanceTaxesTheRemainingChargeOnce(): void
    {
        $charge = new QuoteItemAllowanceCharge();
        $charge->setAllowanceCharge(new AllowanceCharge(identifier: true));
        $charge->setAmount(10.0);
        $charge->setVatOrTax(2.0);
        $deleted = new QuoteItemAllowanceCharge();
        $deleted->setQuoteItemId(7);

        $item = new QuoteItem();
        $item->setQuantity(2.0);
        $item->setPrice(100.0);
        $item->setDiscountAmount(10.0);
        $item->setTaxRate($this->taxRate());
        $amount = new QuoteItemAmount();
        $amount->setQuoteItem($item);

        $acqiR = TypedMock::of(QuoteItemAllowanceChargeRepository::class);
        $acqiR->shouldReceive('delete')->once()->with($deleted);
        $acqiR->shouldReceive('repoQuoteItemquery')
            ->andReturn($this->reader([$charge]));
        $qiaR = TypedMock::of(QuoteItemAmountRepository::class);
        $qiaR->shouldReceive('repoQuoteItemAmountquery')->andReturn($amount);
        $qiaR->shouldReceive('save')->once()->with($amount);

        $service = new QuoteItemAllowanceChargeService(
            $acqiR,
            TypedMock::of(AllowanceChargeRepository::class),
            TypedMock::of(QuoteRepository::class),
            TypedMock::of(QuoteItemRepository::class),
        );
        $service->deleteQuoteItemAllowanceCharge($deleted, $qiaR, $acqiR);

        // (200 - 20) x 20% = 36, + the remaining charge's VAT 2 = 38.
        Assert::same(
            [210.0, 38.0, 228.0],
            [
                round((float) $amount->getSubtotal(), 2),
                round((float) $amount->getTaxTotal(), 2),
                round((float) $amount->getTotal(), 2),
            ],
        );
    }

    public function addingToAnInvoiceItemGivesTheFigureOnPaper(): void
    {
        Assert::same([205.0, 37.0, 222.0], $this->invoice(false, '1'));
    }

    public function editingOnAnInvoiceItemCountsTheVatTwiceWithVatOn(): void
    {
        Assert::same([205.0, 38.0, 223.0], $this->invoice(true, '1'));
    }

    public function editingOnAnInvoiceItemAddsNoVatWithVatOff(): void
    {
        Assert::same([205.0, 37.0, 222.0], $this->invoice(true, '0'));
    }

    public function editingAnAllowanceOnAnInvoiceCountsTheVatTwiceWithVatOn(): void
    {
        Assert::same([205.0, 38.0, 223.0], $this->invoice(true, '1', true));
    }

    public function editingAnAllowanceOnAnInvoiceAddsNoVatWithVatOff(): void
    {
        Assert::same([205.0, 37.0, 222.0], $this->invoice(true, '0', true));
    }
}
