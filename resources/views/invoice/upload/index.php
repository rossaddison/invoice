<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Upload\Upload;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\I;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;

/**
 * @var App\Infrastructure\Persistence\Upload\Upload $upload
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var OffsetPaginator $paginator
 * @var \Yiisoft\Translator\TranslatorInterface $translator
 * @var \Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var \Yiisoft\Router\CurrentRoute $currentRoute
 * @var string $alert
 * @var string $csrf
 */

echo $s->getSetting('disable_flash_messages') == '0' ? $alert : '';

$toolbarReset =  new A()
    ->addAttributes(['type' => 'reset'])
    ->addClass('btn btn-danger me-1 ajax-loader')
    ->content( new I()->addClass('bi bi-bootstrap-reboot'))
    ->href($urlGenerator->generate($currentRoute->getName() ?? 'upload/index'))
    ->id('btn-reset')
    ->render();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (Upload $model) => Html::encode($model->reqId()),
    ),
    new DataColumn(
        'client_id',
        header: $translator->translate('client'),
        content: static fn (Upload $model): string => Html::encode($model->getClient()?->getClientName() ?? ''),
    ),
    new DataColumn(
        'file_name_original',
        header: $translator->translate('upload.filename.original'),
        content: static fn (Upload $model): string => Html::encode($model->getFileNameOriginal()),
    ),
    new DataColumn(
        'file_name_new',
        header: $translator->translate('upload.filename.new'),
        content: static fn (Upload $model): string => Html::encode($model->getFileNameNew()),
    ),
    new DataColumn(
        'description',
        header: $translator->translate('upload.filename.description'),
        content: static fn (Upload $model): string => Html::encode($model->getDescription()),
    ),
    new DataColumn(
        header: $translator->translate('view'),
        content: static function (Upload $model) use ($urlGenerator): A {
            return Html::a(Html::tag('i', '', ['class' => 'bi-eye']), $urlGenerator->generate('upload/view', ['id' => $model->reqId()]), []);
        },
        encodeContent: false,
    ),
    new DataColumn(
        header: $translator->translate('edit'),
        content: static function (Upload $model) use ($urlGenerator): A {
            return Html::a(Html::tag('i', '', ['class' => 'bi-pencil-square']), $urlGenerator->generate('upload/edit', ['id' => $model->reqId()]), []);
        },
        encodeContent: false,
    ),
    new DataColumn(
        header: $translator->translate('delete'),
        content: static function (Upload $model) use ($translator, $urlGenerator): A {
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
                $urlGenerator->generate('upload/delete', ['id' => $model->reqId()]),
                [],
            );
        },
        encodeContent: false,
    ),
];

$gridSummary = $s->gridSummary(
    $paginator,
    $translator,
    (int) $s->getSetting('default_list_limit'),
    $translator->translate('upload.plural'),
    '',
);

$toolbarString =  new Form()->post($urlGenerator->generate('upload/index'))->csrf($csrf)->open()
    .  new A()
    ->href($urlGenerator->generate('upload/add'))
    ->addClass('btn btn-info')
    ->content('➕')
    ->render()
    .  new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render()
    .  new Form()->close();

// No URL creator: page links would be "#page=N".
echo GridView::widget()
    ->urlCreator(new UrlCreator($urlGenerator))
->accessibility(true)
->bodyRowAttributes(['class' => 'align-middle'])
->columns(...$columns)
->dataReader($paginator)
->headerRowAttributes(['class' => 'card-header bg-info text-black'])
->header($translator->translate('upload.index'))
->id('w4-grid')
->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
->summaryTemplate($gridSummary)
->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
->noResultsText($translator->translate('no.records'))
->tableAttributes(['class' => 'table table-striped text-center h-125','id' => 'table-upload'])
->toolbar($toolbarString);
