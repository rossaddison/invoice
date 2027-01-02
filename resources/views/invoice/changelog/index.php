<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\ChangeLog\ChangeLog;
use App\Invoice\Asset\YiiDataViewNoInlineJsAsset;
use App\Widget\NoOpFilterFactory;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\I;
use Yiisoft\Yii\DataView\Filter\Widget\DropdownFilter;
use Yiisoft\Yii\DataView\Filter\Widget\TextInputFilter;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;
use Yiisoft\Yii\DataView\YiiRouter\UrlParameterProvider;

/**
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var Yiisoft\Assets\AssetManager $assetManager
 * @var Yiisoft\Data\Paginator\OffsetPaginator $paginator
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\FastRoute\UrlGenerator $urlGenerator
 * @var string $alert
 * @var array<int, string> $logins
 * @var list<string> $tables
 */

// DropdownFilter's change listener, without an inline handler (CSP)
$assetManager->register(YiiDataViewNoInlineJsAsset::class);
echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';

$route = 'changelog/index';
$guest = $translator->translate('change.log.guest');
$deleted = $translator->translate('change.log.deleted.user');
$all = $translator->translate('all');
$by = $translator->translate('filter.by') . ' ';

$people = ['' => $all];
foreach ($logins as $userId => $login) {
    $people[(string) $userId] = ($login === '' ? $deleted : $login)
        . ' #' . $userId;
}
$places = ['' => $all];
foreach ($tables as $table) {
    $places[$table] = $table;
}
$actions = ['' => $all];
foreach (['create', 'update', 'delete'] as $action) {
    $actions[$action] = $action;
}
$yesNo = [
    '' => $all,
    'yes' => $translator->translate('yes'),
    'no' => $translator->translate('no'),
];
/** @param array<array-key, string> $options */
$menu = static fn (string $label, array $options): DropdownFilter
    => DropdownFilter::widget()
        ->addAttributes(['aria-label' => $by . $label, 'class' => 'form-select'])
        ->optionsData($options)
        ->useInlineJs(false);
$text = static fn (string $label, string $hint = ''): TextInputFilter
    => TextInputFilter::widget()->addAttributes([
        'aria-label' => $by . $label,
        'placeholder' => $hint,
        'class' => 'form-control',
    ]);

$reset = new A()
    ->addClass('btn btn-danger m-2')
    ->content(new I()->addClass('bi bi-bootstrap-reboot'))
    ->href($urlGenerator->generate($route))
    ->render();
$toolbar = new Div()->addClass('d-flex justify-content-end')
    ->content($reset)->encode(false)->render();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (ChangeLog $row): string => (string) $row->reqId(),
        withSorting: false,
    ),
    new DataColumn(
        'filterWhen',
        header: $translator->translate('change.log.when'),
        content: static fn (ChangeLog $row): string
            => $row->getChangedAt()->format('d-M-Y H:i:s'),
        filter: $text(
            $translator->translate('change.log.when'),
            $translator->translate('change.log.when.hint'),
        ),
        filterFactory: new NoOpFilterFactory(),
        withSorting: false,
    ),
    new DataColumn(
        'filterUser',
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
        filter: $menu($translator->translate('change.log.who'), $people),
        filterFactory: new NoOpFilterFactory(),
        withSorting: false,
    ),
    new DataColumn(
        'filterAction',
        header: $translator->translate('change.log.action'),
        content: static fn (ChangeLog $row): string => $row->getAction(),
        filter: $menu($translator->translate('change.log.action'), $actions),
        filterFactory: new NoOpFilterFactory(),
        withSorting: false,
    ),
    new DataColumn(
        'filterTable',
        header: $translator->translate('change.log.table'),
        content: static fn (ChangeLog $row): string => $row->getEntityRole(),
        filter: $menu($translator->translate('change.log.table'), $places),
        filterFactory: new NoOpFilterFactory(),
        withSorting: false,
    ),
    new DataColumn(
        'filterRecord',
        header: $translator->translate('change.log.record'),
        content: static fn (ChangeLog $row): string => $row->getEntityId() ?? '?',
        filter: $text($translator->translate('change.log.record')),
        filterFactory: new NoOpFilterFactory(),
        withSorting: false,
    ),
    new DataColumn(
        'filterRoute',
        header: $translator->translate('change.log.route'),
        content: static fn (ChangeLog $row): string => $row->getRoute() ?? '',
        filter: $text($translator->translate('change.log.route')),
        filterFactory: new NoOpFilterFactory(),
        withSorting: false,
    ),
    new DataColumn(
        'filterChanges',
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
        filter: $text($translator->translate('change.log.changes')),
        filterFactory: new NoOpFilterFactory(),
        withSorting: false,
    ),
    new DataColumn(
        'filterReverted',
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
        filter: $menu($translator->translate('change.log.reverted'), $yesNo),
        filterFactory: new NoOpFilterFactory(),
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
    ->urlParameterProvider(new UrlParameterProvider($currentRoute))
    ->urlCreator(new UrlCreator($urlGenerator))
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
