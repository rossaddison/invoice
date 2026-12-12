<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareInvitation;

use App\Auth\Form\HomeCareSignupForm;
use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\Family\Family;
use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Invoice\Client\ClientDwellingRepository;
use App\Invoice\Client\ClientRepository;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\HomeCareInvitation\ConfirmOutcome;
use App\Invoice\HomeCareInvitation\HomeCareFirstInvoice;
use App\Invoice\HomeCareInvitation\HomeCareInvitationRepository;
use App\Invoice\HomeCareInvitation\HouseState;
use App\Invoice\HomeCareInvitation\HomeCareInvitationService;
use App\Invoice\HomeCareInvitation\InvitationCreated;
use App\Invoice\HomeCareInvitation\InvitationRefusal;
use App\Invoice\HomeCareInvitation\InvitationRequest;
use Mockery as m;
use Psr\Log\LoggerInterface;
use Testo\Assert;
use Testo\Test;

/**
 * An invitation is for an existing house only, makes nothing for the customer until they confirm, and its link token is
 * stored only as a hash.
 */
#[Test]
final class HomeCareInvitationServiceTest
{
    private const int DWELLING_ID = 3;

    private \DateTimeImmutable $now;

    /** @var HomeCareInvitationRepository&m\MockInterface */
    private HomeCareInvitationRepository $invitations;

    /** @var DwellingRepository&m\MockInterface */
    private DwellingRepository $dwellings;

    /** @var ClientDwellingRepository&m\MockInterface */
    private ClientDwellingRepository $clientsByDwelling;

    /** @var ClientRepository&m\MockInterface */
    private ClientRepository $clients;

    private m\MockInterface $firstInvoice;

    private HomeCareInvitationService $service;

    public function __construct()
    {
        $this->fresh();
    }

    /** The test class is built once, so each test starts from fresh mocks rather than a predecessor's expectations. */
    private function fresh(): void
    {
        $this->now = new \DateTimeImmutable('2026-12-11 12:00:00');
        /** @var HomeCareInvitationRepository&m\MockInterface $invitations */
        $invitations = m::mock(HomeCareInvitationRepository::class);
        /** @var DwellingRepository&m\MockInterface $dwellings */
        $dwellings = m::mock(DwellingRepository::class);
        /** @var ClientDwellingRepository&m\MockInterface $clientsByDwelling */
        $clientsByDwelling = m::mock(ClientDwellingRepository::class);
        /** @var ClientRepository&m\MockInterface $clients */
        $clients = m::mock(ClientRepository::class);
        /** @var FamilyRepository&m\MockInterface $families */
        $families = m::mock(FamilyRepository::class);
        $this->invitations = $invitations;
        $this->dwellings = $dwellings;
        $this->clientsByDwelling = $clientsByDwelling;
        $this->clients = $clients;
        $street = new Family();
        $street->setFamilyName('Virtual Road');
        $families->shouldReceive('repoFamilyquery')->andReturn($street);
        /** @var HomeCareFirstInvoice&m\MockInterface $firstInvoice */
        $firstInvoice = m::mock(HomeCareFirstInvoice::class);
        $firstInvoice->shouldReceive('raise')->andReturn(77)->byDefault();
        $this->firstInvoice = $firstInvoice;
        $this->service = new HomeCareInvitationService(
            $invitations,
            $dwellings,
            $clientsByDwelling,
            $clients,
            $families,
            $firstInvoice,
            m::spy(LoggerInterface::class),
        );
    }

    private function dwelling(bool $active = true): Dwelling
    {
        $dwelling = new Dwelling(family_id: 5, house_number_numeric: 12);
        $dwelling->setId(self::DWELLING_ID);
        if (!$active) {
            $dwelling->setActive(false);
        }
        return $dwelling;
    }

    private function request(
        string $name = 'Virtual',
        string $surname = 'Testerson',
        string $mobile = '01632 960123',
        string $relativeMobile = '',
        int $price = 20,
        string $payment = HomeCareSignupForm::PAYMENT_WILL_PAY_TODAY,
    ): InvitationRequest {
        return new InvitationRequest(self::DWELLING_ID, $name, $surname, $mobile, 'Test Relative', $relativeMobile, $price, $payment, '');
    }

    private function houseIsFree(?Dwelling $dwelling = null): void
    {
        $this->dwellings->shouldReceive('repoDwellingQuery')->with(self::DWELLING_ID)->andReturn($dwelling ?? $this->dwelling());
        $this->invitations->shouldReceive('repoByDwellingquery')->with(self::DWELLING_ID)->andReturn([]);
        $this->clientsByDwelling->shouldReceive('repoClientsByDwelling')->with(self::DWELLING_ID)->andReturn([]);
    }

    private function invitation(?string $confirmedBy = null, bool $cancelled = false, string $expires = '+14 days'): HomeCareInvitation
    {
        $invitation = new HomeCareInvitation(
            dwelling_id: self::DWELLING_ID,
            token_hash: hash('sha256', 'raw-token'),
            client_name: 'Virtual',
            client_surname: 'Testerson',
            mobile: '+441632960123',
            date_expires: $this->now->modify($expires),
        );
        if (null !== $confirmedBy) {
            $invitation->confirm($confirmedBy, $this->now, 9);
        }
        if ($cancelled) {
            $invitation->cancel($this->now);
        }
        return $invitation;
    }

    // ── making an invitation ───────────────────────────────────────────────

    public function aValidInvitationIsSavedWithTheTokenHashedAndTheMobileInternational(): void
    {
        $this->fresh();
        $this->houseIsFree();
        $saved = null;
        $this->invitations->shouldReceive('save')->once()->andReturnUsing(static function (HomeCareInvitation $i) use (&$saved): void {
            $saved = $i;
        });

        $result = $this->service->create($this->request(relativeMobile: '01632 960456'), 7, $this->now);

        Assert::true($result instanceof InvitationCreated);
        Assert::same($saved, $result->invitation);
        Assert::same($result->invitation->getMobile(), '+441632960123');
        Assert::same($result->invitation->getRelativeMobile(), '+441632960456');
        Assert::same($result->invitation->getCreatedByUserId(), 7);
        Assert::same($result->invitation->getTokenHash(), hash('sha256', $result->token));
        Assert::false($result->token === $result->invitation->getTokenHash());
        Assert::same(strlen($result->token), 48);
        Assert::same($result->invitation->getDateExpires()->format('Y-m-d'), '2026-12-25');
    }

    public function anInvitationWithoutANameIsRefused(): void
    {
        $this->fresh();
        Assert::same($this->service->create($this->request(name: ' '), 7, $this->now), InvitationRefusal::NameMissing);
        Assert::same($this->service->create($this->request(surname: ''), 7, $this->now), InvitationRefusal::NameMissing);
    }

    public function aMobileThatIsNotANumberIsRefused(): void
    {
        $this->fresh();
        Assert::same($this->service->create($this->request(mobile: 'call me'), 7, $this->now), InvitationRefusal::MobileInvalid);
    }

    public function aRelativeMobileThatIsNotANumberIsRefused(): void
    {
        $this->fresh();
        $result = $this->service->create($this->request(relativeMobile: '12'), 7, $this->now);

        Assert::same($result, InvitationRefusal::RelativeMobileInvalid);
    }

    public function aPriceOrPaymentOptionOutsideTheSignupListsIsRefused(): void
    {
        $this->fresh();
        Assert::same($this->service->create($this->request(price: 3), 7, $this->now), InvitationRefusal::PriceNotAllowed);
        Assert::same($this->service->create($this->request(payment: 'later'), 7, $this->now), InvitationRefusal::PaymentOptionNotAllowed);
    }

    public function aHouseThatDoesNotExistOrIsInactiveIsRefused(): void
    {
        $this->fresh();
        $this->dwellings->shouldReceive('repoDwellingQuery')->with(self::DWELLING_ID)->andReturn(null, $this->dwelling(false));

        Assert::same($this->service->create($this->request(), 7, $this->now), InvitationRefusal::DwellingNotFound);
        Assert::same($this->service->create($this->request(), 7, $this->now), InvitationRefusal::DwellingNotFound);
    }

    public function aHouseWithAnOpenInvitationIsRefused(): void
    {
        $this->fresh();
        $this->dwellings->shouldReceive('repoDwellingQuery')->andReturn($this->dwelling());
        $this->invitations->shouldReceive('repoByDwellingquery')->andReturn([$this->invitation()]);

        Assert::same($this->service->create($this->request(), 7, $this->now), InvitationRefusal::AlreadyInvited);
    }

    public function aHouseWhoseInvitationWasConfirmedIsRefused(): void
    {
        $this->fresh();
        $this->dwellings->shouldReceive('repoDwellingQuery')->andReturn($this->dwelling());
        $this->invitations->shouldReceive('repoByDwellingquery')->andReturn([$this->invitation(HomeCareInvitation::CONFIRMED_BY_SELF)]);

        Assert::same($this->service->create($this->request(), 7, $this->now), InvitationRefusal::AlreadyConfirmed);
    }

    public function anExpiredOrCancelledInvitationDoesNotBlockANewOne(): void
    {
        $this->fresh();
        $this->dwellings->shouldReceive('repoDwellingQuery')->andReturn($this->dwelling());
        $this->invitations->shouldReceive('repoByDwellingquery')->andReturn([
            $this->invitation(expires: '-1 day'),
            $this->invitation(cancelled: true),
        ]);
        $this->clientsByDwelling->shouldReceive('repoClientsByDwelling')->andReturn([]);
        $this->invitations->shouldReceive('save')->once();

        Assert::true($this->service->create($this->request(), 7, $this->now) instanceof InvitationCreated);
    }

    public function aHouseWithSeveralClientsIsLeftForStaff(): void
    {
        $this->fresh();
        $this->dwellings->shouldReceive('repoDwellingQuery')->andReturn($this->dwelling());
        $this->invitations->shouldReceive('repoByDwellingquery')->andReturn([]);
        $this->clientsByDwelling->shouldReceive('repoClientsByDwelling')->andReturn([new Client(), new Client()]);

        Assert::same($this->service->create($this->request(), 7, $this->now), InvitationRefusal::HouseHasSeveralClients);
    }

    // ── confirming ───────────────────────────────────────────────────────────

    public function anUnknownTokenIsNotFound(): void
    {
        $this->fresh();
        $this->invitations->shouldReceive('repoByTokenHashquery')->with(hash('sha256', 'nope'))->andReturn(null);

        Assert::same($this->service->confirm('nope', HomeCareInvitation::CONFIRMED_BY_SELF, $this->now), ConfirmOutcome::NotFound);
        Assert::same($this->service->confirm('', HomeCareInvitation::CONFIRMED_BY_SELF, $this->now), ConfirmOutcome::NotFound);
    }

    public function aConfirmedCancelledOrExpiredInvitationCannotBeConfirmed(): void
    {
        $this->fresh();
        $by = HomeCareInvitation::CONFIRMED_BY_SELF;
        $this->clients->shouldNotReceive('save');

        Assert::same($this->service->confirmInvitation($this->invitation($by), $by, $this->now), ConfirmOutcome::AlreadyConfirmed);
        Assert::same($this->service->confirmInvitation($this->invitation(cancelled: true), $by, $this->now), ConfirmOutcome::Cancelled);
        Assert::same($this->service->confirmInvitation($this->invitation(expires: '-1 minute'), $by, $this->now), ConfirmOutcome::Expired);
    }

    public function confirmingAHouseWithoutAClientMakesTheClientOnTheDwelling(): void
    {
        $this->fresh();
        $this->dwellings->shouldReceive('repoDwellingQuery')->andReturn($this->dwelling());
        $this->clientsByDwelling->shouldReceive('repoClientsByDwelling')->andReturn([]);
        $saved = null;
        $this->clients->shouldReceive('save')->once()->andReturnUsing(static function (Client $c) use (&$saved): void {
            $c->setId(41);
            $saved = $c;
        });
        $this->invitations->shouldReceive('save')->twice();
        $invitation = $this->invitation();

        $outcome = $this->service->confirmInvitation($invitation, HomeCareInvitation::CONFIRMED_BY_SELF, $this->now);

        Assert::same($outcome, ConfirmOutcome::Confirmed);
        Assert::same($saved?->getDwellingId(), self::DWELLING_ID);
        Assert::same($saved?->getClientMobile(), '+441632960123');
        Assert::same($saved?->getClientName(), 'Virtual');
        Assert::same($saved?->getClientAddress1(), 'Virtual Road');
        Assert::same($saved?->getClientBuildingNumber(), '12');
        Assert::true($invitation->isConfirmed());
        Assert::same($invitation->getClientId(), 41);
        Assert::same($invitation->getConfirmedBy(), HomeCareInvitation::CONFIRMED_BY_SELF);
        Assert::null($invitation->getConfirmedInPersonUserId());
    }

    public function anInPersonConfirmationRecordsTheWorkerWhosePhoneItWasOn(): void
    {
        $this->fresh();
        $this->dwellings->shouldReceive('repoDwellingQuery')->andReturn($this->dwelling());
        $this->clientsByDwelling->shouldReceive('repoClientsByDwelling')->andReturn([]);
        $this->clients->shouldReceive('save')->once()->andReturnUsing(static function (Client $c): void {
            $c->setId(41);
        });
        $this->invitations->shouldReceive('save')->twice();
        $invitation = $this->invitation();

        $this->service->confirmInvitation($invitation, HomeCareInvitation::CONFIRMED_IN_PERSON, $this->now, 7);

        Assert::same($invitation->getConfirmedBy(), HomeCareInvitation::CONFIRMED_IN_PERSON);
        Assert::same($invitation->getConfirmedInPersonUserId(), 7);
    }

    public function confirmingAHouseThatAlreadyHasOneClientJoinsItAndKeepsWhatStaffEntered(): void
    {
        $this->fresh();
        $existing = new Client();
        $existing->setId(30);
        $existing->setClientName('Staff Entered');
        $this->dwellings->shouldReceive('repoDwellingQuery')->andReturn($this->dwelling());
        $this->clientsByDwelling->shouldReceive('repoClientsByDwelling')->andReturn([$existing]);
        $this->clients->shouldReceive('save')->once()->with($existing);
        $this->invitations->shouldReceive('save')->twice();
        $invitation = $this->invitation();

        $outcome = $this->service->confirmInvitation($invitation, HomeCareInvitation::CONFIRMED_BY_SELF, $this->now);

        Assert::same($outcome, ConfirmOutcome::Confirmed);
        Assert::same($existing->getClientName(), 'Staff Entered');
        Assert::same($existing->getClientSurname(), 'Testerson');
        Assert::same($existing->getClientMobile(), '+441632960123');
        Assert::same($invitation->getClientId(), 30);
    }

    public function confirmingAHouseThatNowHasSeveralClientsOrIsGoneLeavesItForStaff(): void
    {
        $this->fresh();
        $this->clients->shouldNotReceive('save');
        $this->dwellings->shouldReceive('repoDwellingQuery')->andReturn($this->dwelling(), null);
        $this->clientsByDwelling->shouldReceive('repoClientsByDwelling')->andReturn([new Client(), new Client()], []);
        $by = HomeCareInvitation::CONFIRMED_BY_SELF;

        Assert::same($this->service->confirmInvitation($this->invitation(), $by, $this->now), ConfirmOutcome::HouseTaken);
        Assert::same($this->service->confirmInvitation($this->invitation(), $by, $this->now), ConfirmOutcome::HouseTaken);
    }

    // ── cancelling and renewing ──────────────────────────────────────────

    public function cancellingAnOpenInvitationSavesIt(): void
    {
        $this->fresh();
        $this->invitations->shouldReceive('save')->once();
        $invitation = $this->invitation();

        $this->service->cancel($invitation, $this->now);

        Assert::true($invitation->isCancelled());
    }

    public function aConfirmedInvitationCannotBeCancelledOrRenewed(): void
    {
        $this->fresh();
        $this->invitations->shouldNotReceive('save');
        $invitation = $this->invitation(HomeCareInvitation::CONFIRMED_BY_SELF);

        $this->service->cancel($invitation, $this->now);

        Assert::false($invitation->isCancelled());
        Assert::null($this->service->renew($invitation, $this->now));
    }

    public function renewingGivesANewLinkAndTheOldOneStopsWorking(): void
    {
        $this->fresh();
        $this->invitations->shouldReceive('save')->once();
        $invitation = $this->invitation(expires: '-3 days');
        $oldHash = $invitation->getTokenHash();

        $result = $this->service->renew($invitation, $this->now);

        Assert::true($result instanceof InvitationCreated);
        Assert::false($oldHash === $invitation->getTokenHash());
        Assert::same($invitation->getTokenHash(), hash('sha256', $result->token));
        Assert::true($invitation->isOpen($this->now));
    }

    public function theAddressIsTheHouseNumberAndTheStreet(): void
    {
        $this->fresh();
        $this->houseIsFree();
        Assert::same($this->service->addressLabel(self::DWELLING_ID), "12 Virtual Road");
    }

    public function aMissingHouseHasNoAddress(): void
    {
        $this->fresh();
        $this->dwellings->shouldReceive("repoDwellingQuery")->with(99)->andReturn(null);
        Assert::same($this->service->addressLabel(99), "");
    }

    public function aHouseIsFreeKnownOrSeveralByItsClients(): void
    {
        $this->fresh();
        $this->invitations->shouldReceive("repoByDwellingquery")->with(self::DWELLING_ID)->andReturn([]);
        $this->clientsByDwelling->shouldReceive("repoClientsByDwelling")->with(self::DWELLING_ID)->andReturn([], [new Client()], [new Client(), new Client()]);
        Assert::same($this->service->houseState(self::DWELLING_ID, $this->now), HouseState::Free);
        Assert::same($this->service->houseState(self::DWELLING_ID, $this->now), HouseState::Known);
        Assert::same($this->service->houseState(self::DWELLING_ID, $this->now), HouseState::Several);
    }

    public function anOpenInvitationOrAConfirmedOneDecidesTheHouseState(): void
    {
        $this->fresh();
        $this->invitations->shouldReceive("repoByDwellingquery")->with(self::DWELLING_ID)->andReturn(
            [$this->invitation()],
            [$this->invitation(HomeCareInvitation::CONFIRMED_BY_SELF)],
            [$this->invitation(expires: "-1 day")],
        );
        $this->clientsByDwelling->shouldReceive("repoClientsByDwelling")->with(self::DWELLING_ID)->andReturn([]);
        Assert::same($this->service->houseState(self::DWELLING_ID, $this->now), HouseState::Invited);
        Assert::same($this->service->houseState(self::DWELLING_ID, $this->now), HouseState::Customer);
        Assert::same($this->service->houseState(self::DWELLING_ID, $this->now), HouseState::Free);
    }

    public function aRelativeIsSharedWithOnlyWhenTheCustomerSaidYesAndThereIsOne(): void
    {
        $this->fresh();
        $this->houseIsFree();
        $this->clients->shouldReceive('save')->andReturnUsing(static function (Client $c): void {
            $c->setId(21);
        });
        $this->invitations->shouldReceive('save');
        $withRelative = new HomeCareInvitation(
            dwelling_id: self::DWELLING_ID,
            token_hash: 'h',
            client_name: 'Virtual',
            client_surname: 'Testerson',
            mobile: '+441632960123',
            relative_name: 'Test Relative',
            relative_mobile: '+441632960456',
            date_expires: $this->now->modify('+14 days'),
        );
        Assert::false($withRelative->sharesWithRelative());
        $this->service->confirmInvitation($withRelative, HomeCareInvitation::CONFIRMED_BY_SELF, $this->now, null, true);
        Assert::true($withRelative->sharesWithRelative());
    }

    public function sayingNoOrHavingNoRelativeSharesNothing(): void
    {
        $this->fresh();
        $this->houseIsFree();
        $this->clients->shouldReceive('save')->andReturnUsing(static function (Client $c): void {
            $c->setId(21);
        });
        $this->invitations->shouldReceive('save');
        $withRelative = new HomeCareInvitation(
            dwelling_id: self::DWELLING_ID,
            token_hash: 'h',
            client_name: 'Virtual',
            client_surname: 'Testerson',
            mobile: '+441632960123',
            relative_name: 'Test Relative',
            relative_mobile: '+441632960456',
            date_expires: $this->now->modify('+14 days'),
        );
        $this->service->confirmInvitation($withRelative, HomeCareInvitation::CONFIRMED_BY_SELF, $this->now, null, false);
        Assert::false($withRelative->sharesWithRelative());

        $alone = $this->invitation();
        $this->service->confirmInvitation($alone, HomeCareInvitation::CONFIRMED_BY_SELF, $this->now, null, true);
        Assert::false($alone->sharesWithRelative());
        Assert::false($alone->hasRelative());
    }

    public function confirmingRaisesTheFirstInvoiceAndRemembersIt(): void
    {
        $this->fresh();
        $this->houseIsFree();
        $this->clients->shouldReceive('save')->andReturnUsing(static function (Client $c): void {
            $c->setId(21);
        });
        $this->invitations->shouldReceive('save');
        $invitation = $this->invitation();

        $outcome = $this->service->confirmInvitation($invitation, HomeCareInvitation::CONFIRMED_BY_SELF, $this->now);

        Assert::same($outcome, ConfirmOutcome::Confirmed);
        Assert::same($invitation->getInvId(), 77);
    }

    public function anInvoiceThatCannotBeMadeLeavesTheConfirmationStandingAndCanBeRetried(): void
    {
        $this->fresh();
        $this->houseIsFree();
        $this->clients->shouldReceive('save')->andReturnUsing(static function (Client $c): void {
            $c->setId(21);
        });
        $this->invitations->shouldReceive('save');
        $this->firstInvoice->shouldReceive('raise')->andReturn(null, 78);
        $invitation = $this->invitation();

        $outcome = $this->service->confirmInvitation($invitation, HomeCareInvitation::CONFIRMED_BY_SELF, $this->now);
        Assert::same($outcome, ConfirmOutcome::Confirmed);
        Assert::null($invitation->getInvId());

        $client = new Client();
        $client->setId(21);
        $this->clients->shouldReceive('repoClientqueryOrig')->with(21)->andReturn($client);
        Assert::true($this->service->retryInvoice($invitation, $this->now));
        Assert::same($invitation->getInvId(), 78);
        // nothing left to raise
        Assert::false($this->service->retryInvoice($invitation, $this->now));
    }

    public function anInvoiceThatThrowsIsLoggedAndTheConfirmationStands(): void
    {
        $this->fresh();
        $this->houseIsFree();
        $this->clients->shouldReceive('save')->andReturnUsing(static function (Client $c): void {
            $c->setId(21);
        });
        $this->invitations->shouldReceive('save');
        $this->firstInvoice->shouldReceive('raise')->andThrow(new \RuntimeException('no group'));
        $invitation = $this->invitation();

        Assert::same($this->service->confirmInvitation($invitation, HomeCareInvitation::CONFIRMED_BY_SELF, $this->now), ConfirmOutcome::Confirmed);
        Assert::true($invitation->isConfirmed());
        Assert::null($invitation->getInvId());
    }

    public function anUnconfirmedInvitationHasNoInvoiceToRetry(): void
    {
        $this->fresh();
        Assert::false($this->service->retryInvoice($this->invitation(), $this->now));
    }

    public function joiningAClientWithNoNameGivesItTheNameFromTheInvitation(): void
    {
        $this->fresh();
        $existing = new Client();
        $existing->setId(30);
        $existing->setClientName('');
        $this->dwellings->shouldReceive('repoDwellingQuery')->andReturn($this->dwelling());
        $this->clientsByDwelling->shouldReceive('repoClientsByDwelling')->andReturn([$existing]);
        $this->clients->shouldReceive('save')->once();
        $this->invitations->shouldReceive('save')->twice();

        $this->service->confirmInvitation($this->invitation(), HomeCareInvitation::CONFIRMED_BY_SELF, $this->now);

        Assert::same($existing->getClientName(), 'Virtual');
        Assert::same($existing->getClientSurname(), 'Testerson');
    }

    public function anInvoiceCannotBeRetriedWhenTheClientOrTheHouseIsGone(): void
    {
        $this->fresh();
        $invitation = $this->invitation(HomeCareInvitation::CONFIRMED_BY_SELF);
        $this->clients->shouldReceive('repoClientqueryOrig')->andReturn(null);
        $this->dwellings->shouldReceive('repoDwellingQuery')->andReturn($this->dwelling());

        Assert::false($this->service->retryInvoice($invitation, $this->now));
    }

    public function confirmingWithAnUnknownTokenFindsNothingToConfirm(): void
    {
        $this->fresh();
        $this->invitations->shouldReceive('repoByTokenHashquery')->with(hash('sha256', 'unknown-token'))->andReturn(null);

        Assert::same($this->service->confirm('unknown-token', HomeCareInvitation::CONFIRMED_BY_SELF, $this->now), ConfirmOutcome::NotFound);
    }
}
