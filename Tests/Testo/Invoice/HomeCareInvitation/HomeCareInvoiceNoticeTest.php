<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareInvitation;

use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Invoice\Helpers\WhatsApp\WhatsAppSendResult;
use App\Invoice\Helpers\WhatsApp\WhatsAppService;
use App\Invoice\HomeCareInvitation\HomeCareInvitationRepository;
use App\Invoice\HomeCareInvitation\HomeCareInvoiceNotice;
use App\Invoice\Inv\InvRepository;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Router\UrlGeneratorInterface;

/**
 * The first invoice's link goes to the customer, and a copy goes to the relative only when the customer agreed and the
 * copy template is configured. Both messages carry the public link, so the relative sees the same masked page.
 */
#[Test]
final class HomeCareInvoiceNoticeTest
{
    private const string LINK = 'https://example.test/en/invoice-link/key123';

    private \DateTimeImmutable $now;

    private m\MockInterface $whatsApp;

    private m\MockInterface $invitations;

    private m\MockInterface $invoices;

    public function __construct()
    {
        $this->now = new \DateTimeImmutable('2026-12-12 10:00:00');
        $this->fresh();
    }

    private function fresh(): HomeCareInvoiceNotice
    {
        $this->whatsApp = m::mock(WhatsAppService::class);
        $this->invitations = m::mock(HomeCareInvitationRepository::class);
        $this->invoices = m::mock(InvRepository::class);
        /** @var UrlGeneratorInterface&m\MockInterface $urlGenerator */
        $urlGenerator = m::mock(UrlGeneratorInterface::class);
        $urlGenerator->shouldReceive('generateAbsolute')->with('inv/publicUrlKey', ['url_key' => 'key123'])->andReturn(self::LINK);
        /** @var WhatsAppService&m\MockInterface $whatsApp */
        $whatsApp = $this->whatsApp;
        /** @var HomeCareInvitationRepository&m\MockInterface $invitations */
        $invitations = $this->invitations;
        /** @var InvRepository&m\MockInterface $invoices */
        $invoices = $this->invoices;

        return new HomeCareInvoiceNotice($whatsApp, $invitations, $invoices, $urlGenerator);
    }

    private function confirmed(bool $shares, bool $withInvoice = true): HomeCareInvitation
    {
        $invitation = new HomeCareInvitation(
            dwelling_id: 3,
            client_name: 'Virtual',
            client_surname: 'Testerson',
            mobile: '+441632960123',
            relative_name: 'Test Relative',
            relative_mobile: '+441632960456',
            date_expires: $this->now->modify('+14 days'),
        );
        $invitation->confirm(HomeCareInvitation::CONFIRMED_BY_SELF, $this->now, 21, null, $shares);
        if ($withInvoice) {
            $invitation->markInvoiceRaised(55);
        }
        return $invitation;
    }

    private function invoiceFound(): void
    {
        /** @var Inv&m\MockInterface $invoice */
        $invoice = m::mock(Inv::class);
        $invoice->shouldReceive('getUrlKey')->andReturn('key123');
        $this->invoices->shouldReceive('repoInvUnLoadedquery')->with(55)->andReturn($invoice);
    }

    public function theButtonIsOfferedOnlyWhenTheInvoiceTemplateIsConfigured(): void
    {
        $notice = $this->fresh();
        $this->whatsApp->shouldReceive('isInvoiceConfigured')->andReturn(true, false);

        Assert::true($notice->canSend());
        Assert::false($notice->canSend());
    }

    public function aCopyIsDueOnlyWhenTheCustomerAgreedAndTheCopyTemplateIsConfigured(): void
    {
        $notice = $this->fresh();
        $this->whatsApp->shouldReceive('isInvoiceCopyConfigured')->andReturn(true);

        Assert::true($notice->copyDue($this->confirmed(true)));
        Assert::false($notice->copyDue($this->confirmed(false)));
    }

    public function theCustomerIsSentTheLinkAndAnAgreedRelativeGetsACopy(): void
    {
        $notice = $this->fresh();
        $this->invoiceFound();
        $this->whatsApp->shouldReceive('invoiceTemplateName')->andReturn('invoice_link');
        $this->whatsApp->shouldReceive('invoiceCopyTemplateName')->andReturn('invoice_copy');
        $this->whatsApp->shouldReceive('isInvoiceCopyConfigured')->andReturn(true);
        $this->whatsApp->shouldReceive('sendTemplateMessage')->once()
            ->with('+441632960123', ['Virtual', self::LINK], 'invoice_link')
            ->andReturn(new WhatsAppSendResult(true, 'wamid.1', null));
        $this->whatsApp->shouldReceive('sendTemplateMessage')->once()
            ->with('+441632960456', ['Test Relative', 'Virtual', self::LINK], 'invoice_copy')
            ->andReturn(new WhatsAppSendResult(true, 'wamid.2', null));
        $this->invitations->shouldReceive('save')->once();
        $invitation = $this->confirmed(true);

        $result = $notice->send($invitation, $this->now);

        Assert::true($result->customerSent);
        Assert::true($result->relativeSent);
        Assert::false($result->failed());
        Assert::same($invitation->getDateInvoiceSent(), $this->now);
        Assert::same($invitation->getDateRelativeCopySent(), $this->now);
    }

    public function aRelativeWhoWasNotAgreedToGetsNothing(): void
    {
        $notice = $this->fresh();
        $this->invoiceFound();
        $this->whatsApp->shouldReceive('invoiceTemplateName')->andReturn('invoice_link');
        $this->whatsApp->shouldReceive('isInvoiceCopyConfigured')->andReturn(true);
        $this->whatsApp->shouldReceive('sendTemplateMessage')->once()->andReturn(new WhatsAppSendResult(true, 'wamid.1', null));
        $this->invitations->shouldReceive('save')->once();
        $invitation = $this->confirmed(false);

        $result = $notice->send($invitation, $this->now);

        Assert::true($result->customerSent);
        Assert::null($result->relativeSent);
        Assert::null($invitation->getDateRelativeCopySent());
    }

    public function aFailedCustomerMessageIsReportedAndNotRecorded(): void
    {
        $notice = $this->fresh();
        $this->invoiceFound();
        $this->whatsApp->shouldReceive('invoiceTemplateName')->andReturn('invoice_link');
        $this->whatsApp->shouldReceive('isInvoiceCopyConfigured')->andReturn(false);
        $this->whatsApp->shouldReceive('sendTemplateMessage')->once()->andReturn(new WhatsAppSendResult(false, null, 'HTTP 401'));
        $this->invitations->shouldReceive('save')->never();
        $invitation = $this->confirmed(true);

        $result = $notice->send($invitation, $this->now);

        Assert::false($result->customerSent);
        Assert::true($result->failed());
        Assert::same($result->error, 'HTTP 401');
        Assert::null($invitation->getDateInvoiceSent());
    }

    public function aFailedCopyIsReportedButTheCustomersSendStillStands(): void
    {
        $notice = $this->fresh();
        $this->invoiceFound();
        $this->whatsApp->shouldReceive('invoiceTemplateName')->andReturn('invoice_link');
        $this->whatsApp->shouldReceive('invoiceCopyTemplateName')->andReturn('invoice_copy');
        $this->whatsApp->shouldReceive('isInvoiceCopyConfigured')->andReturn(true);
        $this->whatsApp->shouldReceive('sendTemplateMessage')->andReturn(
            new WhatsAppSendResult(true, 'wamid.1', null),
            new WhatsAppSendResult(false, null, 'HTTP 131'),
        );
        $this->invitations->shouldReceive('save')->once();
        $invitation = $this->confirmed(true);

        $result = $notice->send($invitation, $this->now);

        Assert::true($result->customerSent);
        Assert::false($result->relativeSent);
        Assert::true($result->failed());
        Assert::same($result->error, 'HTTP 131');
        Assert::same($invitation->getDateInvoiceSent(), $this->now);
        Assert::null($invitation->getDateRelativeCopySent());
    }

    public function nothingIsSentWithoutAnInvoiceOrAConfirmation(): void
    {
        $notice = $this->fresh();
        $this->whatsApp->shouldReceive('sendTemplateMessage')->never();
        $this->invoices->shouldReceive('repoInvUnLoadedquery')->andReturn(null);

        $noInvoiceYet = $notice->send($this->confirmed(true, withInvoice: false), $this->now);
        $invoiceGone = $notice->send($this->confirmed(true), $this->now);

        Assert::false($noInvoiceYet->customerSent);
        Assert::false($invoiceGone->customerSent);
        Assert::true($noInvoiceYet->failed());
    }
}
