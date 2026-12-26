<?php

declare(strict_types=1);

namespace App\Invoice\Quote\Trait;

use App\Infrastructure\Persistence\EmailTemplate\EmailTemplate;
use App\Infrastructure\Persistence\Quote\Quote;
use App\Invoice\Quote\{
    MailerQuoteForm,
    QuoteEmailStage0Deps,
    QuoteEmailStage1Data,
    QuoteEmailStage2Deps,
    QuotePdfService,
};
use App\Invoice\Client\ClientEmailResolver;
use App\Invoice\Helpers\{MailerHelper, MailerHelperCustomDeps, MailerSendParams, ParseTemplateDeps, TemplateHelper};
use Yiisoft\{
    Router\HydratorAttribute\RouteArgument,
    Yii\View\Renderer\WebViewRenderer,
};
use Psr\{
    Http\Message\ResponseInterface as Response,
    Http\Message\ServerRequestInterface as Request,
};

trait Email
{
    public function emailGetQuoteTemplates(string $type = 'pdf'): array
    {
        return $this->sR->getQuoteTemplates($type);
    }

    public function emailStage0(
        WebViewRenderer $head,
        #[RouteArgument('id')] int $id,
        QuoteEmailStage0Deps $d,
        ClientEmailResolver $recipientEmail,
    ): Response {
        $mailerDeps = new MailerHelperCustomDeps(
            $d->custom->ccR,
            $d->custom->qcR,
            $d->custom->icR,
            $d->custom->pcR,
            $d->entity->socR,
            $d->custom->cfR,
            $d->custom->cvR
        );
        $mailer_helper = new MailerHelper(
            $this->sR,
            $this->session,
            $this->translator,
            $this->logger,
            $this->mailer,
            $mailerDeps
        );
        $template_helper = new TemplateHelper(
            $this->sR,
            $d->custom->ccR,
            $d->custom->qcR,
            $d->custom->icR,
            $d->custom->pcR,
            $d->entity->socR,
            $d->custom->cfR,
            $d->custom->cvR
        );
        if (!$mailer_helper->mailerConfigured()) {
            $this->flashMessage('warning', $this->translator->translate('email.not.configured'));
            return $this->webService->getRedirectResponse('quote/index');
        }
        $quote_entity = $this->quote($id, $d->entity->qR, true);
        $quote_id = null !== $quote_entity ? $quote_entity->reqId() : null;
        $quote = null !== $quote_id ? $d->entity->qR->repoQuoteUnLoadedquery($quote_id) : null;
        if ($quote_id === null || !($quote instanceof Quote)) {
            return $this->webService->getRedirectResponse('quote/index');
        }
        $toEmail = $recipientEmail->forClient(
            $quote->reqClientId(),
            $quote->getClient(),
        );
        return $this->renderEmailStage0Quote(
            $head,
            $quote,
            $quote_id,
            $d,
            $template_helper,
            $toEmail,
        );
    }

    private function renderEmailStage0Quote(
        WebViewRenderer $head,
        Quote $quote,
        int $quote_id,
        QuoteEmailStage0Deps $d,
        TemplateHelper $template_helper,
        string $toEmail,
    ): Response {
        $custom_fields = [];
        $custom_tables = [
            'client_custom' => 'client',
            'inv_custom' => 'invoice',
            'payment_custom' => 'payment',
            'quote_custom' => 'quote',
            'salesorder_custom' => 'salesorder',
        ];
        foreach (array_keys($custom_tables) as $table) {
            $custom_fields[$table] = $d->custom->cfR->repoTablequery($table);
        }
        // LooseEqualityComparison
        if ($template_helper->selectEmailQuoteTemplate() === '') {
            $this->flashMessage(
                'warning',
                $this->translator->translate('quote.email.templates.not.configured')
            );
            return $this->webService->getRedirectResponse(
                'setting/tabIndex',
                ['_language' => 'en'],
                ['active' => 'quotes'],
                'settings[email_quote_template]'
            );
        }
        $setting_status_email_template =
            $d->entity->etR->repoEmailTemplatequery((int) $template_helper->selectEmailQuoteTemplate()) ?: null;
        null === $setting_status_email_template ? $this->flashMessage(
            'info',
            $this->translator->translate('default.email.template') . '=>'
            . $this->translator->translate('not.set'),
        ) : '';
        empty($template_helper->selectPdfQuoteTemplate()) ? $this->flashMessage(
            'info',
            $this->translator->translate('default.pdf.template') . '=>'
            . $this->translator->translate('not.set'),
        ) : '';
        $parameters = [
            'head' => $head,
            'actionName' => 'quote/emailStage2',
            'actionArguments' => ['id' => $quote_id],
            'alert' => $this->alert(),
            'autoTemplate' => null !== $setting_status_email_template
                ? $this->getInjectEmailTemplateArray($setting_status_email_template)
                : [],
            'settingStatusPdfTemplate' => $template_helper->selectPdfQuoteTemplate(),
            'email_templates' => $d->entity->etR->repoEmailTemplateType('quote'),
            'dropdownTitlesOfEmailTemplates' => $this->emailTemplates($d->entity->etR),
            'userInv' => $d->entity->uiR->repoUserInvUserIdcount($quote->reqUserId()) > 0
                ? $d->entity->uiR->repoUserInvUserIdquery($quote->reqUserId())
                : null,
            'quote' => $quote,
            'toEmail' => $toEmail,
            'pdfTemplates' => $this->emailGetQuoteTemplates('pdf'),
            'templateTags' => $this->webViewRenderer->renderPartialAsString(
                '//invoice/emailtemplate/template-tags',
                [
                    'custom_fields' => $custom_fields,
                    'template_tags_inv' => '',
                    'template_tags_quote' => $this->webViewRenderer->renderPartialAsString(
                        '//invoice/emailtemplate/template-tags-quote',
                        [
                            'custom_fields_quote_custom' => $custom_fields['quote_custom'],
                        ]
                    ),
                ]
            ),
            'form' => new MailerQuoteForm(),
            'custom_fields' => $custom_fields,
        ];
        return $this->webViewRenderer->render('mailer_quote', $parameters);
    }

    public function getInjectEmailTemplateArray(EmailTemplate $email_template): array
    {
        return [
            'body' => $email_template->getEmailTemplateBody(),
            'subject' => $email_template->getEmailTemplateSubject() ?? '',
            'from_name' => $email_template->getEmailTemplateFromName() ?? '',
            'from_email' => $email_template->getEmailTemplateFromEmail() ?? '',
            'cc' => $email_template->getEmailTemplateCc() ?? '',
            'bcc' => $email_template->getEmailTemplateBcc() ?? '',
            'pdf_template' => $email_template->getEmailTemplatePdfTemplate() ?? '',
        ];
    }

    /**
     * @return (string|null)[]
     * @psalm-return array<''|int, null|string>
     */
    public function emailTemplates(\App\Invoice\EmailTemplate\EmailTemplateRepository $etR): array
    {
        $email_templates = $etR->repoEmailTemplateType('quote');
        $data = [];
        /** @var EmailTemplate $email_template */
        foreach ($email_templates as $email_template) {
            $data[] = $email_template->getEmailTemplateTitle();
        }
        return $data;
    }

    public function emailStage1(
        int $quote_id,
        QuoteEmailStage1Data $data,
        QuoteEmailStage2Deps $d,
        QuotePdfService $quotePdfService,
    ): bool {
        $template_helper = new TemplateHelper(
            $this->sR,
            $d->custom->ccR,
            $d->custom->qcR,
            $d->custom->icR,
            $d->custom->pcR,
            $d->core->socR,
            $d->custom->cfR,
            $d->custom->cvR
        );
        $mailerDeps = new MailerHelperCustomDeps(
            $d->custom->ccR,
            $d->custom->qcR,
            $d->custom->icR,
            $d->custom->pcR,
            $d->core->socR,
            $d->custom->cfR,
            $d->custom->cvR
        );
        $mailer_helper = new MailerHelper(
            $this->sR,
            $this->session,
            $this->translator,
            $this->logger,
            $this->mailer,
            $mailerDeps
        );
        $quote_entity = $d->relation->qR->repoCount($quote_id) > 0
            ? $d->relation->qR->repoQuoteUnLoadedquery($quote_id)
            : null;
        if ($quote_entity) {
            $pdf_template_target_path = $quotePdfService->generate($quote_id, false, true);
            if ($pdf_template_target_path !== '') {
                $parseDeps = new ParseTemplateDeps($d->custom->cvR, $d->core->iR, $d->core->iaR, $d->relation->qR, $d->relation->qaR, $d->relation->soR, $d->core->uiR);
                $mail_message    = $template_helper->parseTemplate($quote_id, false, $data->emailBody, $parseDeps);
                $mail_subject    = $template_helper->parseTemplate($quote_id, false, $data->subject, $parseDeps);
                $mail_cc         = $template_helper->parseTemplate($quote_id, false, $data->cc, $parseDeps);
                $mail_bcc        = $template_helper->parseTemplate($quote_id, false, $data->bcc, $parseDeps);
                $mail_from_email = $template_helper->parseTemplate($quote_id, false, $data->fromEmail, $parseDeps);
                $mail_from_name  = $template_helper->parseTemplate($quote_id, false, $data->fromName, $parseDeps);
                $mailerParams = new MailerSendParams($mail_from_email, $mail_from_name, $data->to, $mail_subject, $mail_message, $mail_cc, $mail_bcc);
                return $mailer_helper->yiiMailerSend($mailerParams, $data->attachFiles, [$pdf_template_target_path], $d->core->uiR);
            }
        }
        return false;
    }

    public function emailStage2(
        Request $request,
        #[RouteArgument('id')] int $quote_id,
        QuoteEmailStage2Deps $d,
        QuotePdfService $quotePdfService,
    ): Response {
        $sent = false;
        if ($quote_id) {
            $mailerDeps = new MailerHelperCustomDeps(
                $d->custom->ccR,
                $d->custom->qcR,
                $d->custom->icR,
                $d->custom->pcR,
                $d->core->socR,
                $d->custom->cfR,
                $d->custom->cvR
            );
            $mailer_helper = new MailerHelper(
                $this->sR,
                $this->session,
                $this->translator,
                $this->logger,
                $this->mailer,
                $mailerDeps
            );
            $body = $request->getParsedBody() ?? [];
            if (is_array($body)) {
                $body['btn_cancel'] = 0;
                if (!$mailer_helper->mailerConfigured()) {
                    $this->flashMessage('warning', $this->translator->translate('email.not.configured'));
                    return $this->webService->getRedirectResponse('quote/index');
                }
                /** @var array $body['MailerQuoteForm'] */
                $to = (string) ($body['MailerQuoteForm']['to_email'] ?? '');
                $from_email = (string) ($body['MailerQuoteForm']['from_email'] ?? '');
                $from_name = (string) ($body['MailerQuoteForm']['from_name'] ?? '');
                if (empty($to) || empty($from_email)) {
                    $this->flashMessage('warning', $this->translator->translate('email.to.address.missing'));
                    return $this->webService->getRedirectResponse('quote/index');
                }
                /** @var string $subject */
                $subject = $body['MailerQuoteForm']['subject'] ?? '';
                $email_body = (string) ($body['MailerQuoteForm']['body'] ?? '');
                /** @var string $cc */
                $cc = $body['MailerQuoteForm']['cc'] ?? '';
                /** @var string $bcc */
                $bcc = $body['MailerQuoteForm']['bcc'] ?? '';
                $attachFiles = $request->getUploadedFiles();
                $this->generateQuoteNumberIfApplicable($quote_id, $d->relation->qR, $this->sR, $d->core->gR);
                if ($this->emailStage1(
                    $quote_id,
                    new QuoteEmailStage1Data($from_email, $from_name, $to, $subject, $email_body, $cc, $bcc, $attachFiles),
                    $d,
                    $quotePdfService,
                )) {
                    $this->sR->quoteMarkSent($quote_id, $d->relation->qR);
                    $this->flashMessage('success', $this->translator->translate('email.successfully.sent'));
                    $sent = true;
                }
            }
        }
        if (!$sent) {
            $this->flashMessage('danger', $this->translator->translate('email.not.sent.successfully'));
        }
        return $this->webService->getRedirectResponse('quote/index');
    }
}
