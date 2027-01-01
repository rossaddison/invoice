<?php

declare(strict_types=1);

use Yiisoft\Html\Html as H;

/**
 * Opened from the Peppol menu (steps 1.1.3 and 1.1.5 of Storecove's
 * getting-started guide). Each step is a POST form with the CSRF token, so
 * the calls to Storecove only run when a button is pressed here, never on
 * a link.
 *
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface   $urlGenerator
 * @var string                                 $csrf
 */

$steps = [
    'peppol.store.cove.1.1.3' => 'invoice/storeCoveCallApi',
    'peppol.store.cove.1.1.4' => 'invoice/storeCoveSendTestJsonInvoice',
];

echo H::openTag('div', ['class' => 'container my-4']);
echo H::tag(
    'h1',
    $translator->translate('store.cove.onboarding.title'),
    ['class' => 'h3'],
);
echo H::tag(
    'div',
    $translator->translate('store.cove.onboarding.sandbox.warning'),
    ['class' => 'alert alert-warning', 'role' => 'alert'],
);
foreach ($steps as $labelKey => $route) {
    echo H::openTag('form', [
        'method' => 'post',
        'action' => $urlGenerator->generate($route),
        'class' => 'mb-3',
    ]);
    echo H::input('hidden', '_csrf', $csrf);
    echo H::tag(
        'button',
        $translator->translate($labelKey),
        ['type' => 'submit', 'class' => 'btn btn-warning btn-lg'],
    );
    echo H::closeTag('form');
}
echo H::closeTag('div');
