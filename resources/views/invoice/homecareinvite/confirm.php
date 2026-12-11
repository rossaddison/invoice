<?php

declare(strict_types=1);

use App\Invoice\HomeCareInvitation\ConfirmOutcome;
use Yiisoft\Html\Html as H;

/**
 * The customer's page: the house and one big button.
 *
 * @var string $address
 * @var ConfirmOutcome|null $outcome
 * @var string $title
 * @var string $csrf
 * @var Yiisoft\Translator\TranslatorInterface $translator
 */

echo H::openTag('div', ['class' => 'container text-center my-5']);
echo H::tag('p', H::encode($address), ['class' => 'display-6']);
if (null !== $outcome) {
    echo H::tag('p', H::encode($translator->translate($outcome->translationKey())), ['class' => 'fs-4']);
} else {
    echo H::tag('p', H::encode($translator->translate('homecare.invite.confirm.question')), ['class' => 'fs-4']);
    echo H::openTag('form', ['method' => 'post']);
    echo H::hiddenInput('_csrf', $csrf);
    echo H::submitButton(H::encode($translator->translate('homecare.invite.confirm.yes')), ['class' => 'btn btn-success btn-lg py-4 px-5 fs-3']);
    echo H::closeTag('form');
}
echo H::closeTag('div');
