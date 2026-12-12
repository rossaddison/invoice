<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareInvitation;

use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Invoice\Helpers\Sms\SmsSendResult;
use App\Invoice\Helpers\Sms\SmsService;
use App\Invoice\HomeCareInvitation\HomeCareInvitationRepository;
use App\Invoice\HomeCareInvitation\HomeCareInvitationSms;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Translator\TranslatorInterface;

/** The text message carries the first name and link, goes only for an open invitation, and a send is recorded. */
#[Test]
final class HomeCareInvitationSmsTest
{
    private const string LINK = 'https://example.test/en/homecare-invite/confirm/abc';

    private function invitation(bool $cancelled = false): HomeCareInvitation
    {
        $now = new \DateTimeImmutable('2026-12-11 12:00:00');
        $invitation = new HomeCareInvitation(
            dwelling_id: 3,
            token_hash: 'h',
            client_name: 'Virtual',
            client_surname: 'Testerson',
            mobile: '+441632960123',
            date_expires: $now->modify('+14 days'),
        );
        if ($cancelled) {
            $invitation->cancel($now);
        }
        return $invitation;
    }

    private function translator(): TranslatorInterface
    {
        /** @var TranslatorInterface&m\MockInterface $translator */
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->with('homecare.invite.sms.body', ['name' => 'Virtual', 'link' => self::LINK])->andReturn('Hello Virtual ' . self::LINK);
        return $translator;
    }

    public function anOpenInvitationIsTextedAndTheSendIsRecorded(): void
    {
        $now = new \DateTimeImmutable('2026-12-11 12:00:00');
        /** @var SmsService&m\MockInterface $sms */
        $sms = m::mock(SmsService::class);
        $sms->shouldReceive('send')->once()->with('+441632960123', 'Hello Virtual ' . self::LINK)->andReturn(new SmsSendResult(true, 'SM1', null));
        /** @var HomeCareInvitationRepository&m\MockInterface $repository */
        $repository = m::mock(HomeCareInvitationRepository::class);
        $repository->shouldReceive('save')->once();
        $invitation = $this->invitation();

        $result = (new HomeCareInvitationSms($sms, $repository, $this->translator()))->send($invitation, self::LINK, $now);

        Assert::true($result->sent);
        Assert::same($invitation->getDateSmsSent(), $now);
    }

    public function aFailedSendIsNotRecorded(): void
    {
        /** @var SmsService&m\MockInterface $sms */
        $sms = m::mock(SmsService::class);
        $sms->shouldReceive('send')->once()->andReturn(new SmsSendResult(false, null, 'HTTP 401'));
        /** @var HomeCareInvitationRepository&m\MockInterface $repository */
        $repository = m::mock(HomeCareInvitationRepository::class);
        $repository->shouldReceive('save')->never();
        $invitation = $this->invitation();

        $result = (new HomeCareInvitationSms($sms, $repository, $this->translator()))->send($invitation, self::LINK, new \DateTimeImmutable('2026-12-11 12:00:00'));

        Assert::false($result->sent);
        Assert::null($invitation->getDateSmsSent());
    }

    public function aCancelledInvitationIsNeverTexted(): void
    {
        /** @var SmsService&m\MockInterface $sms */
        $sms = m::mock(SmsService::class);
        $sms->shouldReceive('send')->never();
        /** @var HomeCareInvitationRepository&m\MockInterface $repository */
        $repository = m::mock(HomeCareInvitationRepository::class);

        $result = (new HomeCareInvitationSms($sms, $repository, $this->translator()))->send($this->invitation(cancelled: true), self::LINK, new \DateTimeImmutable('2026-12-11 12:00:00'));

        Assert::false($result->sent);
    }

    public function textingIsOfferedOnlyWhenSmsIsConfigured(): void
    {
        /** @var SmsService&m\MockInterface $sms */
        $sms = m::mock(SmsService::class);
        $sms->shouldReceive('isConfigured')->andReturn(true, false);
        /** @var HomeCareInvitationRepository&m\MockInterface $repository */
        $repository = m::mock(HomeCareInvitationRepository::class);
        $sender = new HomeCareInvitationSms($sms, $repository, $this->translator());

        Assert::true($sender->canSend());
        Assert::false($sender->canSend());
    }
}
