<?php

declare(strict_types=1);

use Yiisoft\Html\Html;

/**
 * Public Peppol Schematron status page, in the manner of site/gateway-status.php:
 * the release this install validates against, and the latest published.
 *
 * @var array{release: string|null, last_update: string|null} $bundled
 * @var array{release: string, published: string, url: string, checked: int}|null $latest
 * @var string $state current|behind|unknown
 * @var Yiisoft\Translator\TranslatorInterface $translator
 */

$badge = match ($state) {
    'current' => ['bg-success', $translator->translate('schematron.status.current')],
    'behind' => ['bg-warning text-dark', $translator->translate('schematron.status.behind')],
    default => ['bg-secondary', $translator->translate('schematron.status.unknown')],
};
?>
<div class="container py-4">
    <?= Html::tag('h1', $translator->translate('schematron.status.title'),
        ['class' => 'h3 fw-bold mb-2'])->render(); ?>
    <?= Html::tag('p', $translator->translate('schematron.status.intro'),
        ['class' => 'lead mb-4'])->render(); ?>
    <?= Html::tag('span', $badge[1], ['class' => 'badge fs-6 mb-4 ' . $badge[0]])->render(); ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th><?= Html::encode($translator->translate('schematron.status.source')) ?></th>
                    <th><?= Html::encode($translator->translate('schematron.status.release')) ?></th>
                    <th><?= Html::encode($translator->translate('schematron.status.date')) ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= Html::encode($translator->translate('schematron.status.installed')) ?></td>
                    <td><?= Html::encode($bundled['release'] ?? '—') ?></td>
                    <td><?= Html::encode($bundled['last_update'] ?? '—') ?></td>
                </tr>
                <tr>
                    <td><?= Html::encode($translator->translate('schematron.status.published')) ?></td>
                    <td>
                        <?= $latest === null
                            ? '—'
                            : Html::a(
                                Html::encode($latest['release']),
                                $latest['url'],
                            )->render() ?>
                    </td>
                    <td><?= Html::encode($latest['published'] ?? '—') ?></td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php if ($latest !== null) { ?>
        <?= Html::tag('p', $translator->translate(
            'schematron.status.checked',
            ['date' => date('Y-m-d H:i', $latest['checked'])],
        ), ['class' => 'small text-muted'])->render(); ?>
    <?php } ?>
</div>
