<?php

declare(strict_types=1);

use App\Invoice\Peppol\PeppolReadiness;
use App\Invoice\Peppol\PeppolReadinessItem;
use Yiisoft\Html\Html as H;

/**
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var int $invId
 * @var list<PeppolReadinessItem> $items
 */

$problems = PeppolReadiness::problems($items);
?>
<div class="container">
    <h2><?= H::encode($translator->translate('peppol.readiness')) ?></h2>
    <p><?= H::encode($translator->translate('peppol.readiness.intro')) ?></p>
    <?php if ($problems === 0) { ?>
        <div class="alert alert-success">
            <?= H::encode($translator->translate('peppol.readiness.ok')) ?>
        </div>
    <?php } else { ?>
        <div class="alert alert-warning">
            <?= H::encode($translator->translate(
                'peppol.readiness.problems',
                ['count' => $problems],
            )) ?>
        </div>
    <?php } ?>
    <ul class="list-group mb-3">
        <?php foreach ($items as $item) { ?>
            <li class="list-group-item d-flex justify-content-between">
                <span>
                    <?= $item->ok ? '✅' : '❌' ?>
                    <?= H::encode($translator->translate($item->labelKey)) ?>
                    <?php if ($item->detail !== null) { ?>
                        <em>(<?= H::encode($item->detail) ?>)</em>
                    <?php } ?>
                </span>
                <?php if (!$item->ok && $item->route !== null) { ?>
                    <a class="btn btn-sm btn-outline-primary"
                       href="<?= H::encode($urlGenerator->generate(
                           $item->route,
                           $item->routeParams,
                           [],
                           $item->fragment,
                       )) ?>">
                        <?= H::encode($translator->translate(
                            'peppol.readiness.fix',
                        )) ?>
                    </a>
                <?php } ?>
            </li>
        <?php } ?>
    </ul>
    <a class="btn btn-secondary"
       href="<?= H::encode($urlGenerator->generate(
           'inv/view',
           ['id' => $invId],
       )) ?>">
        <?= H::encode($translator->translate('back')) ?>
    </a>
</div>
