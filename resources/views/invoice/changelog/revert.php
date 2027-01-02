<?php

declare(strict_types=1);

use App\Invoice\ChangeLog\ChangeRevertPlan;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Form;

/**
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\FastRoute\UrlGenerator $urlGenerator
 * @var string $csrf
 * @var int $id
 * @var ChangeRevertPlan $plan
 */

$show = static fn (bool|int|float|string|null $value): string
    => Html::encode((string) json_encode($value));
$rows = '';
foreach ($plan->fields as $field => $values) {
    $rows .= '<tr><td>' . Html::encode($field) . '</td><td>'
        . $show($values['current']) . '</td><td>'
        . $show($values['old']) . '</td></tr>';
}
$back = new A()->addClass('btn btn-secondary')
    ->content($translator->translate('back'))
    ->href($urlGenerator->generate('changelog/index'))->render();
$refusal = $plan->refusal;
$action = $refusal === null
    ? new Form()->post($urlGenerator->generate('changelog/revert', ['id' => $id]))
        ->csrf($csrf)->open()
        . Html::submitButton(
            $translator->translate('change.log.revert.confirm'),
            ['class' => 'btn btn-danger me-2'],
        )
        . $back . new Form()->close()
    : '<div class="alert alert-warning">'
        . Html::encode($translator->translate($refusal->messageKey()))
        . '</div>' . $back;
$title = Html::encode($translator->translate('change.log.revert.title'));
$head = [];
$keys = ['field' => 'field', 'now' => 'revert.now', 'to' => 'revert.to'];
foreach ($keys as $k => $key) {
    $head[$k] = Html::encode($translator->translate('change.log.' . $key));
}
?>
<div class="container my-4">
    <h1 class="h4"><?= $title ?></h1>
    <p><?= Html::encode($plan->role . ' #' . $plan->entityId) ?></p>
    <table class="table table-sm">
        <thead><tr>
            <th><?= $head['field'] ?></th>
            <th><?= $head['now'] ?></th>
            <th><?= $head['to'] ?></th>
        </tr></thead>
        <tbody><?= $rows ?></tbody>
    </table>
    <?= $action ?>
</div>
