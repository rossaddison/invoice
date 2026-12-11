<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareInvitation;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Infrastructure\Persistence\TaxRate\TaxRate;
use App\Infrastructure\Persistence\Unit\Unit;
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

/** The first invoice belongs to an admin: the one who made the invitation, else the first admin; never a cleaner. */
#[Test]
final class HomeCareFirstInvoiceOwnerTest
{
    private const int CLEANER = 30;

    /**
     * Runs raise() until it asks for the owner's user, and returns the id it asked for (null when it never did).
     *
     * @param list<string> $adminIds
     */
    private function ownerAskedFor(array $adminIds, int $createdBy): ?int
    {
        $asked = null;
        /** @var UserRepository&m\MockInterface $users */
        $users = m::mock(UserRepository::class);
        $users->shouldReceive('findById')->andReturnUsing(static function (int $id) use (&$asked): never {
            $asked = $id;
            throw new \RuntimeException('stop here');
        });
        /** @var TaxRateRepository&m\MockInterface $taxRates */
        $taxRates = m::mock(TaxRateRepository::class);
        $taxRates->shouldReceive('repoFirstByIdQuery')->andReturn(new TaxRate());
        /** @var UnitRepository&m\MockInterface $units */
        $units = m::mock(UnitRepository::class);
        $units->shouldReceive('repoFirstByIdQuery')->andReturn(new Unit());
        /** @var Manager&m\MockInterface $rbac */
        $rbac = m::mock(Manager::class);
        $rbac->shouldReceive('getUserIdsByRoleName')->with('admin')->andReturn($adminIds);

        $invoice = new HomeCareFirstInvoice(
            $users,
            m::mock(ProductService::class),
            $taxRates,
            $units,
            m::mock(InvRepository::class),
            m::mock(InvService::class),
            m::mock(GroupRepository::class),
            m::mock(InvItemService::class),
            m::mock(ProductRepository::class),
            m::mock(InvItemAmountService::class),
            m::mock(InvItemAmountRepository::class),
            m::mock(SettingRepository::class),
            m::mock(InvRecalculator::class),
            m::mock(ProductClientService::class),
            m::mock(PaymentService::class),
            m::mock(PaymentMethodRepository::class),
            m::mock(FormHydrator::class),
            $rbac,
        );
        $invitation = new HomeCareInvitation(dwelling_id: 3, created_by_user_id: $createdBy);
        try {
            $invoice->raise($invitation, new Client(), new Dwelling(), new \DateTimeImmutable('2026-12-11 12:00:00'));
        } catch (\RuntimeException) {
            // the stop above: the owner was chosen
        }
        return $asked;
    }

    public function anAdminWhoMadeTheInvitationOwnsItsInvoice(): void
    {
        Assert::same($this->ownerAskedFor(['5', '12', '20'], 12), 12);
    }

    public function aCleanerWhoMadeTheInvitationLeavesTheInvoiceToTheFirstAdmin(): void
    {
        Assert::same($this->ownerAskedFor(['12', '5', '20'], self::CLEANER), 5);
    }

    public function withNoAdminNothingIsRaised(): void
    {
        Assert::null($this->ownerAskedFor([], self::CLEANER));
    }
}
