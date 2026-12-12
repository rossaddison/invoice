<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareInvitation;

use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use Testo\Assert;
use Testo\Test;

/** What an invitation remembers, and the states it moves through: open, confirmed, cancelled, expired, renewed. */
#[Test]
final class HomeCareInvitationEntityTest
{
    private \DateTimeImmutable $at;

    public function __construct()
    {
        $this->at = new \DateTimeImmutable('2026-12-11 12:00:00');
    }

    private function now(): \DateTimeImmutable
    {
        return $this->at;
    }

    private function invitation(string $relativeMobile = ''): HomeCareInvitation
    {
        return new HomeCareInvitation(
            dwelling_id: 3,
            token_hash: 'hash-1',
            client_name: 'Virtual',
            client_surname: 'Testerson',
            mobile: '+441632960123',
            relative_name: '' === $relativeMobile ? '' : 'Test Relative',
            relative_mobile: $relativeMobile,
            price: 20.0,
            payment_option: 'will_pay_today',
            service: 'window_cleaning',
            created_by_user_id: 7,
            date_expires: $this->now()->modify('+14 days'),
        );
    }

    public function itRemembersWhatItWasMadeWith(): void
    {
        $invitation = $this->invitation('+441632960456');

        Assert::same($invitation->getDwellingId(), 3);
        Assert::same($invitation->getTokenHash(), 'hash-1');
        Assert::same($invitation->getClientName(), 'Virtual');
        Assert::same($invitation->getClientSurname(), 'Testerson');
        Assert::same($invitation->getMobile(), '+441632960123');
        Assert::same($invitation->getRelativeName(), 'Test Relative');
        Assert::same($invitation->getRelativeMobile(), '+441632960456');
        Assert::same($invitation->getPrice(), 20.0);
        Assert::same($invitation->getPaymentOption(), 'will_pay_today');
        Assert::same($invitation->getService(), 'window_cleaning');
        Assert::same($invitation->getCreatedByUserId(), 7);
        Assert::true($invitation->hasRelative());
    }

    public function withoutADateItExpiresInFourteenDays(): void
    {
        $invitation = new HomeCareInvitation(dwelling_id: 3);

        $days = $invitation->getDateCreated()->diff($invitation->getDateExpires())->days;

        Assert::same($days, 14);
    }

    public function itHasNoIdUntilItIsSaved(): void
    {
        $invitation = $this->invitation();

        Assert::false($invitation->hasIdentity());
        $caught = false;
        try {
            $invitation->reqId();
        } catch (\LogicException) {
            $caught = true;
        }
        Assert::true($caught);

        $invitation->setId(9);
        Assert::true($invitation->hasIdentity());
        Assert::same($invitation->reqId(), 9);
    }

    public function anInvitationIsOpenUntilItIsConfirmedCancelledOrPastItsExpiry(): void
    {
        $invitation = $this->invitation();
        Assert::true($invitation->isOpen($this->now()));
        Assert::false($invitation->isExpired($this->now()));
        Assert::true($invitation->isExpired($this->now()->modify('+15 days')));
        Assert::false($invitation->isOpen($this->now()->modify('+15 days')));

        $invitation->cancel($this->now());
        Assert::true($invitation->isCancelled());
        Assert::false($invitation->isOpen($this->now()));
    }

    public function confirmingRecordsWhoHowAndForWhichClient(): void
    {
        $invitation = $this->invitation('+441632960456');

        $invitation->confirm(HomeCareInvitation::CONFIRMED_IN_PERSON, $this->now(), 21, 7, true);

        Assert::true($invitation->isConfirmed());
        Assert::false($invitation->isOpen($this->now()));
        Assert::same($invitation->getDateConfirmed(), $this->now());
        Assert::same($invitation->getConfirmedBy(), HomeCareInvitation::CONFIRMED_IN_PERSON);
        Assert::same($invitation->getConfirmedInPersonUserId(), 7);
        Assert::same($invitation->getClientId(), 21);
        Assert::true($invitation->sharesWithRelative());
    }

    public function aWorkerIsRecordedOnlyForAnInPersonConfirmation(): void
    {
        $invitation = $this->invitation();

        $invitation->confirm(HomeCareInvitation::CONFIRMED_BY_SELF, $this->now(), 21, 7);

        Assert::null($invitation->getConfirmedInPersonUserId());
        Assert::false($invitation->sharesWithRelative());
    }

    public function nothingIsSharedWithARelativeWhoIsNotThere(): void
    {
        $invitation = $this->invitation();

        $invitation->confirm(HomeCareInvitation::CONFIRMED_BY_SELF, $this->now(), 21, null, true);

        Assert::false($invitation->hasRelative());
        Assert::false($invitation->sharesWithRelative());
    }

    public function renewingGivesANewLinkAndStartsTheSendRecordAgain(): void
    {
        $invitation = $this->invitation();
        $invitation->markWhatsAppSent($this->now());
        $invitation->markSmsSent($this->now());
        $invitation->cancel($this->now());
        Assert::same($invitation->getDateWhatsAppSent(), $this->now());
        Assert::same($invitation->getDateSmsSent(), $this->now());

        $later = $this->now()->modify('+20 days');
        $invitation->renew('hash-2', $later);

        Assert::same($invitation->getTokenHash(), 'hash-2');
        Assert::true($invitation->isOpen($later));
        Assert::false($invitation->isCancelled());
        Assert::null($invitation->getDateWhatsAppSent());
        Assert::null($invitation->getDateSmsSent());
        Assert::same($invitation->getDateCancelled(), null);
    }

    public function theFirstInvoiceIsRememberedOnce(): void
    {
        $invitation = $this->invitation();
        Assert::null($invitation->getInvId());

        $invitation->markInvoiceRaised(55);

        Assert::same($invitation->getInvId(), 55);
    }
}
