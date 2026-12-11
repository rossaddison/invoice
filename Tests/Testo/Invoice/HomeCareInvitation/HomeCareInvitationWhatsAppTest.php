<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareInvitation;

use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Invoice\Helpers\WhatsApp\WhatsAppSendResult;
use App\Invoice\Helpers\WhatsApp\WhatsAppService;
use App\Invoice\HomeCareInvitation\HomeCareInvitationRepository;
use App\Invoice\HomeCareInvitation\HomeCareInvitationWhatsApp;
use Mockery as m;
use Testo\Assert;
use Testo\Test;

/** The link goes out as the approved invitation template, only while the invitation is open, and a send is recorded. */
#[Test]
final class HomeCareInvitationWhatsAppTest
{
    private const string LINK = 'https://example.test/en/homecare-invite/confirm/abc';

    private \DateTimeImmutable $now;

    public function __construct()
    {
        $this->now = new \DateTimeImmutable('2026-12-11 12:00:00');
    }

    private function invitation(bool $cancelled = false): HomeCareInvitation
    {
        $invitation = new HomeCareInvitation(
            dwelling_id: 3,
            token_hash: 'h',
            client_name: 'Virtual',
            client_surname: 'Testerson',
            mobile: '+441632960123',
            date_expires: $this->now->modify('+14 days'),
        );
        if ($cancelled) {
            $invitation->cancel($this->now);
        }
        return $invitation;
    }

    public function anOpenInvitationIsSentTheFirstNameAndTheLinkAndTheSendIsRecorded(): void
    {
        /** @var WhatsAppService&m\MockInterface $whatsApp */
        $whatsApp = m::mock(WhatsAppService::class);
        $whatsApp->shouldReceive('inviteTemplateName')->andReturn('homecare_invite');
        $whatsApp->shouldReceive('sendTemplateMessage')->once()
            ->with('+441632960123', ['Virtual', self::LINK], 'homecare_invite')
            ->andReturn(new WhatsAppSendResult(true, 'wamid.1', null));
        /** @var HomeCareInvitationRepository&m\MockInterface $repository */
        $repository = m::mock(HomeCareInvitationRepository::class);
        $repository->shouldReceive('save')->once();
        $invitation = $this->invitation();

        $result = (new HomeCareInvitationWhatsApp($whatsApp, $repository))->send($invitation, self::LINK, $this->now);

        Assert::true($result->sent);
        Assert::same($invitation->getDateWhatsAppSent(), $this->now);
    }

    public function aFailedSendIsNotRecorded(): void
    {
        /** @var WhatsAppService&m\MockInterface $whatsApp */
        $whatsApp = m::mock(WhatsAppService::class);
        $whatsApp->shouldReceive('inviteTemplateName')->andReturn('homecare_invite');
        $whatsApp->shouldReceive('sendTemplateMessage')->once()->andReturn(new WhatsAppSendResult(false, null, 'HTTP 401'));
        /** @var HomeCareInvitationRepository&m\MockInterface $repository */
        $repository = m::mock(HomeCareInvitationRepository::class);
        $repository->shouldReceive('save')->never();
        $invitation = $this->invitation();

        $result = (new HomeCareInvitationWhatsApp($whatsApp, $repository))->send($invitation, self::LINK, $this->now);

        Assert::false($result->sent);
        Assert::null($invitation->getDateWhatsAppSent());
    }

    public function aCancelledInvitationIsNeverSent(): void
    {
        /** @var WhatsAppService&m\MockInterface $whatsApp */
        $whatsApp = m::mock(WhatsAppService::class);
        $whatsApp->shouldReceive('sendTemplateMessage')->never();
        /** @var HomeCareInvitationRepository&m\MockInterface $repository */
        $repository = m::mock(HomeCareInvitationRepository::class);

        $result = (new HomeCareInvitationWhatsApp($whatsApp, $repository))->send($this->invitation(cancelled: true), self::LINK, $this->now);

        Assert::false($result->sent);
    }

    public function sendingIsOfferedOnlyWhenTheInvitationTemplateIsConfigured(): void
    {
        /** @var WhatsAppService&m\MockInterface $whatsApp */
        $whatsApp = m::mock(WhatsAppService::class);
        $whatsApp->shouldReceive('isInviteConfigured')->andReturn(true, false);
        /** @var HomeCareInvitationRepository&m\MockInterface $repository */
        $repository = m::mock(HomeCareInvitationRepository::class);
        $sender = new HomeCareInvitationWhatsApp($whatsApp, $repository);

        Assert::true($sender->canSend());
        Assert::false($sender->canSend());
    }
}
