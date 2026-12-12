<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Invoice\Helpers\WhatsApp\WhatsAppService;
use App\Invoice\Inv\InvRepository;
use Yiisoft\Router\UrlGeneratorInterface;

/**
 * Sends a confirmed customer's first invoice as a WhatsApp link, and a copy to their relative only when the customer
 * agreed on the confirm page (HomeCareInvitation::sharesWithRelative()).
 *
 * The link is the public invoice link (/invoice-link/{url_key}), so the relative sees the same masked page as the
 * customer: the name as first and last letters, the phone's last four digits, no VAT id. Two Meta-approved templates are
 * named in the settings: whatsapp_invoice_template_name for the customer ({{1}} first name, {{2}} link) and
 * whatsapp_invoice_copy_template_name for the relative ({{1}} relative's name, {{2}} customer's first name, {{3}} link).
 *
 * @api
 */
final class HomeCareInvoiceNotice
{
    public function __construct(
        private readonly WhatsAppService $whatsApp,
        private readonly HomeCareInvitationRepository $invitations,
        private readonly InvRepository $invoices,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /** The customer's template is configured, so the button is offered. */
    public function canSend(): bool
    {
        return $this->whatsApp->isInvoiceConfigured();
    }

    /** A copy is due: the customer agreed and the relative's own template is configured. */
    public function copyDue(HomeCareInvitation $invitation): bool
    {
        return $invitation->sharesWithRelative() && $this->whatsApp->isInvoiceCopyConfigured();
    }

    public function send(HomeCareInvitation $invitation, \DateTimeImmutable $now): InvoiceNoticeResult
    {
        $invId = $invitation->getInvId();
        $invoice = null === $invId || !$invitation->isConfirmed() ? null : $this->invoices->repoInvUnLoadedquery($invId);
        if (null === $invoice) {
            return new InvoiceNoticeResult(false, null, 'There is no invoice to send for this invitation.');
        }
        $link = $this->urlGenerator->generateAbsolute('inv/publicUrlKey', ['url_key' => $invoice->getUrlKey()]);

        $customer = $this->whatsApp->sendTemplateMessage(
            $invitation->getMobile(),
            [$invitation->getClientName(), $link],
            $this->whatsApp->invoiceTemplateName(),
        );
        if ($customer->sent) {
            $invitation->markInvoiceSent($now);
        }
        $error = $customer->error;

        $relativeSent = null;
        if ($this->copyDue($invitation)) {
            $copy = $this->whatsApp->sendTemplateMessage(
                $invitation->getRelativeMobile(),
                [$invitation->getRelativeName(), $invitation->getClientName(), $link],
                $this->whatsApp->invoiceCopyTemplateName(),
            );
            $relativeSent = $copy->sent;
            if ($copy->sent) {
                $invitation->markRelativeCopySent($now);
            }
            $error ??= $copy->error;
        }
        if ($customer->sent || true === $relativeSent) {
            $this->invitations->save($invitation);
        }
        return new InvoiceNoticeResult($customer->sent, $relativeSent, $error);
    }
}
