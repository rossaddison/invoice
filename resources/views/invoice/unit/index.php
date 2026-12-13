<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Unit\Unit;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Html\Html;
use Yiisoft\View\WebView;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\I;
use Yiisoft\Yii\DataView\GridView\Column\ActionButton;
use Yiisoft\Yii\DataView\GridView\Column\ActionColumn;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;

/**
 * @var App\Infrastructure\Persistence\Unit\Unit $unit
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var string $alert
 * @var string $csrf
 * @var OffsetPaginator $paginator
 * @var \Yiisoft\Router\CurrentRoute $currentRoute
 * @var \Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var \Yiisoft\Translator\TranslatorInterface $translator
 * @var WebView $this
 */

echo $s->getSetting('disable_flash_messages') == '0' ? $alert : '';

$toolbarReset =  new A()
    ->addAttributes(['type' => 'reset'])
    ->addClass('btn btn-danger me-1 ajax-loader')
    ->content( new I()->addClass('bi bi-bootstrap-reboot'))
    ->href($urlGenerator->generate($currentRoute->getName() ?? 'unit/index'))
    ->id('btn-reset')
    ->render();

$columns = [
    new DataColumn(
        property: 'unit_id',
        header: $translator->translate('id'),
        content: static fn (Unit $model) => Html::encode($model->reqId()),
    ),
    new DataColumn(
        property: 'unit_name',
        header: $translator->translate('unit.name'),
        content: static fn (Unit $model) => Html::encode($model->getUnitName()),
    ),
    new DataColumn(
        property: 'unit_name_plrl',
        header: $translator->translate('unit.name.plrl'),
        content: static fn (Unit $model) => Html::encode($model->getUnitNamePlrl()),
    ),

    new ActionColumn(
        before: Html::openTag('div', ['class' => 'btn-group', 'role' => 'group']),
        after: Html::closeTag('div'),
        buttons: [
        new ActionButton(
            content: '🔎',
            url: static function (Unit $model) use ($urlGenerator): string {
                return $urlGenerator->generate('unit/view', ['unit_id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('view'),
                'class' => 'btn btn-outline-primary btn-sm',
            ],
        ),
        new ActionButton(
            content: '✎',
            url: static function (Unit $model) use ($urlGenerator): string {
                return $urlGenerator->generate('unit/edit', ['unit_id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('edit'),
                'class' => 'btn btn-outline-warning btn-sm',
            ],
        ),
        new ActionButton(
            content: '❌',
            url: static function (Unit $model) use ($urlGenerator): string {
                return $urlGenerator->generate('unit/delete', ['unit_id' => $model->reqId()]);
            },
            attributes: [
                'title' => $translator->translate('delete'),
                'onclick' => "return confirm(" . "'" . $translator->translate('delete.record.warning') . "');",
            ],
        ),
    ]),
];

$gridSummary = $s->gridSummary(
    $paginator,
    $translator,
    (int) $s->getSetting('default_list_limit'),
    $translator->translate('units'),
    '',
);

$toolbarString =  new Form()->post($urlGenerator->generate('unit/index'))->csrf($csrf)->open()
    .  new A()
    ->href($urlGenerator->generate('unit/add'))
    ->addClass('btn btn-info')
    ->content('➕')
    ->render()
    .  new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render()
    .  new Form()->close();

// Without a URL creator the grid makes every page link "#page=N", which goes nowhere.
echo GridView::widget()
  ->urlCreator(new UrlCreator($urlGenerator))
->accessibility(true)
->bodyRowAttributes(['class' => 'align-middle'])
->tableAttributes(['class' => 'table table-striped text-center h-75','id' => 'table-unit'])
->columns(...$columns)
->dataReader($paginator)
->headerRowAttributes(['class' => 'card-header bg-info text-black'])
->header($translator->translate('unit'))
->id('w175-grid')
->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
->summaryTemplate($gridSummary)
->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
->noResultsText($translator->translate('no.records'))
->toolbar($toolbarString);
