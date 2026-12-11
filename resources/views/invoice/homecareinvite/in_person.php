<?php

declare(strict_types=1);

use App\Invoice\HomeCareInvitation\ConfirmOutcome;
use Yiisoft\Html\Html as H;

/**
 * Shown on the cleaner's phone, handed to the customer.
 *
 * @var App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation $invitation
 * @var string $address
 * @var ConfirmOutcome|null $outcome
 * @var string $title
 * @var string $csrf
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 */

echo H::openTag('div', ['class' => 'text-center my-4']);
echo H::tag('p', H::encode($address), ['class' => 'display-6']);
if (null !== $outcome) {
    echo H::tag('p', H::encode($translator->translate($outcome->translationKey())), ['class' => 'fs-4']);
    echo H::a(H::encode($translator->translate('homecare.invite.title')), $urlGenerator->generate('homecareinvite/index'), ['class' => 'btn btn-primary btn-lg']);
} else {
    echo H::tag('p', H::encode($translator->translate('homecare.invite.confirm.question')), ['class' => 'fs-4']);
    echo H::openTag('form', ['method' => 'post', 'action' => $urlGenerator->generate('homecareinvite/inPerson', ['id' => $invitation->reqId()])]);
    echo H::hiddenInput('_csrf', $csrf);
    echo H::submitButton(H::encode($translator->translate('homecare.invite.confirm.yes')), ['class' => 'btn btn-success btn-lg py-4 px-5 fs-3']);
    echo H::closeTag('form');
}
echo H::closeTag('div');
