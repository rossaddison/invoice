<?php

declare(strict_types=1);

use App\Invoice\Family\FamilyLabel;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\Family\Family;
use App\Invoice\Asset\ReportAsset;
use App\Invoice\Helpers\GoogleMapsLink;
use App\Invoice\Helpers\RunRouteLegs;
use Yiisoft\Html\Html as H;

/**
 * The cleaning run's street order as a run sheet PDF, for the category (run) and area chosen on family/streetOrder.
 *
 * @var App\Invoice\Setting\SettingRepository $s
 * @var Yiisoft\Assets\AssetManager $assetManager
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\View\WebView $this
 * @var string $title
 * @psalm-var list<Family> $streets
 * @psalm-var array<int, list<Dwelling>> $dwellingsByStreet the active dwellings of each street id, in house-number order
 * @psalm-var array<array-key, string> $categories category (primary, a run) id => name
 * @var int $categoryId 0 = every category
 * @psalm-var array<array-key, string> $secondaries the area choices of the page
 * @var int $secondaryId 0 = every area
 * @psalm-var array<array-key, string> $allAreas every area (secondary category) id => name
 * @psalm-var list<array{url: string, first: int, last: int}> $routeLegs Google Maps routes of the chosen category
 */

$assetManager->register(ReportAsset::class);

$this->beginPage();
?>
<!DOCTYPE html>
<html lang="<?= $translator->translate('cldr'); ?>">
<head>
    <title><?= H::encode($title); ?></title>
</head>
<body>
<?php $this->beginBody(); ?>
<h3 class="report_title"><?= H::encode($title); ?></h3>
<p>
    <strong><?= H::encode($translator->translate('category.primary')); ?>:</strong>
    <?= H::encode($categoryId > 0 ? ($categories[$categoryId] ?? '') : $translator->translate('all')); ?>
    &nbsp;
    <strong><?= H::encode($translator->translate('category.secondary')); ?>:</strong>
    <?= H::encode($secondaryId > 0 ? ($allAreas[$secondaryId] ?? '') : $translator->translate('all')); ?>
</p>
<?php if ([] !== $routeLegs) { ?>
<p><strong><?= H::encode($translator->translate('street.order.route.legs')); ?>:</strong>
    <?php foreach ($routeLegs as $legNumber => $leg) { ?>
    <a href="<?= H::encode($leg['url']); ?>">🧭 <?= H::encode($translator->translate('street.order.route.leg')); ?> <?= $legNumber + 1; ?>/<?= count($routeLegs); ?> (<?= $leg['first']; ?>–<?= $leg['last']; ?>)</a>
    <?php } ?>
</p>
<?php } ?>
<table>
    <tr>
        <th>#</th>
        <th style="width:40%;"><?= H::encode(FamilyLabel::forSettings($translator, $s, 'family')); ?></th>
        <th><?= H::encode($translator->translate('dwelling.postcode')); ?></th>
        <th><?= H::encode($translator->translate('category.primary')); ?></th>
        <th><?= H::encode($translator->translate('category.secondary')); ?></th>
    </tr>
    <?php
    $position = 1;
    foreach ($streets as $street) { ?>
    <tr>
        <td><?= $position; ?></td>
        <td style="font-size:14px;font-weight:bold;"><?= H::encode($street->getFamilyName() ?? ''); ?></td>
        <td><?php
            // the postcode is a link that opens a Google Maps search for it (clickable in the PDF)
            $postcode = RunRouteLegs::formatPostcode($street->getPostcode());
            echo '' === $postcode
                ? ''
                : H::a($postcode, GoogleMapsLink::search($postcode), ['target' => '_blank', 'rel' => 'noopener noreferrer'])->render();
        ?></td>
        <td><?= H::encode($categories[$street->getCategoryPrimaryId() ?? $categoryId] ?? ''); ?></td>
        <td><?= H::encode($allAreas[$street->getCategorySecondaryId() ?? 0] ?? ''); ?></td>
    </tr>
    <?php
        // the street's active dwellings, in house-number order, each with its flat, water point, pull point and note
        $houses = [];
        foreach ($dwellingsByStreet[$street->reqId()] ?? [] as $dwelling) {
            $flat = $dwelling->getFlatUnit() ?? '';
            $note = $dwelling->getNote() ?? '';
            $houses[] = '<span style="white-space:nowrap;"><strong>' . H::encode($dwelling->getHouseNumberDisplay()) . '</strong>'
                . ('' !== $flat ? ' (' . H::encode($flat) . ')' : '')
                . ($dwelling->hasWaterPoint() ? ' 💧' : '')
                . ($dwelling->isPullPoint() ? ' 📍' : '')
                . ('' !== $note ? ' – ' . H::encode($note) : '')
                . '</span>';
        }
        if ([] !== $houses) { ?>
    <tr>
        <td></td>
        <td colspan="4"><?= implode('; ', $houses); ?></td>
    </tr>
    <?php }
        $position++;
    } ?>
</table>
<?php $this->endBody(); ?>
</body>
</html>
<?php $this->endPage(true);
