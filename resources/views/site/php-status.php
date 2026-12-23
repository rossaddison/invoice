<?php

declare(strict_types=1);

use App\Invoice\Php\PhpStatus;
use Yiisoft\Html\Html;

/**
 * Public PHP status page, in the manner of site/schematron-status.php: the
 * PHP this install runs on, whether that PHP still receives fixes, and the
 * extensions the application needs.
 *
 * @var array{
 *     installed: string,
 *     minimum: string,
 *     verdict: string,
 *     branch: string,
 *     latest_patch: string|null,
 *     newest_branch: string|null,
 *     security_end: string|null,
 *     active_end: string|null,
 *     checked: int|null,
 *     extensions: list<array{name: string, loaded: bool, required: bool}>,
 *     missing: list<string>,
 * } $advice
 * @var Yiisoft\Translator\TranslatorInterface $translator
 */

$t = static fn (string $key, array $params = []): string
    => $translator->translate($key, $params);
$verdict = $advice['verdict'];
$badgeClass = match ($verdict) {
    PhpStatus::CURRENT => 'bg-success',
    PhpStatus::PATCH, PhpStatus::SECURITY_ONLY => 'bg-warning text-dark',
    PhpStatus::END_OF_LIFE, PhpStatus::BELOW_MINIMUM => 'bg-danger',
    default => 'bg-secondary',
};
$dash = '—';
$facts = [
    'php.status.installed' => $advice['installed'],
    'php.status.required' => '>= ' . $advice['minimum'],
    'php.status.latest.patch' => $advice['latest_patch'] ?? $dash,
    'php.status.newest.branch' => $advice['newest_branch'] ?? $dash,
    'php.status.active.end' => $advice['active_end'] ?? $dash,
    'php.status.security.end' => $advice['security_end'] ?? $dash,
];
?>
<div class="container py-4">
    <?= Html::tag(
        'h1',
        $t('php.status.title'),
        ['class' => 'h3 fw-bold mb-2'],
    )->render(); ?>
    <?= Html::tag(
        'p',
        $t('php.status.intro'),
        ['class' => 'lead mb-3'],
    )->render(); ?>
    <?= Html::tag(
        'span',
        $t('php.status.verdict.' . $verdict),
        ['class' => 'badge fs-6 mb-2 ' . $badgeClass],
    )->render(); ?>
    <?= Html::tag(
        'p',
        $t('php.status.verdict.' . $verdict . '.help'),
        ['class' => 'mb-4'],
    )->render(); ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <tbody>
                <?php foreach ($facts as $key => $value) { ?>
                    <tr>
                        <th scope="row"><?= Html::encode($t($key)) ?></th>
                        <td><?= Html::encode($value) ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <?= Html::tag(
        'p',
        $advice['checked'] === null
            ? $t('php.status.not.checked')
            : $t(
                'php.status.checked',
                ['date' => date('Y-m-d H:i', $advice['checked'])],
            ),
        ['class' => 'small text-muted'],
    )->render(); ?>
    <?= Html::tag(
        'h2',
        $t('php.status.extensions'),
        ['class' => 'h4 fw-bold mt-4 mb-2'],
    )->render(); ?>
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead class="table-dark">
                <tr>
                    <th><?= Html::encode($t('php.status.extension')) ?></th>
                    <th><?= Html::encode($t('php.status.extension.state')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($advice['extensions'] as $row) { ?>
                    <?php
                    $state = $row['loaded']
                        ? $t('php.status.extension.loaded')
                        : ($row['required']
                            ? $t('php.status.extension.missing')
                            : $t('php.status.extension.optional'));
                    $class = $row['loaded']
                        ? 'text-success'
                        : ($row['required'] ? 'text-danger fw-bold' : 'text-muted');
                    ?>
                    <tr>
                        <td><?= Html::encode($row['name']) ?></td>
                        <?= Html::tag(
                            'td',
                            $state,
                            ['class' => $class],
                        )->render(); ?>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <?= Html::tag(
        'p',
        $t('php.status.guide'),
        ['class' => 'mt-3'],
    )->render(); ?>
</div>
