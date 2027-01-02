<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\ChangeLog\ChangeLog;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\I;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;

/**
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var Yiisoft\Data\Paginator\OffsetPaginator $paginator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\FastRoute\UrlGenerator $urlGenerator
 * @var string $alert
 * @var string $filterTable
 * @var int $filterUser
 * @var array<int, string> $logins
 */

echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';

$route = 'changelog/index';
$guest = $translator->translate('change.log.guest');
$deleted = $translator->translate('change.log.deleted.user');
$tableInput = Html::input('text', 'table', $filterTable, [
    'class' => 'form-control me-2',
    'placeholder' => $translator->translate('change.log.table'),
]);
$userValue = $filterUser > 0 ? (string) $filterUser : '';
$userInput = Html::input('number', 'user', $userValue, [
    'class' => 'form-control me-2',
    'min' => '1',
    'placeholder' => $translator->translate('change.log.user.id'),
]);
$apply = Html::submitButton(
    $translator->translate('filter.by'),
    ['class' => 'btn btn-primary me-1'],
);
$reset = new A()
    ->addClass('btn btn-danger')
    ->content(new I()->addClass('bi bi-bootstrap-reboot'))
    ->href($urlGenerator->generate($route))
    ->render();
$toolbar = new Form()->get($urlGenerator->generate($route))->open()
    . new Div()->addClass('d-flex m-3')
        ->content($tableInput . $userInput . $apply . $reset)
        ->encode(false)->render()
    . new Form()->close();

// the chosen table and user ride along in each page link (page 2 stays filtered)
$pageQuery = ($filterTable !== '' ? ['table' => $filterTable] : [])
    + ($filterUser > 0 ? ['user' => (string) $filterUser] : []);

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (ChangeLog $row): string => (string) $row->reqId(),
        withSorting: false,
    ),
    new DataColumn(
        'changed_at',
        header: $translator->translate('change.log.when'),
        content: static fn (ChangeLog $row): string
            => $row->getChangedAt()->format('d-M-Y H:i:s'),
        withSorting: false,
    ),
    new DataColumn(
        'user_id',
        header: $translator->translate('change.log.who'),
        content: static function (ChangeLog $row) use (
            $logins,
            $guest,
            $deleted,
        ): string {
            $id = $row->getUserId();
            if ($id === null) {
                return $guest;
            }
            $login = $logins[$id] ?? '';
            $name = $login === '' ? $deleted : $login;
            return $name . ' #' . $id;
        },
        withSorting: false,
    ),
    new DataColumn(
        'action',
        header: $translator->translate('change.log.action'),
        content: static fn (ChangeLog $row): string => $row->getAction(),
        withSorting: false,
    ),
    new DataColumn(
        'entity_role',
        header: $translator->translate('change.log.table'),
        content: static fn (ChangeLog $row): string
            => $row->getEntityRole() . ' #' . ($row->getEntityId() ?? '?'),
        withSorting: false,
    ),
    new DataColumn(
        'route',
        header: $translator->translate('change.log.route'),
        content: static fn (ChangeLog $row): string => $row->getRoute() ?? '',
        withSorting: false,
    ),
    new DataColumn(
        'changes',
        header: $translator->translate('change.log.changes'),
        encodeContent: false,
        content: static function (ChangeLog $row): string {
            /** @var array<string, array{old: bool|int|float|string|null,
             *     new: bool|int|float|string|null}> $changes */
            $changes = json_decode($row->getChanges() ?? '[]', true) ?: [];
            $lines = [];
            foreach ($changes as $field => $pair) {
                $lines[] = Html::encode($field) . ': '
                    . Html::encode(json_encode($pair['old'])) . ' → '
                    . Html::encode(json_encode($pair['new']));
            }
            return '<small>' . implode('<br>', $lines) . '</small>';
        },
        withSorting: false,
    ),
    new DataColumn(
        'reverted_at',
        header: $translator->translate('change.log.revert'),
        encodeContent: false,
        content: static function (ChangeLog $row) use (
            $translator,
            $urlGenerator,
        ): string {
            $at = $row->getRevertedAt();
            if ($at !== null) {
                $when = $at->format('d-M-Y H:i');
                $label = $translator->translate('change.log.reverted');
                return '<small>' . Html::encode($label . ' ' . $when) . '</small>';
            }
            if ($row->getAction() !== 'update') {
                return '';
            }
            return new A()->addClass('btn btn-sm btn-outline-danger')
                ->content($translator->translate('change.log.revert'))
                ->href($urlGenerator->generate(
                    'changelog/revertForm',
                    ['id' => (string) $row->reqId()],
                ))->render();
        },
        withSorting: false,
    ),
];
$summary = $s->gridSummary(
    $paginator,
    $translator,
    (int) $s->getSetting('default_list_limit'),
    $translator->translate('change.log'),
    '',
);

echo GridView::widget()
    ->urlCreator(new UrlCreator($urlGenerator))
    ->urlQueryParameters($pageQuery)
    ->accessibility(true)
    ->bodyRowAttributes(['class' => 'align-middle'])
    ->tableAttributes(['class' => 'table table-striped', 'id' => 'table-changelog'])
    ->columns(...$columns)
    ->dataReader($paginator)
    ->headerRowAttributes(['class' => 'card-header bg-info text-black'])
    ->header('📝')
    ->id('w10464-grid')
    ->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
    ->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
    ->summaryTemplate($summary)
    ->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
    ->noResultsText($translator->translate('no.records'))
    ->toolbar($toolbar);
