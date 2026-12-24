<?php

declare(strict_types=1);

namespace App\Invoice\Helpers;

// Entities
use App\Infrastructure\Persistence\UserInv\UserInv;
// Repositories
use App\Invoice\Setting\SettingRepository as SRepo;
use App\Invoice\UserInv\UserInvRepository as UIR;
//psr
use Psr\Http\Message\UploadedFileInterface;
use Psr\Log\LoggerInterface;
//yiisoft
use Yiisoft\Files\FileHelper;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface as Session;
use Yiisoft\Translator\TranslatorInterface ;
// Mailer
use Yiisoft\Mailer\File;
use Yiisoft\Mailer\MailerInterface;
use Yiisoft\Mailer\Message;

class MailerHelper
{
    private readonly TemplateHelper $templatehelper;
    private readonly InvoiceHelper $invoicehelper;
    private readonly Flash $flash;

    public function __construct(
        private readonly SRepo $s,
        private readonly Session $session,
        private readonly TranslatorInterface $translator,
        private LoggerInterface $logger,
        private MailerInterface $mailer,
        MailerHelperCustomDeps $d,
    ) {
        $this->templatehelper = new TemplateHelper($this->s, $d->ccR, $d->qcR, $d->icR, $d->pcR, $d->socR, $d->cfR, $d->cvR);
        $this->invoicehelper = new InvoiceHelper($this->s, $this->session, $this->translator);
        $this->logger = $logger;
        $this->mailer = $mailer;
        $this->flash = new Flash($this->session);
    }

    public function mailerConfigured(): bool
    {
        return
            // LooseEqualityComparison
            $this->s->getSetting('email_send_method') === 'symfony'
        ;
    }


    /**
     * @param MailerSendParams $params
     * @param array $attachFiles
     * @param list<string> $pdfPaths
     * @param UIR|null $uiR
     * @return bool
     */
    public function yiiMailerSend(
        MailerSendParams $params,
        array $attachFiles,
        array $pdfPaths,
        ?UIR $uiR,
    ): bool {
        $cc  = $this->normalizeEmailList($params->cc);
        $bcc = $this->normalizeEmailList($params->bcc);
        $bcc = $this->maybeAddAdminBcc($bcc, $uiR);

        $email = new \Yiisoft\Mailer\Message(
            charset: 'utf-8',
            subject: $params->subject,
            date: new \DateTimeImmutable('now'),
            from: [$params->from_email => $params->from_name],
            to: $params->to,
            htmlBody: $params->html_body,
        );

        /** @var array<array-key, string>|string $cc */
        is_array($cc) && !empty($cc) ? $email->withCC($cc) : '';
        /** @var array<array-key, string>|string $bcc */
        is_array($bcc) && !empty($bcc) ? $email->withBcc($bcc) : '';

        $email = $this->attachUploadedFiles($email, $attachFiles);

        $email_attachments_with_pdf_template = $email;
        foreach ($pdfPaths as $pdfPath) {
            $path_info_file_name = pathinfo($pdfPath, PATHINFO_FILENAME);
            $email_attachments_with_pdf_template = $email_attachments_with_pdf_template->withAttachments(
                File::fromPath(
                    FileHelper::normalizePath($pdfPath),
                    $path_info_file_name,
                    'application/pdf',
                ),
            );
        }
        // Ensure that the administrator exists in the userinv extension table. If the email is blank generate a flash
        // LooseEqualityComparison
        if (null !== $uiR && $uiR->repoUserInvUserIdcount(1) === 0) {
            $admin = new UserInv();
            $admin->setUserId(1);
            // Administrator's are given a type of 0, Guests eg. Accountant 1
            $admin->setType(0);
            $admin->setName('Administrator');
            $uiR->save($admin);
        }
        try {
            $this->mailer->send($email_attachments_with_pdf_template);
            $this->flashMessage('info', $this->translator->translate('email.successfully.sent'));
            return true;
        } catch (\Exception $e) {
            $this->flashMessage('warning', $this->translator->translate('email.not.sent.successfully')
                                            . "\n"
                                            . $this->translator->translate('email.exception')
                                            . "\n");
            $this->logger->error($e->getMessage());
        }
        return false;
    }

    private function normalizeEmailList(array|string|null $value): array|string|null
    {
        if (is_string($value) && strlen($value) > 4) {
            return strpos($value, ',') > 0 ? explode(',', $value) : explode(';', $value);
        }
        return $value;
    }

    private function maybeAddAdminBcc(array|string|null $bcc, ?UIR $uiR): array|string|null
    {
        if (null === $uiR
            // LooseEqualityComparison
            || $this->s->getSetting('bcc_mails_to_admin') !== '1'
            || $uiR->repoUserInvUserIdcount(1) === 0 // LooseEqualityComparison
        ) {
            return $bcc;
        }
        $user_inv = $uiR->repoUserInvUserIdquery(1) ?: null;
        $adminEmail = null !== $user_inv ? $user_inv->getUser()?->getEmail() : '';
        if (is_array($bcc) && $adminEmail !== '') {
            array_unshift($bcc, $adminEmail);
        }
        return $bcc;
    }

    private function attachUploadedFiles(Message $email, array $attachFiles): Message
    {
        /** @var array $attachFile */
        foreach ($attachFiles as $attachFile) {
            /**
             * @var array $file
             * @psalm-suppress MixedMethodCall
             */
            foreach ($attachFile as $file) {
                if ($file[0] instanceof UploadedFileInterface && $file[0]->getError() === UPLOAD_ERR_OK) {
                    /** @psalm-suppress MixedAssignment */
                    $email = $email->withAttachments(
                        File::fromContent(
                            (string) $file[0]->getStream(),
                            (string) $file[0]->getClientFilename(),
                            (string) $file[0]->getClientMediaType(),
                        ),
                    );
                }
            }
        }
        return $email;
    }

    /**
    * @param string $level
    * @param string $message
    * @return Flash|null
    * @psalm-suppress UnusedReturnValue
    */
    private function flashMessage(string $level, string $message): ?Flash
    {
        if (strlen($message) > 0) {
            $this->flash->add($level, $message, true);
            return $this->flash;
        }
        return null;
    }
}
