<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Invoice\Helpers\Sms\SmsSendResult;
use App\Invoice\Helpers\Sms\SmsService;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The fallback for a customer without WhatsApp: the same confirm link as a text message to the same number. Only an
 * open invitation is sent, and a send is recorded on the invitation. The wording is the message key
 * homecare.invite.sms.body, with {name} and {link}.
 *
 * @api
 */
final class HomeCareInvitationSms
{
    public function __construct(
        private readonly SmsService $sms,
        private readonly HomeCareInvitationRepository $invitations,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function canSend(): bool
    {
        return $this->sms->isConfigured();
    }

    /** @param string $link the absolute confirm link built from the raw token */
    public function send(HomeCareInvitation $invitation, string $link, \DateTimeImmutable $now): SmsSendResult
    {
        if (!$invitation->isOpen($now)) {
            return new SmsSendResult(false, null, 'The invitation is no longer open.');
        }
        $result = $this->sms->send(
            $invitation->getMobile(),
            $this->translator->translate('homecare.invite.sms.body', [
                'name' => $invitation->getClientName(),
                'link' => $link,
            ]),
        );
        if ($result->sent) {
            $invitation->markSmsSent($now);
            $this->invitations->save($invitation);
        }
        return $result;
    }
}
