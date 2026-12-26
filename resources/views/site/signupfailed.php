<?php

declare(strict_types=1);

use Yiisoft\Bootstrap5\Alert;
use Yiisoft\Bootstrap5\AlertVariant;

/**
 *
 * Related logic: see \src\ViewInjection\CommonViewInjection.php
 * @var array $signupfailed
 * @var bool $accountCreated
 * @var string|null $reasonKey
 * @var Yiisoft\Translator\TranslatorInterface $translator
 *
 * Related logic: see 'invoice.email.not.sent.successfully'
 */

// A known reason is explained on its own; without one the general message is kept.
$body = null !== $reasonKey
    ? $translator->translate($reasonKey)
    : (string) $signupfailed['emailNotSentSuccessfully']
        . ' config/common/params.php mailer senderEmail check'
        . "\n"
        . (string) $signupfailed['invoiceEmailException']
        . "\n";

echo Alert::widget()
        ->addClass('shadow')
        ->variant(AlertVariant::DANGER)
        ->body($body)
        ->dismissable(true)
        ->render();

if ($accountCreated) {
    echo Alert::widget()
            ->addClass('shadow')
            ->variant(AlertVariant::INFO)
            ->body(
                (string) $signupfailed['localhostUserCanLoginAfterAdminMakesActive'],
            )
            ->dismissable(true)
            ->render();
}
