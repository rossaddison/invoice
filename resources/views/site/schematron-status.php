<?php

declare(strict_types=1);

use Yiisoft\Html\Html;

/**
 * Public Peppol Schematron status page, in the manner of
 * site/gateway-status.php: the release this install validates against, and
 * the latest one published.
 *
 * @var array{release: string|null, last_update: string|null} $bundled
 * @var array{
 *     release: string,
 *     published: string,
 *     url: string,
 *     checked: int,
 * }|null $latest
 * @var string $state current|behind|unknown
 * @var Yiisoft\Translator\TranslatorInterface $translator
 */

$t = static fn (string $key, array $params = []): string
    => $translator->translate($key, $params);
$badge = match ($state) {
    'current' => ['bg-success', $t('schematron.status.current')],
    'behind' => ['bg-warning text-dark', $t('schematron.status.behind')],
    default => ['bg-secondary', $t('schematron.status.unknown')],
};
?>
<div class="container py-4">
    <?= Html::tag(
        'h1',
        $t('schematron.status.title'),
        ['class' => 'h3 fw-bold mb-2'],
    )->render(); ?>
    <?= Html::tag(
        'p',
        $t('schematron.status.intro'),
        ['class' => 'lead mb-4'],
    )->render(); ?>
    <?= Html::tag(
        'span',
        $badge[1],
        ['class' => 'badge fs-6 mb-4 ' . $badge[0]],
    )->render(); ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th><?= Html::encode($t('schematron.status.source')) ?></th>
                    <th><?= Html::encode($t('schematron.status.release')) ?></th>
                    <th><?= Html::encode($t('schematron.status.date')) ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <?= Html::encode($t('schematron.status.installed')) ?>
                    </td>
                    <td><?= Html::encode($bundled['release'] ?? '—') ?></td>
                    <td><?= Html::encode($bundled['last_update'] ?? '—') ?></td>
                </tr>
                <tr>
                    <td>
                        <?= Html::encode($t('schematron.status.published')) ?>
                    </td>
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
        <?= Html::tag(
            'p',
            $t(
                'schematron.status.checked',
                ['date' => date('Y-m-d H:i', $latest['checked'])],
            ),
            ['class' => 'small text-muted'],
        )->render(); ?>
    <?php } else { ?>
        <?= Html::tag(
            'p',
            $t('schematron.status.not.checked'),
            ['class' => 'small text-muted'],
        )->render(); ?>
    <?php } ?>
</div>
