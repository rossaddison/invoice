<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

use App\Auth\Form\HomeCareSignupForm;
use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Invoice\Client\ClientDwellingRepository;
use App\Invoice\Client\ClientRepository;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Family\FamilyRepository;
use Psr\Log\LoggerInterface;

/**
 * Makes, renews, cancels and confirms HomeCare invitations. An invitation is for an existing Dwelling only, so a made-up
 * address can never get this far, and it makes nothing for the customer until they confirm: no client, no invoice, no account. Confirming makes the client and
 * raises the first invoice; if that invoice cannot be made the confirmation stands and staff can raise it again.
 *
 * @api
 */
final class HomeCareInvitationService
{
    public function __construct(
        private readonly HomeCareInvitationRepository $invitations,
        private readonly DwellingRepository $dwellings,
        private readonly ClientDwellingRepository $clientsByDwelling,
        private readonly ClientRepository $clients,
        private readonly FamilyRepository $families,
        private readonly HomeCareFirstInvoice $firstInvoice,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function create(InvitationRequest $request, int $userId, \DateTimeImmutable $now): InvitationCreated|InvitationRefusal
    {
        $refusal = $this->refusal($request, $now);
        if (null !== $refusal) {
            return $refusal;
        }
        $mobile = MobileNumber::toInternational($request->mobile);
        // refusal() has checked both numbers; the null cannot happen here
        $relativeMobile = '' === trim($request->relativeMobile) ? '' : (MobileNumber::toInternational($request->relativeMobile) ?? '');
        $token = self::newToken();
        $invitation = new HomeCareInvitation(
            dwelling_id: $request->dwellingId,
            token_hash: self::hash($token),
            client_name: trim($request->clientName),
            client_surname: trim($request->clientSurname),
            mobile: (string) $mobile,
            relative_name: trim($request->relativeName),
            relative_mobile: $relativeMobile,
            price: (float) $request->price,
            payment_option: $request->paymentOption,
            service: $request->service,
            created_by_user_id: $userId,
            date_expires: $now->modify('+14 days'),
        );
        $this->invitations->save($invitation);
        return new InvitationCreated($invitation, $token);
    }

    /** "12 Virtual Road": the house for a list or a confirmation screen, or '' when the dwelling is gone. */
    public function addressLabel(int $dwellingId): string
    {
        $dwelling = $this->dwellings->repoDwellingQuery($dwellingId);
        if (null === $dwelling) {
            return '';
        }
        $familyId = $dwelling->getFamilyId();
        $street = null === $familyId ? null : $this->families->repoFamilyquery($familyId);
        return trim($dwelling->getHouseNumberDisplay() . ' ' . (string) $street?->getFamilyName());
    }

    public function houseState(int $dwellingId, \DateTimeImmutable $now): HouseState
    {
        foreach ($this->invitations->repoByDwellingquery($dwellingId) as $invitation) {
            if ($invitation->isConfirmed()) {
                return HouseState::Customer;
            }
            if ($invitation->isOpen($now)) {
                return HouseState::Invited;
            }
        }
        $held = count($this->clientsByDwelling->repoClientsByDwelling($dwellingId));
        return match (true) {
            $held > 1 => HouseState::Several,
            1 === $held => HouseState::Known,
            default => HouseState::Free,
        };
    }

    public function find(string $token): ?HomeCareInvitation
    {
        return '' === $token ? null : $this->invitations->repoByTokenHashquery(self::hash($token));
    }

    /**
     * @param string $by HomeCareInvitation::CONFIRMED_BY_SELF or HomeCareInvitation::CONFIRMED_IN_PERSON
     * @param int|null $workerUserId the signed-in worker whose phone the customer tapped, for an in-person confirmation
     * @param bool $shareWithRelative the customer's yes to copies going to the relative; ignored without a relative
     */
    public function confirm(
        string $token,
        string $by,
        \DateTimeImmutable $now,
        ?int $workerUserId = null,
        bool $shareWithRelative = false,
    ): ConfirmOutcome
    {
        $invitation = $this->find($token);
        if (null === $invitation) {
            return ConfirmOutcome::NotFound;
        }
        return $this->confirmInvitation($invitation, $by, $now, $workerUserId, $shareWithRelative);
    }

    /**
     * The same as confirm() for a worker who has the invitation open on their phone rather than its link.
     */
    public function confirmInvitation(
        HomeCareInvitation $invitation,
        string $by,
        \DateTimeImmutable $now,
        ?int $workerUserId = null,
        bool $shareWithRelative = false,
    ): ConfirmOutcome {
        $blocked = $this->confirmBlocked($invitation, $now);
        if (null !== $blocked) {
            return $blocked;
        }
        $dwelling = $this->dwellings->repoDwellingQuery($invitation->getDwellingId());
        $clients = $this->clientsByDwelling->repoClientsByDwelling($invitation->getDwellingId());
        if (null === $dwelling || !$dwelling->isActive() || count($clients) > 1) {
            return ConfirmOutcome::HouseTaken;
        }
        $client = [] === $clients ? $this->newClient($invitation, $dwelling) : $this->adopt($clients[0], $invitation);
        $this->clients->save($client);
        $invitation->confirm($by, $now, $client->reqId(), $workerUserId, $shareWithRelative);
        $this->invitations->save($invitation);
        $this->raiseInvoice($invitation, $client, $dwelling, $now);
        return ConfirmOutcome::Confirmed;
    }

    private function confirmBlocked(HomeCareInvitation $invitation, \DateTimeImmutable $now): ?ConfirmOutcome
    {
        return match (true) {
            $invitation->isConfirmed() => ConfirmOutcome::AlreadyConfirmed,
            $invitation->isCancelled() => ConfirmOutcome::Cancelled,
            $invitation->isExpired($now) => ConfirmOutcome::Expired,
            default => null,
        };
    }

    /**
     * Raises the first invoice of a confirmed invitation that has none, for staff to retry after a setup problem.
     * Returns false when there is nothing to raise or it still cannot be made.
     */
    public function retryInvoice(HomeCareInvitation $invitation, \DateTimeImmutable $now): bool
    {
        $client = $this->clientAwaitingInvoice($invitation);
        $dwelling = null === $client ? null : $this->dwellings->repoDwellingQuery($invitation->getDwellingId());
        return null !== $client && null !== $dwelling && $this->raiseInvoice($invitation, $client, $dwelling, $now);
    }

    /** The client of a confirmed invitation that has no invoice yet; null when there is nothing to raise. */
    private function clientAwaitingInvoice(HomeCareInvitation $invitation): ?Client
    {
        $clientId = $invitation->getClientId();
        if (!$invitation->isConfirmed() || null !== $invitation->getInvId() || null === $clientId) {
            return null;
        }
        return $this->clients->repoClientqueryOrig($clientId);
    }

    private function raiseInvoice(HomeCareInvitation $invitation, Client $client, Dwelling $dwelling, \DateTimeImmutable $now): bool
    {
        try {
            $invId = $this->firstInvoice->raise($invitation, $client, $dwelling, $now);
        } catch (\Throwable $e) {
            $this->logger->error('HomeCare invitation: the first invoice could not be raised.', ['exception' => $e]);
            return false;
        }
        if (null === $invId) {
            return false;
        }
        $invitation->markInvoiceRaised($invId);
        $this->invitations->save($invitation);
        return true;
    }

    public function cancel(HomeCareInvitation $invitation, \DateTimeImmutable $now): void
    {
        if ($invitation->isConfirmed() || $invitation->isCancelled()) {
            return;
        }
        $invitation->cancel($now);
        $this->invitations->save($invitation);
    }

    /**
     * A new link for an invitation still waiting, for when the customer lost the message or it ran out. The old link stops working.
     */
    public function renew(HomeCareInvitation $invitation, \DateTimeImmutable $now): ?InvitationCreated
    {
        if ($invitation->isConfirmed()) {
            return null;
        }
        $token = self::newToken();
        $invitation->renew(self::hash($token), $now);
        $this->invitations->save($invitation);
        return new InvitationCreated($invitation, $token);
    }

    private function refusal(InvitationRequest $request, \DateTimeImmutable $now): ?InvitationRefusal
    {
        return match (true) {
            '' === trim($request->clientName) || '' === trim($request->clientSurname) => InvitationRefusal::NameMissing,
            null === MobileNumber::toInternational($request->mobile) => InvitationRefusal::MobileInvalid,
            '' !== trim($request->relativeMobile) && null === MobileNumber::toInternational($request->relativeMobile)
                => InvitationRefusal::RelativeMobileInvalid,
            !in_array($request->price, HomeCareSignupForm::ALLOWED_PRICES, true) => InvitationRefusal::PriceNotAllowed,
            !in_array($request->paymentOption, [HomeCareSignupForm::PAYMENT_WILL_PAY_TODAY, HomeCareSignupForm::PAYMENT_HAVE_PAID_CASH], true)
                => InvitationRefusal::PaymentOptionNotAllowed,
            default => $this->houseRefusal($request->dwellingId, $now),
        };
    }

    private function houseRefusal(int $dwellingId, \DateTimeImmutable $now): ?InvitationRefusal
    {
        $dwelling = $this->dwellings->repoDwellingQuery($dwellingId);
        if (null === $dwelling || !$dwelling->isActive()) {
            return InvitationRefusal::DwellingNotFound;
        }
        $earlierRefusal = $this->earlierInvitationRefusal($dwellingId, $now);
        if (null !== $earlierRefusal) {
            return $earlierRefusal;
        }
        // one client on the house is joined when it is confirmed; more than one is for staff to sort out
        return count($this->clientsByDwelling->repoClientsByDwelling($dwellingId)) > 1
            ? InvitationRefusal::HouseHasSeveralClients
            : null;
    }

    private function earlierInvitationRefusal(int $dwellingId, \DateTimeImmutable $now): ?InvitationRefusal
    {
        foreach ($this->invitations->repoByDwellingquery($dwellingId) as $earlier) {
            if ($earlier->isConfirmed()) {
                return InvitationRefusal::AlreadyConfirmed;
            }
            if ($earlier->isOpen($now)) {
                return InvitationRefusal::AlreadyInvited;
            }
        }
        return null;
    }

    private function newClient(HomeCareInvitation $invitation, Dwelling $dwelling): Client
    {
        $client = new Client();
        $client->setClientActive(true);
        $client->setClientName($invitation->getClientName());
        $client->setClientSurname($invitation->getClientSurname());
        $client->setClientMobile($invitation->getMobile());
        $familyId = $dwelling->getFamilyId();
        $street = null === $familyId ? null : $this->families->repoFamilyquery($familyId);
        // the address text stays on the client as a snapshot for PDF and UBL bill-to, as the signup does
        $client->setClientAddress1((string) $street?->getFamilyName());
        $client->setClientBuildingNumber($dwelling->getHouseNumberDisplay());
        $client->setDwellingId($dwelling->reqId());
        return $client;
    }

    /**
     * The house already has a client (the run import makes one for each house): fill in only what is missing, never replace
     * what staff entered.
     */
    private function adopt(Client $client, HomeCareInvitation $invitation): Client
    {
        $client->setClientActive(true);
        if ('' === trim((string) $client->getClientMobile())) {
            $client->setClientMobile($invitation->getMobile());
        }
        if ('' === trim($client->getClientName())) {
            $client->setClientName($invitation->getClientName());
        }
        if ('' === trim((string) $client->getClientSurname())) {
            $client->setClientSurname($invitation->getClientSurname());
        }
        return $client;
    }

    private static function newToken(): string
    {
        return bin2hex(random_bytes(24));
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
