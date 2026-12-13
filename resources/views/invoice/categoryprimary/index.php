<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\CategoryPrimary\CategoryPrimary;
use Yiisoft\Html\Html;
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
 * @var App\Infrastructure\Persistence\CategoryPrimary\CategoryPrimary $categoryprimary
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var Yiisoft\Data\Paginator\OffsetPaginator $paginator
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var int $defaultPageSizeOffsetPaginator
 * @var string $alert
 * @var string $csrf
 */

echo $s->getSetting('disable_flash_messages') == '0' ? $alert : '';

$toolbarReset =  new A()
  ->addAttributes(['type' => 'reset'])
  ->addClass('btn btn-danger me-1 ajax-loader')
  ->content( new I()->addClass('bi bi-bootstrap-reboot'))
  ->href($urlGenerator->generate($currentRoute->getName() ?? 'categoryprimary/index'))
  ->id('btn-reset')
  ->render();

echo new Div();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (CategoryPrimary $model) => (string) $model->reqId(),
    ),
    new DataColumn(
        'name',
        header: $translator->translate('name'),
        content: static fn (CategoryPrimary $model) => Html::encode($model->getName() ?? ''),
    ),
    new DataColumn(
        'abbreviated_name_code',
        header: $translator->translate('category.primary.code'),
        content: static fn (CategoryPrimary $model) => Html::encode($model->getAbbreviatedNameCode() ?? ''),
    ),
    new DataColumn(
        'postcode',
        header: $translator->translate('category.primary.postcode'),
        content: static fn (CategoryPrimary $model) => Html::encode($model->getPostcode() ?? ''),
    ),
    new ActionColumn(buttons: [
        new ActionButton(
            content: '🔎',
            url: static function (CategoryPrimary $model) use ($urlGenerator): string {
                return $urlGenerator->generate('categoryprimary/view', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('view'),
            ],
        ),
        new ActionButton(
            content: '✎',
            url: static function (CategoryPrimary $model) use ($urlGenerator): string {
                return $urlGenerator->generate('categoryprimary/edit', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('edit'),
            ],
        ),
        new ActionButton(
            content: '❌',
            url: static function (CategoryPrimary $model) use ($urlGenerator): string {
                return $urlGenerator->generate('categoryprimary/delete', ['id' => $model->reqId()]);
            },
            attributes: [
                'title' => $translator->translate('delete'),
                'onclick' => "return confirm(" . "'" . $translator->translate('delete.record.warning') . "');",
            ],
        ),
    ]),
];

$toolbarString =  new Form()->post($urlGenerator->generate('categoryprimary/index'))->csrf($csrf)->open()
    .  new A()
        ->href($urlGenerator->generate('categoryprimary/add'))
        ->addClass('text-decoration-none')
        ->content('➕')
        ->render()
    .  new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render()
    .  new Form()->close();

$gridSummary = $s->gridSummary($paginator, $translator, (int) $s->getSetting('default.list.limit'), $translator->translate('plural'), '');

// Without a URL creator the grid makes every page link "#page=N", which goes nowhere.
echo GridView::widget()
  ->urlCreator(new UrlCreator($urlGenerator))
  ->accessibility(true)
  ->bodyRowAttributes(['class' => 'align-middle'])
  ->tableAttributes(['class' => 'table table-striped text-center', 'id' => 'table-categoryprimary'])
  ->columns(...$columns)
  ->dataReader($paginator)
  ->headerRowAttributes(['class' => 'card-header bg-info text-black'])
  ->header($translator->translate('category.primary'))
  ->id('w194-grid')
  ->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
  ->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
  ->summaryTemplate($gridSummary)
  ->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
  ->noResultsText($translator->translate('no.records'))
  ->toolbar($toolbarString);
