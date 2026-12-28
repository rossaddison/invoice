<?php

declare(strict_types=1);

use App\Invoice\Family\FamilyLabel;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\Form;

/**
 * The page after the Dwelling Generator: link each dwelling to a client. One dwelling per client and one client per
 * dwelling, so only clients that hold no dwelling are offered, and a dwelling that is already held shows its client.
 *
 * @var App\Invoice\Setting\SettingRepository $s
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var string $alert
 * @var string $csrf
 * @var list<array{id: int, familyId: ?int, street: string, number: string, sort: array, heldBy: ?string}> $rows
 * @var array<int, string> $clients client id => label, A to Z
 * @var array<string, string> $actionUrl the query string that names the dwellings (dwelling_ids)
 */

// LooseEqualityComparison
echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';

$free = array_filter($rows, static fn (array $row): bool => null === $row['heldBy']);
?>
<div class="container-fluid py-3">
    <div class="card border border-dark shadow-2-strong rounded-3">
        <div class="card-header">
            <h1 class="fw-normal h3 text-center"><?= Html::encode($translator->translate('dwelling.link.clients')); ?></h1>
        </div>
        <div class="card-body">
            <p class="text-muted"><?= Html::encode($translator->translate('dwelling.link.clients.help')); ?></p>
            <?= (new Form())
                ->post($urlGenerator->generate('dwelling/linkClients', [], $actionUrl))
                ->csrf($csrf)
                ->id('LinkDwellingsForm')
                ->open() ?>
            <table class="table table-striped align-middle" id="table-link-dwellings">
                <thead>
                    <tr>
                        <th><?= Html::encode(FamilyLabel::forSettings($translator, $s, 'family')); ?></th>
                        <th><?= Html::encode($translator->translate('dwelling')); ?></th>
                        <th><?= Html::encode($translator->translate('client')); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row) : ?>
                    <?php
                    $dwellingUrl = $urlGenerator->generate(
                        'dwelling/edit',
                        ['id' => $row['id']],
                    );
                    $familyId = $row['familyId'];
                    ?>
                    <tr>
                        <td>
                        <?php if (null !== $familyId) : ?>
                            <?= Html::a(
                                Html::encode($row['street']),
                                $urlGenerator->generate(
                                    'family/edit',
                                    ['id' => $familyId],
                                ),
                            )->encode(false) ?>
                        <?php else : ?>
                            <?= Html::encode($row['street']); ?>
                        <?php endif; ?>
                        </td>
                        <td>
                            <?= Html::a(
                                Html::encode($row['number']),
                                $dwellingUrl,
                            )->encode(false) ?>
                        </td>
                        <td>
                        <?php if (null !== $row['heldBy']) : ?>
                            <?= Html::encode(sprintf($translator->translate('dwelling.link.held.by'), $row['heldBy'])); ?>
                        <?php else : ?>
                            <?= Html::select('client_for[' . $row['id'] . ']')
                                ->optionsData(['' => $translator->translate('dwelling.link.no.client')] + $clients)
                                ->addClass('form-select')
                                ->addAttributes(['aria-label' => $row['street'] . ' ' . $row['number']])
                                ->render() ?>
                        <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="d-flex justify-content-between">
                <a class="btn btn-secondary" href="<?= Html::encode($urlGenerator->generate('family/index')); ?>">
                    <?= Html::encode($translator->translate('dwelling.link.back.to.families')); ?>
                </a>
                <?php if ([] !== $free) : ?>
                    <button type="submit" class="btn btn-success"><?= Html::encode($translator->translate('save')); ?></button>
                <?php endif; ?>
            </div>
            <?= (new Form())->close() ?>
        </div>
    </div>
</div>
