<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\ProductImage\ProductImage;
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
    ->href($urlGenerator->generate($currentRoute->getName() ?? 'productimage/index'))
    ->id('btn-reset')
    ->render();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (ProductImage $model) => Html::encode($model->reqId()),
    ),
    new DataColumn(
        'product_id',
        header: $translator->translate('product'),
        content: static fn (ProductImage $model): string => Html::encode($model->getProduct()?->getProductName() ?? ''),
    ),
    new DataColumn(
        'file_name_original',
        header: $translator->translate('upload.filename.original'),
        content: static fn (ProductImage $model): string => Html::encode($model->getFileNameOriginal()),
    ),
    new DataColumn(
        'file_name_new',
        header: $translator->translate('upload.filename.new'),
        content: static fn (ProductImage $model): string => Html::encode($model->getFileNameNew()),
    ),
    new DataColumn(
        'description',
        header: $translator->translate('upload.filename.description'),
        content: static fn (ProductImage $model): string => Html::encode($model->getDescription()),
    ),
    new DataColumn(
        header: $translator->translate('view'),
        content: static function (ProductImage $model) use ($urlGenerator): string {
            return Html::a(Html::tag('i', '', ['class' => 'bi-eye']), $urlGenerator->generate('productimage/view', ['id' => $model->reqId()]), [])->render();
        },
    ),
    new DataColumn(
        header: $translator->translate('edit'),
        content: static function (ProductImage $model) use ($urlGenerator): string {
            return Html::a(Html::tag('i', '', ['class' => 'bi-pencil-square']), $urlGenerator->generate('productimage/edit', ['id' => $model->reqId()]), [])->render();
        },
    ),
    new DataColumn(
        header: $translator->translate('delete'),
        content: static function (ProductImage $model) use ($translator, $urlGenerator): A {
            return Html::a(
                Html::tag(
                    'button',
                    Html::tag('i', '', ['class' => 'bi-trash']),
                    [
                        'type' => 'submit',
                        'class' => 'dropdown-item',
                        'onclick' => "return confirm(" . "'" . $translator->translate('delete.record.warning') . "');",
                    ],
                ),
                $urlGenerator->generate('productimage/delete', ['id' => $model->reqId()]),
                [],
            );
        },
    ),
];

$gridSummary = $s->gridSummary(
    $paginator,
    $translator,
    (int) $s->getSetting('default_list_limit'),
    $translator->translate('product.image.plural'),
    '',
);

$toolbarString =  new Form()->post($urlGenerator->generate('upload/index'))->csrf($csrf)->open()
        .  new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render()
        .  new Form()->close();

// No URL creator: page links would be "#page=N".
echo GridView::widget()
    ->urlCreator(new UrlCreator($urlGenerator))
->accessibility(true)
->bodyRowAttributes(['class' => 'align-middle'])
->tableAttributes(['class' => 'table table-striped text-center h-125','id' => 'table-upload'])
->columns(...$columns)
->dataReader($paginator)
->headerRowAttributes(['class' => 'card-header bg-info text-black'])
->header('productimage.index')
->id('w44-grid')
->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
->summaryTemplate($gridSummary)
->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
->noResultsText($translator->translate('no.records'))
->toolbar($toolbarString);
