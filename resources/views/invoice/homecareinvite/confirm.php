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
 * @var string $relativeName the relative's name, or '' when the invitation has none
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
    if ('' !== $relativeName) {
        // the customer decides whether the relative is sent copies: two buttons, each a complete answer
        echo H::tag('p', H::encode($translator->translate('homecare.invite.relative.question', ['name' => $relativeName])), ['class' => 'fs-5']);
        echo H::button(H::encode($translator->translate('homecare.invite.relative.yes')), ['type' => 'submit', 'name' => 'share_with_relative', 'value' => '1', 'class' => 'btn btn-success btn-lg py-4 px-5 fs-3 mb-3']);
        echo H::tag('br');
        echo H::button(H::encode($translator->translate('homecare.invite.relative.no')), ['type' => 'submit', 'name' => 'share_with_relative', 'value' => '0', 'class' => 'btn btn-outline-success btn-lg py-3 px-5 fs-4']);
    } else {
        echo H::submitButton(H::encode($translator->translate('homecare.invite.confirm.yes')), ['class' => 'btn btn-success btn-lg py-4 px-5 fs-3']);
    }
    echo H::closeTag('form');
}
echo H::closeTag('div');
