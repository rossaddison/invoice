<?php

declare(strict_types=1);

use Yiisoft\Html\Html as H;

/**
 * @var array<array-key, string> $streets
 * @var string $title
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 */

echo H::tag('h1', H::encode($title), ['class' => 'h3 my-3']);
echo H::openTag('div', ['class' => 'd-grid gap-2']);
foreach ($streets as $familyId => $name) {
    echo H::a(
        H::encode($name),
        $urlGenerator->generate('homecareinvite/houses', ['family_id' => (int) $familyId]),
        ['class' => 'btn btn-outline-primary btn-lg'],
    );
}
echo H::closeTag('div');
