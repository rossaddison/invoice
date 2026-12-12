<?php

declare(strict_types=1);

use Yiisoft\Html\Html as H;

/**
 * Where Stripe returns a customer who paid from the invoice link: no login needed.
 * Related logic: see App\Invoice\PaymentInformation\PublicInvoicePayController::stripeDone
 *
 * @var string $heading
 * @var string $inv_url_key
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 */

echo H::openTag('div', ['class' => 'container text-center my-5']);
echo H::tag('h2', H::encode($heading));
echo H::tag('p', '');
echo H::a(
    H::encode($translator->translate('invoice')),
    $urlGenerator->generate('inv/publicUrlKey', ['url_key' => $inv_url_key]),
    ['class' => 'btn btn-primary'],
);
echo H::closeTag('div');
