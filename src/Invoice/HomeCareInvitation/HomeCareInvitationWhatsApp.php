<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Invoice\Helpers\WhatsApp\WhatsAppSendResult;
use App\Invoice\Helpers\WhatsApp\WhatsAppService;

/**
 * Sends the invitation's confirm link to the customer's WhatsApp number, with the Meta-approved template named in the
 * setting whatsapp_invite_template_name. The template body takes two values: {{1}} the customer's first name and
 * {{2}} the link. A template message is the only kind WhatsApp lets a business start, and the customer's tap on the
 * link is their opt-in; nothing here writes to the customer, only to the invitation's "sent" date.
 *
 * @api
 */
final class HomeCareInvitationWhatsApp
{
    public function __construct(
        private readonly WhatsAppService $whatsApp,
        private readonly HomeCareInvitationRepository $invitations,
    ) {
    }

    public function canSend(): bool
    {
        return $this->whatsApp->isInviteConfigured();
    }

    /**
     * Only an open invitation is sent, so a cancelled, confirmed or expired link is never sent again.
     *
     * @param string $link the absolute confirm link built from the raw token
     */
    public function send(HomeCareInvitation $invitation, string $link, \DateTimeImmutable $now): WhatsAppSendResult
    {
        if (!$invitation->isOpen($now)) {
            return new WhatsAppSendResult(false, null, 'The invitation is no longer open.');
        }
        $result = $this->whatsApp->sendTemplateMessage(
            $invitation->getMobile(),
            [$invitation->getClientName(), $link],
            $this->whatsApp->inviteTemplateName(),
        );
        if ($result->sent) {
            $invitation->markWhatsAppSent($now);
            $this->invitations->save($invitation);
        }
        return $result;
    }
}
