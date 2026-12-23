<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

use App\Infrastructure\Persistence\AllowanceCharge\AllowanceCharge;
use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Group\Group;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\InvAmount\InvAmount;
use App\Infrastructure\Persistence\Quote\Quote;
use App\Infrastructure\Persistence\QuoteAllowanceCharge\QuoteAllowanceCharge;
use App\Infrastructure\Persistence\QuoteItem\QuoteItem;
use App\Infrastructure\Persistence\QuoteItemAllowanceCharge\QuoteItemAllowanceCharge;
use App\Infrastructure\Persistence\SalesOrder\SalesOrder;
use App\Infrastructure\Persistence\TaxRate\TaxRate;
use App\Infrastructure\Persistence\User\User;
use App\Invoice\Helpers\NumberHelper;
use App\Invoice\InvAllowanceCharge\InvAllowanceChargeService;
use App\Invoice\InvAmount\InvAmountService;
use App\Invoice\InvItem\InvItemRepository;
use App\Invoice\InvItem\InvItemService;
use App\Invoice\InvItemAmount\InvItemAmountRepository;
use App\Invoice\QuoteAllowanceCharge\QuoteAllowanceChargeRepository;
use App\Invoice\QuoteAmount\QuoteAmountRepository;
use App\Invoice\QuoteItem\QuoteItemRepository;
use App\Invoice\QuoteItem\QuoteItemService;
use App\Invoice\QuoteItemAmount\QuoteItemAmountRepository;
use App\Invoice\QuoteItemAmount\QuoteItemAmountService;
use App\Invoice\Quote\QuoteRepository;
use App\Invoice\QuoteTaxRate\QuoteTaxRateRepository;
use App\Invoice\SalesOrder\SalesOrderToInvoiceConverter;
use App\Invoice\SalesOrder\SoToInvoiceDependencies;
use Mockery as m;
use Yiisoft\FormModel\FormHydrator;

/**
 * One seeded, random Quote -> Sales Order -> Invoice -> Credit Note run on
 * the real schema, using the application's own converters and services.
 *
 * Every number is drawn from the seed, so "seed N" always rebuilds the same
 * quote and a failure can be replayed exactly. Each hop starts from an empty
 * identity map (world->reset()), as a separate web request would.
 *
 * The client is Peppol active: it has a fully set up ClientPeppol with
 * virtual identifiers (ChainPeppolClient), so a chain that passes can be
 * handed to a Peppol test, which builds and validates the electronic
 * invoice for clientId() and its invoice and credit note, with no further
 * client set up. ClientIsPeppolActiveTest pins that this holds.
 */
final class ChainRun
{
    /** Counts runs in this process so shared-database rows stay unique. */
    private static int $runs = 0;

    /** Unique per run, so runs can share one database. */
    private readonly int $tag;

    private readonly ChainRandom $random;

    private readonly ChainWorld $world;

    private int $userId = 0;

    private int $clientId = 0;

    /** @var array<string, int> */
    private array $groupIds = [];

    /** @var list<int> */
    private array $rateIds = [];

    /** @var list<int> */
    private array $catalogueIds = [];

    public int $quoteId = 0;

    public int $soId = 0;

    public int $invId = 0;

    public int $creditId = 0;

    /** A cash discount on the quote's header, carried to the order and invoice. */
    public float $discount = 0.0;

    public function __construct(
        public readonly int $seed,
        ?ChainWorld $world = null,
        public ?string $vat = null,
        public readonly bool $addedTax = false,
    ) {
        $this->random = new ChainRandom($seed);
        $this->world = $world ?? ChainWorld::shared();
        $this->tag = ++self::$runs;
    }

    public function world(): ChainWorld
    {
        return $this->world;
    }

    /** The run's user, who owns its client and documents. */
    public function userId(): int
    {
        return $this->userId;
    }

    /** The run's client, which is Peppol active. */
    public function clientId(): int
    {
        return $this->clientId;
    }

    /** Stage 1: random quote with items, allowances and charges. */
    public function stageQuote(): self
    {
        $this->applyVatSetting();
        $this->seedBaseData();
        $this->seedQuote();
        $this->calculateQuote();
        return $this;
    }

    /** Stage 2: the quote becomes a sales order. */
    public function stageSalesOrder(): self
    {
        $this->applyVatSetting();
        $this->quoteToSalesOrder();
        return $this;
    }

    /** Stage 3: the sales order becomes an invoice. */
    public function stageInvoice(): self
    {
        $this->applyVatSetting();
        $this->salesOrderToInvoice();
        return $this;
    }

    /** Stage 4: a credit note counterbalances the invoice. */
    public function stageCreditNote(): self
    {
        $this->applyVatSetting();
        $this->creditNote();
        return $this;
    }

    public function execute(): void
    {
        $this->stageQuote()->stageSalesOrder()->stageInvoice()
            ->stageCreditNote();
    }

    /** The VAT registration setting this run is made under. */
    private function applyVatSetting(): void
    {
        $this->world->useSetting('enable_vat_registration', $this->vat);
    }

    private function seedBaseData(): void
    {
        $w = $this->world;
        $user = new User(
            'virtual-user-' . $this->tag,
            'user' . $this->tag . '@example.test',
            'x',
        );
        $client = new Client(
            client_name: 'Virtual Client',
            client_surname: 'Virtual',
            client_email: 'client@example.test',
            client_active: true,
        );
        $groups = [
            'quote' => new Group('Quote group', 'Q{{{id}}}', 1, 3),
            'so' => new Group('Sales order group', 'S{{{id}}}', 1, 3),
            'inv' => new Group('Invoice group', 'I{{{id}}}', 1, 3),
            'credit' => new Group('Credit Note Group', 'C{{{id}}}', 1, 3),
        ];
        $rates = [
            new TaxRate('S', 'S', '', 'Standard', 20.0, true),
            new TaxRate('R', 'AA', '', 'Reduced', 5.0, false),
        ];
        $w->save($user, $client, ...array_values($groups), ...$rates);
        $this->userId = $user->reqId();
        $this->clientId = $client->reqId();
        $w->save(ChainPeppolClient::forClient($this->clientId));
        foreach ($groups as $key => $group) {
            $this->groupIds[$key] = $group->reqId();
        }
        foreach ($rates as $rate) {
            $this->rateIds[] = $rate->reqId();
        }
        $definitions = [
            [false, '95', 'Trade discount', 5],
            [false, '64', 'Special agreement', 3],
            [true, 'FC', 'Freight', 7],
            [true, 'ABK', 'Miscellaneous', 2],
        ];
        $catalogue = [];
        foreach ($definitions as [$isCharge, $code, $reason, $amount]) {
            $ac = new AllowanceCharge(
                identifier: $isCharge,
                reason_code: $code,
                reason: $reason,
                amount: $amount,
            );
            $ac->setTaxRate($rates[0]);
            $catalogue[] = $ac;
        }
        $w->save(...$catalogue);
        foreach ($catalogue as $ac) {
            $this->catalogueIds[] = $ac->reqId();
        }
    }

    private function seedQuote(): void
    {
        $w = $this->world;
        $w->reset();
        $quote = new Quote(
            client_id: $this->clientId,
            user_id: $this->userId,
            group_id: $this->groupIds['quote'],
            status_id: 1,
            number: 'Q' . $this->tag,
            url_key: 'chain-' . $this->tag,
        );
        $quote->setClient($w->load(Client::class, $this->clientId));
        $quote->setGroup($w->load(Group::class, $this->groupIds['quote']));
        $quote->setUser($w->load(User::class, $this->userId));
        $quote->setDiscountAmount($this->discount);
        $w->save($quote);
        $this->quoteId = $quote->reqId();

        $itemCount = $this->random->getInt(1, 4);
        for ($order = 1; $order <= $itemCount; $order++) {
            $this->seedQuoteItem($order);
        }
        for ($n = $this->random->getInt(0, 2); $n > 0; $n--) {
            $this->seedQuoteAllowanceCharge();
        }
        if ($this->addedTax) {
            $this->seedQuoteTaxRate();
        }
    }

    /**
     * One added tax rate (20%), on the items alone or on the items and
     * their tax. Only a run without VAT registration works its amount out.
     */
    private function seedQuoteTaxRate(): void
    {
        $this->world->execute(
            'INSERT INTO quote_tax_rate (quote_id, tax_rate_id, '
            . 'include_item_tax, quote_tax_rate_amount) VALUES ('
            . $this->quoteId . ', ' . $this->rateIds[0] . ', '
            . $this->random->getInt(0, 1) . ', 0)',
        );
    }

    private function seedQuoteItem(int $order): void
    {
        $w = $this->world;
        $w->reset();
        $rateId = $this->rateIds[$this->random->getInt(0, 1)];
        $item = new QuoteItem(
            name: 'Virtual item ' . $order,
            quantity: (float) $this->random->getInt(1, 9),
            price: $this->random->getInt(100, 20000) / 100,
            discount_amount: $this->random->getInt(0, 1) * 0.5,
            order: $order,
            quote_id: $this->quoteId,
            tax_rate_id: $rateId,
        );
        $item->setQuote($w->load(Quote::class, $this->quoteId));
        $item->setTaxRate($w->load(TaxRate::class, $rateId));
        $w->save($item);
        $itemId = $item->reqId();
        for ($n = $this->random->getInt(0, 2); $n > 0; $n--) {
            $w->reset();
            $acId = $this->catalogueIds[$this->random->getInt(0, 3)];
            $ac = $w->load(AllowanceCharge::class, $acId);
            // The VAT on a charge is not always the item's rate: it may be
            // exempt (0%) or reduced (5%) while the item is on another rate.
            $vatRate = [0.0, 0.05, 0.20][$this->random->getInt(0, 2)];
            $itemAc = new QuoteItemAllowanceCharge(
                quote_id: $this->quoteId,
                quote_item_id: $itemId,
                allowance_charge_id: $acId,
                amount: (float) $ac->getAmount(),
                vat_or_tax: round((float) $ac->getAmount() * $vatRate, 2),
            );
            $itemAc->setQuote($w->load(Quote::class, $this->quoteId));
            $itemAc->setQuoteItem($w->load(QuoteItem::class, $itemId));
            $itemAc->setAllowanceCharge($ac);
            $w->save($itemAc);
        }
    }

    private function seedQuoteAllowanceCharge(): void
    {
        $w = $this->world;
        $w->reset();
        $acId = $this->catalogueIds[$this->random->getInt(0, 3)];
        $ac = $w->load(AllowanceCharge::class, $acId);
        $docAc = new QuoteAllowanceCharge(
            quote_id: $this->quoteId,
            allowance_charge_id: $acId,
            amount: (float) $ac->getAmount(),
            vat_or_tax: round((float) $ac->getAmount() * 0.20, 2),
        );
        $docAc->setQuote($w->load(Quote::class, $this->quoteId));
        $docAc->setAllowanceCharge($ac);
        $w->save($docAc);
    }

    private function hydrator(): FormHydrator
    {
        $hydrator = m::mock(FormHydrator::class);
        $hydrator->shouldReceive('populateAndValidate')->andReturn(true);
        return $hydrator;
    }

    private function calculateQuote(): void
    {
        $w = $this->world;
        $w->reset();
        $itemService = $w->get(QuoteItemService::class);
        $qiaR = $w->get(QuoteItemAmountRepository::class);
        $qiaS = $w->get(QuoteItemAmountService::class);
        $items = $w->get(QuoteItemRepository::class)
            ->repoQuoteItemIdquery($this->quoteId);
        /** @var QuoteItem $item */
        foreach ($items as $item) {
            $itemService->saveQuoteItemAmount(
                $item->reqId(),
                (float) $item->getQuantity(),
                (float) $item->getPrice(),
                (float) $item->getDiscountAmount(),
                $item->getTaxRate()?->getTaxRatePercent(),
                $qiaR,
                $qiaS,
            );
        }
        // The first calculation creates the amount row that an added tax
        // is worked out on, so the app's next recalculation is run too.
        for ($pass = $this->addedTax ? 2 : 1; $pass > 0; $pass--) {
            $w->reset();
            $w->get(NumberHelper::class)->calculateQuote(
                $this->quoteId,
                $w->get(QuoteAllowanceChargeRepository::class),
                $w->get(QuoteItemRepository::class),
                $qiaR,
                $w->get(QuoteTaxRateRepository::class),
                $w->get(QuoteAmountRepository::class),
                $w->get(QuoteRepository::class),
            );
        }
    }

    private function quoteToSalesOrder(): void
    {
        $w = $this->world;
        $w->reset();
        $so = new SalesOrder(
            quote_id: $this->quoteId,
            client_id: $this->clientId,
            user_id: $this->userId,
            group_id: $this->groupIds['so'],
            status_id: 1,
            number: 'S' . $this->tag,
            url_key: 'chain-so-' . $this->tag,
        );
        $so->setClient($w->load(Client::class, $this->clientId));
        $so->setGroup($w->load(Group::class, $this->groupIds['so']));
        $so->setUser($w->load(User::class, $this->userId));
        $so->setQuote($w->load(Quote::class, $this->quoteId));
        $so->setDiscountAmount($this->discount);
        $w->save($so);
        $this->soId = $so->reqId();

        $w->reset();
        $harness = $w->get(ChainQuoteToSoHarness::class);
        $harness->copy($this->quoteId, $this->soId, $this->hydrator());
        $w->reset();
        $harness->copyAmount($this->quoteId, $this->soId);
    }

    private function salesOrderToInvoice(): void
    {
        $w = $this->world;
        $w->reset();
        $inv = $this->newInv('inv', 'I', 1);
        $inv->setSoId($this->soId);
        $inv->setDiscountAmount($this->discount);
        $w->save($inv);
        $this->invId = $inv->reqId();

        $w->reset();
        $converter = $w->get(SalesOrderToInvoiceConverter::class);
        $deps = $w->get(SoToInvoiceDependencies::class);
        $converter->soToInvoiceSoItems(
            $this->soId,
            $this->invId,
            $this->hydrator(),
            $deps,
        );
        $converter->soToInvoiceSoAllowanceCharges(
            $this->soId,
            $this->invId,
            $deps,
            $this->hydrator(),
        );
        $converter->soToInvoiceSoTaxRates(
            $this->soId,
            $this->invId,
            $deps,
            $this->hydrator(),
        );
        $w->reset();
        $converter->soToInvoiceSoAmount(
            $w->load(SalesOrder::class, $this->soId),
            $w->load(Inv::class, $this->invId),
            $deps,
        );
    }

    private function creditNote(): void
    {
        $w = $this->world;
        $w->reset();
        $credit = $this->newInv('credit', 'C', 12);
        $w->save($credit);
        $this->creditId = $credit->reqId();

        $w->reset();
        $w->get(InvItemService::class)->initializeCreditInvItems(
            $this->invId,
            (string) $this->creditId,
            $w->get(InvItemRepository::class),
            $w->get(InvItemAmountRepository::class),
        );
        $w->reset();
        $w->get(InvAllowanceChargeService::class)
            ->initializeCreditInvAllowanceCharges(
                $this->invId,
                $this->creditId,
            );
        $w->reset();
        $w->get(InvAmountService::class)->initializeCreditInvAmount(
            new InvAmount(),
            $this->invId,
            (string) $this->creditId,
        );
    }

    private function newInv(string $group, string $prefix, int $status): Inv
    {
        $w = $this->world;
        $inv = new Inv(
            client_id: $this->clientId,
            user_id: $this->userId,
            group_id: $this->groupIds[$group],
            status_id: $status,
            payment_method: 0,
            number: $prefix . $this->tag,
            url_key: 'chain-' . $prefix . $this->tag,
        );
        $inv->setClient($w->load(Client::class, $this->clientId));
        $inv->setGroup($w->load(Group::class, $this->groupIds[$group]));
        $inv->setUser($w->load(User::class, $this->userId));
        return $inv;
    }
}
