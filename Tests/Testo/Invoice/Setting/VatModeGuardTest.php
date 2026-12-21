<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Setting;

use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\Quote\Quote;
use App\Infrastructure\Persistence\SalesOrder\SalesOrder;
use App\Infrastructure\Persistence\Setting\Setting;
use App\Infrastructure\Persistence\User\User;
use App\Invoice\Client\ClientRepository;
use App\Invoice\Group\GroupRepository;
use App\Invoice\Inv\InvRepository;
use App\Invoice\Inv\InvService;
use App\Invoice\InvAuditLog\InvAuditFieldDiffer;
use App\Invoice\InvAuditLog\InvAuditLogRepository;
use App\Invoice\InvItem\InvItemRepository;
use App\Invoice\Quote\QuoteService;
use App\Invoice\SalesOrder\SalesOrderService;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\Setting\VatDocumentExistsException;
use App\Invoice\Setting\VatModeGuard;
use App\User\UserService;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\ChainRun;
use Tests\Testo\Support\ChainWorld;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Translator\TranslatorInterface;

/**
 * VAT and non-VAT documents must not share a database: once one VAT document
 * exists, no document can be added without VAT registration.
 */
#[Test]
final class VatModeGuardTest
{
    private const string KEY = 'vat.document.exists.no.non.vat';

    /**
     * @param string $setting enable_vat_registration
     * @param string $marker vat_document_created
     */
    private function guard(
        string $setting,
        string $marker,
        bool $vatItemExists,
        ?SettingRepository $settings = null,
    ): VatModeGuard {
        if ($settings === null) {
            $settings = TypedMock::of(SettingRepository::class);
            $settings->shouldReceive('getSetting')
                ->with(VatModeGuard::VAT_SETTING)
                ->andReturn($setting);
            $settings->shouldReceive('getSetting')
                ->with(VatModeGuard::CREATED_SETTING)
                ->andReturn($marker);
        }
        $items = TypedMock::of(InvItemRepository::class);
        $items->shouldReceive('repoVatItemExists')->andReturn($vatItemExists);
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(
            static fn (string $id): string => $id,
        );
        return new VatModeGuard($settings, $items, $translator);
    }

    private function refused(VatModeGuard $guard): ?string
    {
        try {
            $guard->assertNewDocumentAllowed();
        } catch (VatDocumentExistsException $e) {
            return $e->getMessage();
        }
        return null;
    }

    public function withVatRegistrationEveryDocumentIsAllowed(): void
    {
        Assert::null($this->refused($this->guard('1', '1', true)));
        Assert::null($this->refused($this->guard('1', '', false)));
    }

    public function withoutVatRegistrationAFreshDatabaseIsAllowed(): void
    {
        Assert::null($this->refused($this->guard('0', '', false)));
        Assert::null($this->refused($this->guard('', '', false)));
    }

    public function withoutVatRegistrationARecordedVatDocumentRefuses(): void
    {
        Assert::same(
            self::KEY,
            $this->refused($this->guard('0', '1', false)),
        );
    }

    public function withoutVatRegistrationAFlaggedVatItemRefuses(): void
    {
        // A database from before the marker existed: its VAT invoices are
        // known by the items that were flagged.
        Assert::same(
            self::KEY,
            $this->refused($this->guard('0', '', true)),
        );
    }

    public function aSettingThatIsNotSetIsNotVatRegistration(): void
    {
        Assert::same(
            self::KEY,
            $this->refused($this->guard('', '1', false)),
        );
    }

    public function theFirstVatDocumentRecordsThatOneExists(): void
    {
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')
            ->with(VatModeGuard::VAT_SETTING)->andReturn('1');
        $settings->shouldReceive('getSetting')
            ->with(VatModeGuard::CREATED_SETTING)->andReturn('');
        $settings->shouldReceive('withKey')
            ->with(VatModeGuard::CREATED_SETTING)->andReturnNull();
        $settings->shouldReceive('save')->once()->with(
            m::on(static fn (Setting $s): bool =>
                $s->getSettingKey() === VatModeGuard::CREATED_SETTING
                && $s->getSettingValue() === '1'),
        );
        $settings->shouldReceive('setSetting')->once()
            ->with(VatModeGuard::CREATED_SETTING, '1');

        $this->guard('1', '', false, $settings)->recordNewDocument();
        Assert::true(true);
    }

    public function aDocumentWithoutVatOrAnAlreadyRecordedOneWritesNothing(): void
    {
        foreach ([['0', ''], ['', ''], ['1', '1']] as [$setting, $marker]) {
            $settings = TypedMock::of(SettingRepository::class);
            $settings->shouldReceive('getSetting')
                ->with(VatModeGuard::VAT_SETTING)->andReturn($setting);
            $settings->shouldReceive('getSetting')
                ->with(VatModeGuard::CREATED_SETTING)->andReturn($marker);
            $settings->shouldReceive('save')->never();
            $this->guard($setting, $marker, false, $settings)
                ->recordNewDocument();
        }
        Assert::true(true);
    }

    /**
     * @return array{
     *     client_id: int,
     *     group_id: int,
     *     date_created: string
     * }
     */
    private function quoteArray(ChainRun $run, ChainWorld $world): array
    {
        $group = $world->row('SELECT id FROM "group" ORDER BY id LIMIT 1');
        return [
            'client_id' => $run->clientId(),
            'group_id' => (int) $group['id'],
            'date_created' => '2026-12-21',
        ];
    }

    private function saveNewQuote(ChainWorld $world, ChainRun $run): void
    {
        $world->reset();
        $world->get(QuoteService::class)->saveQuote(
            $world->load(User::class, $run->userId()),
            new Quote(),
            $this->quoteArray($run, $world),
            $world->get(SettingRepository::class),
            $world->get(GroupRepository::class),
        );
    }

    /**
     * @return array<string, string>
     */
    private function attempts(ChainWorld $world, ChainRun $run): array
    {
        $user = $world->load(User::class, $run->userId());
        $settings = $world->get(SettingRepository::class);
        $groups = $world->get(GroupRepository::class);
        $attempts = [
            'quote' => static fn (): Quote => $world->get(QuoteService::class)
                ->saveQuote($user, new Quote(), [], $settings, $groups),
            'sales order' => static fn (): SalesOrder => $world
                ->get(SalesOrderService::class)
                ->saveSo(new SalesOrder(), []),
            'invoice' => fn (): Inv => $this->invService($world)
                ->saveInv($user, new Inv(), [], $settings, $groups),
        ];
        $outcome = [];
        foreach ($attempts as $document => $attempt) {
            try {
                $attempt();
                $outcome[$document] = 'saved';
            } catch (VatDocumentExistsException $e) {
                $outcome[$document] = $e->getMessage();
            }
        }
        return $outcome;
    }

    private function invService(ChainWorld $world): InvService
    {
        return new InvService(
            $world->get(InvRepository::class),
            TypedMock::of(TranslatorInterface::class),
            $world->get(ClientRepository::class),
            $world->get(GroupRepository::class),
            $world->dbal,
            TypedMock::of(UserService::class),
            TypedMock::of(InvAuditLogRepository::class),
            new InvAuditFieldDiffer(),
            $world->get(VatModeGuard::class),
        );
    }

    /** @return array<string, string> */
    private function allRefused(): array
    {
        return [
            'quote' => self::KEY,
            'sales order' => self::KEY,
            'invoice' => self::KEY,
        ];
    }

    public function aVatQuoteMakesTheServicesRefuseANonVatDocument(): void
    {
        // A database of its own: no other test's documents may be in it.
        $world = new ChainWorld();
        $run = (new ChainRun(1, $world, '1'))->stageQuote();
        $settings = $world->get(SettingRepository::class);
        Assert::same('', $settings->getSetting(VatModeGuard::CREATED_SETTING));

        $this->saveNewQuote($world, $run);

        Assert::same(
            '1',
            $world->get(SettingRepository::class)
                ->getSetting(VatModeGuard::CREATED_SETTING),
        );
        $world->useSetting(VatModeGuard::VAT_SETTING, '0');
        Assert::same(
            '1',
            $world->get(SettingRepository::class)
                ->getSetting(VatModeGuard::CREATED_SETTING),
        );
        Assert::same(
            $this->allRefused(),
            $this->attempts($world, $run),
        );
    }

    public function aNonVatDatabaseCanStillMoveToVat(): void
    {
        $world = new ChainWorld();
        $run = (new ChainRun(1, $world, '0'))->stageQuote();

        $this->saveNewQuote($world, $run);
        Assert::same(
            '',
            $world->get(SettingRepository::class)
                ->getSetting(VatModeGuard::CREATED_SETTING),
        );

        // The first quote has no number yet; numbers are unique.
        $world->execute("UPDATE quote SET number = 'N1' WHERE number = ''");
        $world->useSetting(VatModeGuard::VAT_SETTING, '1');
        $this->saveNewQuote($world, $run);
        Assert::same(
            '1',
            $world->get(SettingRepository::class)
                ->getSetting(VatModeGuard::CREATED_SETTING),
        );
    }

    public function aDatabaseWithFlaggedVatItemsButNoMarkerRefuses(): void
    {
        $world = new ChainWorld();
        $run = (new ChainRun(1, $world, '0'))->stageQuote()
            ->stageSalesOrder()->stageInvoice();
        $items = $world->get(InvItemRepository::class);
        Assert::false($items->repoVatItemExists());

        // From before the marker existed: VAT invoices are known by their
        // flagged items.
        $world->execute('UPDATE inv_item SET belongs_to_vat_invoice = 1');
        Assert::true($items->repoVatItemExists());
        Assert::same(
            '',
            $world->get(SettingRepository::class)
                ->getSetting(VatModeGuard::CREATED_SETTING),
        );
        Assert::same($this->allRefused(), $this->attempts($world, $run));
    }
}
