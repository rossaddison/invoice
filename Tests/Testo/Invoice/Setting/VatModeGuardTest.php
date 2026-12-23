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

    public function aSettingThatIsNotSetIsVatRegisteredAsInTheTaxCalculations(): void
    {
        // NumberHelper charges no added tax unless the setting is '0'.
        Assert::null($this->refused($this->guard('', '1', true)));
    }

    public function theFirstVatDocumentRecordsThatOneExists(): void
    {
        foreach (['1', ''] as $setting) {
            $this->assertRecords($setting);
        }
    }

    private function assertRecords(string $setting): void
    {
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')
            ->with(VatModeGuard::VAT_SETTING)->andReturn($setting);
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

        $this->guard($setting, '', false, $settings)->recordNewDocument();
        Assert::true(true);
    }

    public function aDocumentWithoutVatOrAnAlreadyRecordedOneWritesNothing(): void
    {
        $cases = [['0', ''], ['0', '1'], ['1', '1'], ['', '1']];
        foreach ($cases as [$setting, $marker]) {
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
     * One new document through each entry point that saves one: the quote,
     * the sales order (add and save), the invoice (save and copy) and the
     * invoice from a recurring one. Each call loads what it needs afresh.
     *
     * @return array<string, \Closure(): void>
     */
    private function entryPoints(ChainWorld $world, ChainRun $run): array
    {
        $group = (int) $world->row(
            'SELECT id FROM "group" ORDER BY id LIMIT 1',
        )['id'];
        $so = ['client_id' => $run->clientId(), 'group_id' => $group];
        $inv = [
            'client_id' => $run->clientId(), 'group_id' => $group,
            'so_id' => 0, 'quote_id' => 0, 'status_id' => 1,
            'is_read_only' => 0, 'password' => '', 'url_key' => 'key',
            'date_created' => '2026-12-21', 'date_supplied' => '2026-12-21',
            'date_tax_point' => '2026-12-21', 'stand_in_code' => '',
            'time_created' => '10:00:00', 'discount_amount' => 0,
            'terms' => 'terms', 'note' => '', 'document_description' => '',
            'payment_method' => 0, 'creditinvoice_parent_id' => 0,
            'delivery_id' => 0, 'delivery_location_id' => 0,
            'postal_address_id' => 0, 'contract_id' => 0,
            'client_po_number' => '', 'client_po_person' => '',
        ];
        $recurring = [
            'date_created' => '21-12-2026', 'date_supplied' => '21-12-2026',
            'date_tax_point' => '21-12-2026',
        ] + $inv;
        $user = function () use ($world, $run): User {
            $world->reset();
            return $world->load(User::class, $run->userId());
        };
        $orders = static fn (): SalesOrderService => $world
            ->get(SalesOrderService::class);
        $invoices = fn (): InvService => $this->invService($world);
        $settings = static fn (): SettingRepository => $world
            ->get(SettingRepository::class);
        $groups = static fn (): GroupRepository => $world
            ->get(GroupRepository::class);
        return [
            'saveQuote' => function () use (
                $world,
                $user,
                $settings,
                $groups,
                $run,
                $group,
            ): void {
                $world->get(QuoteService::class)->saveQuote(
                    $user(),
                    new Quote(),
                    [
                        'client_id' => $run->clientId(),
                        'group_id' => $group,
                        'date_created' => '2026-12-21',
                    ],
                    $settings(),
                    $groups(),
                );
            },
            'addSo' => function () use ($orders, $user, $so): void {
                $orders()->addSo(
                    $user(),
                    new SalesOrder(),
                    $so + ['number' => 'SO-ADD'],
                );
            },
            'saveSo' => function () use ($orders, $user, $so): void {
                $orders()->saveSo(
                    new SalesOrder(),
                    $so + [
                        'user_id' => $user()->reqId(),
                        'status_id' => 1,
                        'number' => 'SO-SAVE',
                        'url_key' => 'so-save',
                    ],
                );
            },
            'saveInv' => function () use (
                $invoices,
                $user,
                $settings,
                $groups,
                $inv,
            ): void {
                $invoices()->saveInv(
                    $user(),
                    new Inv(),
                    $inv + ['number' => 'INV-SAVE'],
                    $settings(),
                    $groups(),
                );
            },
            'copyInv' => function () use (
                $invoices,
                $user,
                $settings,
                $inv,
            ): void {
                $invoices()->copyInv(
                    $user(),
                    new Inv(),
                    $inv + ['number' => 'INV-COPY'],
                    $settings(),
                );
            },
            'saveInvFromRecurring' => function () use (
                $invoices,
                $user,
                $settings,
                $recurring,
            ): void {
                $invoices()->saveInvFromRecurring(
                    $user(),
                    new Inv(),
                    $recurring + ['number' => 'INV-RECUR'],
                    $settings(),
                );
            },
        ];
    }

    private function invService(ChainWorld $world): InvService
    {
        $users = TypedMock::of(UserService::class);
        $users->shouldReceive('getUser')->andReturnNull();
        $audit = TypedMock::of(InvAuditLogRepository::class);
        $audit->shouldReceive('save');
        return new InvService(
            $world->get(InvRepository::class),
            TypedMock::of(TranslatorInterface::class),
            $world->get(ClientRepository::class),
            $world->get(GroupRepository::class),
            $world->dbal,
            $users,
            $audit,
            new InvAuditFieldDiffer(),
            $world->get(VatModeGuard::class),
        );
    }

    private function marker(ChainWorld $world): string
    {
        return $world->get(SettingRepository::class)
            ->getSetting(VatModeGuard::CREATED_SETTING);
    }

    /**
     * A database of its own, set up with a client and a group.
     *
     * @return array{ChainWorld, ChainRun}
     */
    private function database(?string $vat): array
    {
        $world = new ChainWorld();
        $run = (new ChainRun(1, $world, $vat))->stageQuote();
        $world->useSetting('date_format', 'd-m-Y');
        return [$world, $run];
    }

    public function everyEntryPointRefusesNonVatOnceAVatDocumentExists(): void
    {
        [$world, $run] = $this->database('1');
        $world->useSetting(VatModeGuard::CREATED_SETTING, '1');
        $world->useSetting(VatModeGuard::VAT_SETTING, '0');

        $outcome = [];
        foreach ($this->entryPoints($world, $run) as $name => $save) {
            try {
                $save();
                $outcome[$name] = 'saved';
            } catch (VatDocumentExistsException $e) {
                $outcome[$name] = $e->getMessage();
            }
        }
        $expected = [];
        foreach (array_keys($outcome) as $name) {
            $expected[$name] = self::KEY;
        }
        Assert::same($expected, $outcome);
    }

    public function everyEntryPointRecordsTheFirstVatDocument(): void
    {
        [$world, $run] = $this->database('1');
        $found = [];
        foreach ($this->entryPoints($world, $run) as $name => $save) {
            $world->useSetting(VatModeGuard::CREATED_SETTING, null);
            if ($this->marker($world) !== '') {
                $found[] = $name . ' started with a marker';
            }
            $save();
            if ($this->marker($world) !== '1') {
                $found[] = $name . ' left no marker';
            }
            // The marker is in the database, not only in memory.
            $world->useSetting(VatModeGuard::VAT_SETTING, '1');
            if ($this->marker($world) !== '1') {
                $found[] = $name . ' marker was not stored';
            }
        }
        Assert::same([], $found);
    }

    public function aNonVatDatabaseTakesDocumentsAndCanMoveToVat(): void
    {
        [$world, $run] = $this->database('0');
        $entries = $this->entryPoints($world, $run);
        $entries['saveQuote']();
        Assert::same('', $this->marker($world));

        $world->execute("UPDATE quote SET number = 'N1' WHERE number = ''");
        $world->useSetting(VatModeGuard::VAT_SETTING, '1');
        $this->entryPoints($world, $run)['addSo']();
        Assert::same('1', $this->marker($world));
    }

    /**
     * Only a new document is checked: one saved before can still be edited
     * once the database refuses non-VAT documents.
     */
    public function anExistingDocumentCanStillBeEdited(): void
    {
        [$world, $run] = $this->database('1');
        $this->entryPoints($world, $run)['saveQuote']();
        $world->execute("UPDATE quote SET number = 'N1' WHERE number = ''");
        $world->useSetting(VatModeGuard::VAT_SETTING, '0');
        Assert::same('1', $this->marker($world));

        $world->reset();
        $before = (int) $world->row('SELECT COUNT(*) AS n FROM quote')['n'];
        $id = (int) $world->row(
            'SELECT id FROM quote ORDER BY id LIMIT 1',
        )['id'];
        $group = (int) $world->row(
            'SELECT id FROM "group" ORDER BY id LIMIT 1',
        )['id'];
        $saved = $world->get(QuoteService::class)->saveQuote(
            $world->load(User::class, $run->userId()),
            $world->load(Quote::class, $id),
            [
                'client_id' => $run->clientId(),
                'group_id' => $group,
                'status_id' => 1,
                'date_created' => '2026-12-22',
            ],
            $world->get(SettingRepository::class),
            $world->get(GroupRepository::class),
        );
        Assert::same($id, $saved->reqId());
        $quotes = (int) $world->row('SELECT COUNT(*) AS n FROM quote')['n'];
        Assert::same($before, $quotes);
        $created = (string) $world->row(
            'SELECT date_created FROM quote WHERE id = ' . $id,
        )['date_created'];
        Assert::true(str_starts_with($created, '2026-12-22'));
    }

    public function aSettingNotSetIsVatRegisteredSoItsDocumentIsMarked(): void
    {
        [$world, $run] = $this->database(null);
        $this->entryPoints($world, $run)['saveQuote']();
        Assert::same('1', $this->marker($world));

        $world->useSetting(VatModeGuard::VAT_SETTING, '0');
        $refused = null;
        try {
            $this->entryPoints($world, $run)['addSo']();
        } catch (VatDocumentExistsException $e) {
            $refused = $e->getMessage();
        }
        Assert::same(self::KEY, $refused);
    }

    public function aSaveThatFailsStillLeavesTheMarker(): void
    {
        [$world, $run] = $this->database('1');
        $this->entryPoints($world, $run)['saveQuote']();
        $world->useSetting(VatModeGuard::CREATED_SETTING, null);
        Assert::same('', $this->marker($world));

        // The same number again breaks the unique key when the quote is
        // saved, which is after the marker: a database can only be
        // over-protected, never left with a VAT document and no marker.
        $failed = false;
        try {
            $this->entryPoints($world, $run)['saveQuote']();
        } catch (\Throwable) {
            $failed = true;
        }
        Assert::true($failed);
        Assert::same('1', $this->marker($world));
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
        Assert::same('', $this->marker($world));
        $refused = null;
        try {
            $this->entryPoints($world, $run)['saveQuote']();
        } catch (VatDocumentExistsException $e) {
            $refused = $e->getMessage();
        }
        Assert::same(self::KEY, $refused);
    }
}
