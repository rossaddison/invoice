<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\ProductProperty\ProductProperty;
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
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var string $alert
 * @var string $csrf
 */

echo $s->getSetting('disable_flash_messages') == '0' ? $alert : '';

$toolbarReset =  new A()
  ->addAttributes(['type' => 'reset'])
  ->addClass('btn btn-danger me-1 ajax-loader')
  ->content( new I()->addClass('bi bi-bootstrap-reboot'))
  ->href($urlGenerator->generate($currentRoute->getName() ?? 'productproperty/index '))
  ->id('btn-reset')
  ->render();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static function (ProductProperty $model): string {
            return (string) $model->reqId();
        },
    ),
    new DataColumn(
        'name',
        header: $translator->translate('product.property.name'),
        content: static fn (ProductProperty $model) => Html::encode($model->getName()),
    ),
    new DataColumn(
        'value',
        header: $translator->translate('product.property.value'),
        content: static fn (ProductProperty $model) => Html::encode($model->getValue()),
    ),
    new DataColumn(
        header: $translator->translate('view'),
        content: static function (ProductProperty $model) use ($urlGenerator): A {
            return Html::a(Html::tag('i', '', ['class' => 'bi-eye']), $urlGenerator->generate('productproperty/view', ['id' => $model->reqId()]), []);
        },
    ),
    new DataColumn(
        header: $translator->translate('edit'),
        content: static function (ProductProperty $model) use ($urlGenerator): A {
            return Html::a(Html::tag('i', '', ['class' => 'bi bi-pencil']), $urlGenerator->generate('productproperty/edit', ['id' => $model->reqId()]), []);
        },
    ),
    new DataColumn(
        header: $translator->translate('delete'),
        content: static function (ProductProperty $model) use ($translator, $urlGenerator): A {
            return Html::a(
                Html::tag(
                    'button',
                    Html::tag('i', '', ['class' => 'bi-trash']),
                    [
                        'type' => 'submit',
                        'class' => 'dropdown-item',
                        'onclick' => "return confirm("
                        . "'"
                        . $translator->translate('delete.record.warning')
                        . "');",
                    ],
                ),
                $urlGenerator->generate('productproperty/delete',
                        ['id' => $model->reqId()]),
                [],
            );
        },
    ),
];

$gridSummary = $s->gridSummary(
    $paginator,
    $translator,
    (int) $s->getSetting('default_list_limit'),
    $translator->translate('product.property'),
    '',
);

$toolbarString =  new Form()->post($urlGenerator->generate('productproperty/index'))->csrf($csrf)->open()
        .  new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render()
        .  new Form()->close();

// Without a URL creator the grid makes every page link "#page=N", which goes nowhere.
echo GridView::widget()
  ->urlCreator(new UrlCreator($urlGenerator))
->accessibility(true)
->bodyRowAttributes(['class' => 'align-middle'])
->tableAttributes(['class' => 'table table-striped text-center h-99999999999999999', 'id' => 'table-productproperty'])
->columns(...$columns)
->dataReader($paginator)
->headerRowAttributes(['class' => 'card-header bg-info text-black'])
->header($translator->translate('product.property'))
->id('w28-grid')
->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
->summaryTemplate($gridSummary)
->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
->noResultsText($translator->translate('no.records'))
->toolbar($toolbarString);
