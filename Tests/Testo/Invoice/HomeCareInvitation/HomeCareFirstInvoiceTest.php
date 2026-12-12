<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareInvitation;

use App\Auth\Form\HomeCareSignupForm;
use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\InvAmount\InvAmount;
use App\Infrastructure\Persistence\PaymentMethod\PaymentMethod;
use App\Infrastructure\Persistence\Product\Product;
use App\Infrastructure\Persistence\TaxRate\TaxRate;
use App\Infrastructure\Persistence\Unit\Unit;
use App\Infrastructure\Persistence\User\User;
use App\Invoice\Group\GroupRepository;
use App\Invoice\Helpers\InvRecalculator;
use App\Invoice\HomeCareInvitation\HomeCareFirstInvoice;
use App\Invoice\Inv\InvRepository;
use App\Invoice\Inv\InvService;
use App\Invoice\InvItem\InvItemService;
use App\Invoice\InvItemAmount\InvItemAmountRepository;
use App\Invoice\InvItemAmount\InvItemAmountService;
use App\Invoice\Payment\PaymentService;
use App\Invoice\PaymentMethod\PaymentMethodRepository;
use App\Invoice\Product\ProductRepository;
use App\Invoice\Product\ProductService;
use App\Invoice\ProductClient\ProductClientService;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\TaxRate\TaxRateRepository;
use App\Invoice\Unit\UnitRepository;
use App\User\UserRepository;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Rbac\Manager;

/**
 * The first invoice raised when a customer confirms: one line at the invitation's price, sent, and either left unpaid
 * or recorded as cash. Everything it talks to is a mock; the owner rule has its own test.
 */
#[Test]
final class HomeCareFirstInvoiceTest
{
    private const int INV_ID = 55;

    private \DateTimeImmutable $now;

    private m\MockInterface $taxRates;

    private m\MockInterface $formHydrator;

    private m\MockInterface $invService;

    private m\MockInterface $invoices;

    private m\MockInterface $invItemService;

    private m\MockInterface $recalculator;

    private m\MockInterface $payments;

    private m\MockInterface $paymentMethods;

    private m\MockInterface $productClients;

    private m\MockInterface $saved;

    private m\MockInterface $amount;

    public function __construct()
    {
        $this->now = new \DateTimeImmutable('2026-12-11 12:00:00');
        $this->fresh();
    }

    /** The class is built once, so every test builds its own mocks. */
    private function fresh(bool $taxRate = true, bool $validates = true, bool $persisted = true, float $total = 20.0): HomeCareFirstInvoice
    {
        /** @var TaxRate&m\MockInterface $tax */
        $tax = m::mock(TaxRate::class);
        $tax->shouldReceive('reqId')->andReturn(2);
        /** @var Unit&m\MockInterface $unit */
        $unit = m::mock(Unit::class);
        $unit->shouldReceive('reqId')->andReturn(3);
        /** @var TaxRateRepository&m\MockInterface $taxRates */
        $taxRates = m::mock(TaxRateRepository::class);
        $taxRates->shouldReceive('repoFirstByIdQuery')->andReturn($taxRate ? $tax : null);
        $this->taxRates = $taxRates;
        /** @var UnitRepository&m\MockInterface $units */
        $units = m::mock(UnitRepository::class);
        $units->shouldReceive('repoFirstByIdQuery')->andReturn($unit);

        /** @var User&m\MockInterface $user */
        $user = m::mock(User::class);
        /** @var UserRepository&m\MockInterface $users */
        $users = m::mock(UserRepository::class);
        $users->shouldReceive('findById')->with(7)->andReturn($user);
        /** @var Manager&m\MockInterface $rbac */
        $rbac = m::mock(Manager::class);
        $rbac->shouldReceive('getUserIdsByRoleName')->with('admin')->andReturn(['7']);

        /** @var Product&m\MockInterface $product */
        $product = m::mock(Product::class);
        $product->shouldReceive('reqId')->andReturn(4);
        /** @var ProductService&m\MockInterface $productService */
        $productService = m::mock(ProductService::class);
        $productService->shouldReceive('findOrCreateHomeCareServiceProduct')->with(5, 2, 3)->andReturn($product);

        /** @var InvAmount&m\MockInterface $amount */
        $amount = m::mock(InvAmount::class);
        $amount->shouldReceive('setInv');
        $amount->shouldReceive('getTotal')->andReturn($total);
        $this->amount = $amount;
        /** @var Inv&m\MockInterface $saved */
        $saved = m::mock(Inv::class);
        $saved->shouldReceive('hasIdentity')->andReturn($persisted);
        $saved->shouldReceive('getNumber')->andReturn('');
        $saved->shouldReceive('setNumber');
        $saved->shouldReceive('setStatusId');
        $saved->shouldReceive('setPaymentMethod');
        $saved->shouldReceive('getInvAmount')->andReturn($amount);
        $saved->shouldReceive('reqId')->andReturn(self::INV_ID);
        $this->saved = $saved;

        /** @var InvService&m\MockInterface $invService */
        $invService = m::mock(InvService::class);
        $invService->shouldReceive('withTransaction')->andReturnUsing(static function (callable $fn): void {
            $fn();
        });
        $invService->shouldReceive('saveInv')->andReturn($saved);
        $this->invService = $invService;
        /** @var FormHydrator&m\MockInterface $formHydrator */
        $formHydrator = m::mock(FormHydrator::class);
        $formHydrator->shouldReceive('populateAndValidate')->andReturn($validates);
        $this->formHydrator = $formHydrator;
        /** @var SettingRepository&m\MockInterface $settings */
        $settings = m::mock(SettingRepository::class);
        $settings->shouldReceive('getSetting')->with('default_invoice_group')->andReturn('1');
        /** @var GroupRepository&m\MockInterface $groups */
        $groups = m::mock(GroupRepository::class);
        $groups->shouldReceive('generateNumber')->andReturn('INV-1');

        /** @var InvRepository&m\MockInterface $invoices */
        $invoices = m::mock(InvRepository::class);
        $invoices->shouldReceive('save');
        $invoices->shouldReceive('repoInvLoadInvAmountquery')->andReturn($saved);
        $invoices->shouldReceive('repoInvUnLoadedquery')->andReturn($saved);
        $this->invoices = $invoices;
        /** @var InvItemService&m\MockInterface $invItemService */
        $invItemService = m::mock(InvItemService::class);
        $this->invItemService = $invItemService;
        /** @var InvRecalculator&m\MockInterface $recalculator */
        $recalculator = m::mock(InvRecalculator::class);
        $this->recalculator = $recalculator;
        /** @var ProductClientService&m\MockInterface $productClients */
        $productClients = m::mock(ProductClientService::class);
        $this->productClients = $productClients;
        /** @var PaymentService&m\MockInterface $payments */
        $payments = m::mock(PaymentService::class);
        $this->payments = $payments;
        /** @var PaymentMethod&m\MockInterface $cash */
        $cash = m::mock(PaymentMethod::class);
        $cash->shouldReceive('reqId')->andReturn(6);
        /** @var PaymentMethodRepository&m\MockInterface $paymentMethods */
        $paymentMethods = m::mock(PaymentMethodRepository::class);
        $paymentMethods->shouldReceive('repoPaymentMethodByNameQuery')->with('Cash')->andReturn($cash);
        $this->paymentMethods = $paymentMethods;

        return new HomeCareFirstInvoice(
            $users,
            $productService,
            $taxRates,
            $units,
            $invoices,
            $invService,
            $groups,
            $invItemService,
            m::mock(ProductRepository::class),
            m::mock(InvItemAmountService::class),
            m::mock(InvItemAmountRepository::class),
            $settings,
            $recalculator,
            $productClients,
            $payments,
            $paymentMethods,
            $formHydrator,
            $rbac,
        );
    }

    private function invitation(string $payment = HomeCareSignupForm::PAYMENT_WILL_PAY_TODAY, string $service = 'window_cleaning'): HomeCareInvitation
    {
        return new HomeCareInvitation(
            dwelling_id: 3,
            client_name: 'Virtual',
            client_surname: 'Testerson',
            mobile: '+441632960123',
            price: 20.0,
            payment_option: $payment,
            service: $service,
            created_by_user_id: 7,
        );
    }

    private function client(): Client
    {
        /** @var Client&m\MockInterface $client */
        $client = m::mock(Client::class);
        $client->shouldReceive('reqId')->andReturn(21);
        return $client;
    }

    private function dwelling(): Dwelling
    {
        return new Dwelling(family_id: 5, house_number_numeric: 12);
    }

    public function anUnpaidInvoiceHasOneLineAtTheInvitationsPriceAndNothingIsPaid(): void
    {
        $first = $this->fresh();
        $this->invItemService->shouldReceive('addInvItemProduct')->once()->andReturnUsing(
            function (object $model, array $item, string $invId): int {
                Assert::same($invId, (string) self::INV_ID);
                Assert::same($item['price'], 20.0);
                Assert::same($item['product_id'], 4);
                Assert::same($item['description'], 'Window Cleaning');
                return 1;
            },
        );
        $this->productClients->shouldReceive('syncFromInvItems')->once()->with(21, [4]);
        $this->recalculator->shouldReceive('recalculate')->once()->with(self::INV_ID);
        $this->payments->shouldReceive('savePayment')->never();

        Assert::same($first->raise($this->invitation(), $this->client(), $this->dwelling(), $this->now), self::INV_ID);
    }

    public function aServiceThatIsNotOnTheListLeavesTheLineDescriptionAlone(): void
    {
        $first = $this->fresh();
        $this->invItemService->shouldReceive('addInvItemProduct')->once()->andReturnUsing(
            function (object $model, array $item): int {
                Assert::false(array_key_exists('description', $item));
                return 1;
            },
        );
        $this->productClients->shouldReceive('syncFromInvItems');
        $this->recalculator->shouldReceive('recalculate');

        Assert::same($first->raise($this->invitation(service: ''), $this->client(), $this->dwelling(), $this->now), self::INV_ID);
    }

    public function paidInCashRecordsTheCashPaymentForTheWholeTotal(): void
    {
        $first = $this->fresh();
        $this->invItemService->shouldReceive('addInvItemProduct')->andReturn(1);
        $this->productClients->shouldReceive('syncFromInvItems');
        $this->recalculator->shouldReceive('recalculate')->twice();
        $this->payments->shouldReceive('savePayment')->once()->andReturnUsing(
            function (object $model, array $payment): void {
                Assert::same($payment['inv_id'], self::INV_ID);
                Assert::same($payment['payment_method_id'], 6);
                Assert::same($payment['amount'], 20.0);
                Assert::same($payment['payment_date'], '2026-12-11');
            },
        );

        $result = $first->raise($this->invitation(HomeCareSignupForm::PAYMENT_HAVE_PAID_CASH), $this->client(), $this->dwelling(), $this->now);

        Assert::same($result, self::INV_ID);
    }

    public function anInvoiceWithNothingToPayRecordsNoCash(): void
    {
        $first = $this->fresh(total: 0.0);
        $this->invItemService->shouldReceive('addInvItemProduct')->andReturn(1);
        $this->productClients->shouldReceive('syncFromInvItems');
        $this->recalculator->shouldReceive('recalculate')->once();
        $this->payments->shouldReceive('savePayment')->never();

        $first->raise($this->invitation(HomeCareSignupForm::PAYMENT_HAVE_PAID_CASH), $this->client(), $this->dwelling(), $this->now);
    }

    public function withoutATaxRateNothingIsRaised(): void
    {
        $first = $this->fresh(taxRate: false);
        $this->invService->shouldReceive('withTransaction')->never();

        Assert::null($first->raise($this->invitation(), $this->client(), $this->dwelling(), $this->now));
    }

    public function anInvoiceThatDoesNotValidateIsNotRaised(): void
    {
        $first = $this->fresh(validates: false);
        $this->invItemService->shouldReceive('addInvItemProduct')->never();
        $this->recalculator->shouldReceive('recalculate')->never();

        Assert::null($first->raise($this->invitation(), $this->client(), $this->dwelling(), $this->now));
    }

    public function anInvoiceThatWasNotSavedIsNotRaised(): void
    {
        $first = $this->fresh(persisted: false);
        $this->invItemService->shouldReceive('addInvItemProduct')->never();

        Assert::null($first->raise($this->invitation(), $this->client(), $this->dwelling(), $this->now));
    }
}
