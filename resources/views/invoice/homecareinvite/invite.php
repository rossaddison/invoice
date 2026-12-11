<?php

declare(strict_types=1);

use Yiisoft\Html\Html as H;

/**
 * @var string $title
 * @var string $address
 * @var int $dwellingId
 * @var array<string, string> $values
 * @var list<int> $prices
 * @var array<string, string> $paymentOptions
 * @var App\Invoice\HomeCareInvitation\InvitationRefusal|null $refusal
 * @var string $csrf
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 */

$field = static fn (string $name, string $labelKey, string $type = 'text'): string => H::tag(
    'div',
    H::label(H::encode($translator->translate($labelKey)), $name)->addClass('form-label')
    . H::input($type, $name, $values[$name] ?? '', ['id' => $name, 'class' => 'form-control form-control-lg']),
    ['class' => 'mb-3'],
)->render();

echo H::tag('h1', H::encode($title), ['class' => 'h3 my-3']);
if (null !== $refusal) {
    echo H::tag('div', H::encode($translator->translate($refusal->translationKey())), ['class' => 'alert alert-danger']);
}
echo H::openTag('form', ['method' => 'post', 'action' => $urlGenerator->generate('homecareinvite/invite', ['dwelling_id' => $dwellingId])]);
echo H::hiddenInput('_csrf', $csrf);
echo $field('client_name', 'homecare.invite.client.name');
echo $field('client_surname', 'homecare.invite.client.surname');
echo $field('mobile', 'homecare.invite.mobile', 'tel');
echo $field('relative_name', 'homecare.invite.relative.name');
echo $field('relative_mobile', 'homecare.invite.relative.mobile', 'tel');
$options = '';
foreach ($prices as $price) {
    $options .= H::tag('option', H::encode((string) $price), ['value' => (string) $price, 'selected' => (string) $price === ($values['price'] ?? '')]);
}
echo H::tag('div', H::label(H::encode($translator->translate('homecare.invite.price')), 'price')->addClass('form-label')
    . H::tag('select', $options, ['id' => 'price', 'name' => 'price', 'class' => 'form-select form-select-lg']), ['class' => 'mb-3']);
$options = '';
foreach ($paymentOptions as $value => $key) {
    $options .= H::tag('option', H::encode($translator->translate($key)), ['value' => $value, 'selected' => $value === ($values['payment_option'] ?? '')]);
}
echo H::tag('div', H::label(H::encode($translator->translate('homecare.invite.payment')), 'payment_option')->addClass('form-label')
    . H::tag('select', $options, ['id' => 'payment_option', 'name' => 'payment_option', 'class' => 'form-select form-select-lg']), ['class' => 'mb-3']);
echo H::submitButton(H::encode($translator->translate('homecare.invite.create')), ['class' => 'btn btn-primary btn-lg']);
echo H::closeTag('form');
