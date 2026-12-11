<?php

declare(strict_types=1);

use Yiisoft\Html\Html as H;

/**
 * @var list<array{id: int, number: string, state: App\Invoice\HomeCareInvitation\HouseState}> $houses
 * @var string $title
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 */

echo H::tag('h1', H::encode($title), ['class' => 'h3 my-3']);
echo H::openTag('div', ['class' => 'd-grid gap-2']);
foreach ($houses as $house) {
    $label = $house['number'] . ' - ' . $translator->translate($house['state']->translationKey());
    if ($house['state']->canInvite()) {
        echo H::a(H::encode($label), $urlGenerator->generate('homecareinvite/invite', ['dwelling_id' => $house['id']]), ['class' => 'btn btn-outline-primary btn-lg']);
    } else {
        echo H::tag('span', H::encode($label), ['class' => 'btn btn-outline-secondary btn-lg disabled']);
    }
}
echo H::closeTag('div');
