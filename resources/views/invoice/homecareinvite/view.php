<?php

declare(strict_types=1);

use Yiisoft\Html\Html as H;

/**
 * @var App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation $invitation
 * @var string $address
 * @var string $status
 * @var bool $isOpen
 * @var string $link the confirm link, only on the screen that made or renewed it
 * @var string $title
 * @var string $alert
 * @var bool $canWhatsApp
 * @var bool $canSms
 * @var bool $canSendInvoice
 * @var bool $copyDue
 * @var string $csrf
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 */

$id = $invitation->reqId();
$post = static fn (string $route, string $labelKey, string $class): string => H::openTag('form', ['method' => 'post', 'action' => $urlGenerator->generate($route, ['id' => $id]), 'class' => 'd-inline'])
    . H::hiddenInput('_csrf', $csrf)
    . H::submitButton(H::encode($translator->translate($labelKey)), ['class' => $class])
    . H::closeTag('form');

echo $alert;
echo H::tag('h1', H::encode($title), ['class' => 'h3 my-3']);
echo H::tag('p', H::encode($address . ' - ' . $invitation->getClientName() . ' ' . $invitation->getClientSurname()), ['class' => 'fs-5']);
echo H::tag('p', H::encode($translator->translate($status)), ['class' => 'fw-bold']);
if ($invitation->hasRelative()) {
    $relativeKey = !$invitation->isConfirmed() ? 'homecare.invite.relative.pending'
        : ($invitation->sharesWithRelative() ? 'homecare.invite.relative.shared' : 'homecare.invite.relative.not.shared');
    echo H::tag('p', H::encode($invitation->getRelativeName() . ': ' . $translator->translate($relativeKey)));
}
if ($isOpen) {
    if ('' !== $link) {
        echo H::tag('p', H::encode($translator->translate('homecare.invite.link.once')));
        echo H::input('text', 'link', $link, ['class' => 'form-control mb-3', 'readonly' => true, 'onfocus' => 'this.select()']);
    }
    $sent = $invitation->getDateWhatsAppSent();
    if (null !== $sent) {
        echo H::tag('p', H::encode($translator->translate('homecare.invite.whatsapp.sent.at') . ' ' . $sent->format('d M Y H:i')));
    }
    $smsSent = $invitation->getDateSmsSent();
    if (null !== $smsSent) {
        echo H::tag('p', H::encode($translator->translate('homecare.invite.sms.sent.at') . ' ' . $smsSent->format('d M Y H:i')));
    }
    if ($canSms) {
        echo $post('homecareinvite/sendSms', 'homecare.invite.sms.send', 'btn btn-outline-success btn-lg me-2');
    }
    if ($canWhatsApp) {
        echo $post('homecareinvite/send', 'homecare.invite.whatsapp.send', 'btn btn-success btn-lg me-2');
    }
    echo H::a(
        H::encode($translator->translate('homecare.invite.in.person')),
        $urlGenerator->generate('homecareinvite/inPerson', ['id' => $id]),
        ['class' => 'btn btn-success btn-lg me-2'],
    );
    echo $post('homecareinvite/renew', 'homecare.invite.renew', 'btn btn-outline-secondary me-2');
    echo $post('homecareinvite/cancel', 'homecare.invite.cancel', 'btn btn-outline-danger');
} elseif ($invitation->isConfirmed()) {
    $invId = $invitation->getInvId();
    if (null !== $invId) {
        echo H::tag('p', H::a(
            H::encode($translator->translate('homecare.invite.invoice.open')),
            $urlGenerator->generate('inv/view', ['id' => $invId]),
        ), ['class' => 'fs-5']);
        $invoiceSent = $invitation->getDateInvoiceSent();
        if (null !== $invoiceSent) {
            echo H::tag('p', H::encode($translator->translate('homecare.invite.invoice.sent.at') . ' ' . $invoiceSent->format('d M Y H:i')));
        }
        $copySent = $invitation->getDateRelativeCopySent();
        if (null !== $copySent) {
            echo H::tag('p', H::encode($translator->translate('homecare.invite.invoice.copy.sent.at') . ' ' . $copySent->format('d M Y H:i')));
        }
        if ($canSendInvoice) {
            echo $post('homecareinvite/sendInvoice', $copyDue ? 'homecare.invite.invoice.send.with.copy' : 'homecare.invite.invoice.send', 'btn btn-success btn-lg');
        }
    } else {
        echo H::tag('p', H::encode($translator->translate('homecare.invite.invoice.missing')), ['class' => 'text-danger']);
        echo $post('homecareinvite/retryInvoice', 'homecare.invite.invoice.raise', 'btn btn-primary');
    }
} else {
    echo $post('homecareinvite/renew', 'homecare.invite.renew', 'btn btn-outline-secondary');
}
