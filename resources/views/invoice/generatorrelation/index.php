<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\GentorRelation\GentorRelation;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\I;
use  Yiisoft\Yii\DataView\GridView\Column\ActionButton;
use  Yiisoft\Yii\DataView\GridView\Column\ActionColumn;
use  Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;

/**
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Data\Paginator\OffsetPaginator $paginator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var string $alert
 * @var string $csrf
 */

echo $s->getSetting('disable_flash_messages') == '0' ? $alert : '';

$toolbarReset =  new A()
    ->addAttributes(['type' => 'reset'])
    ->addClass('btn btn-danger me-1 ajax-loader')
    ->content( new I()->addClass('bi bi-bootstrap-reboot'))
    ->href($urlGenerator->generate($currentRoute->getName() ?? 'gentorrelation/index'))
    ->id('btn-reset')
    ->render();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn(GentorRelation $model) => Html::encode($model->reqRelationId()),
    ),
    new DataColumn(
        'lowercasename',
        header: $translator->translate('generator.relation.form.lowercase.name'),
        content: static fn(GentorRelation $model) => Html::encode($model->getLowercaseName()),
    ),
    new DataColumn(
        'camelcasename',
        header: $translator->translate('generator.relation.form.camelcase.name'),
        content: static fn(GentorRelation $model) => Html::encode($model->getCamelcaseName()),
    ),
    new ActionColumn(buttons: [
        new ActionButton(
            content: '🔎',
            url: static function (GentorRelation $model) use ($urlGenerator): string {
                return $urlGenerator->generate('generatorrelation/view', ['id' => $model->reqRelationId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('view'),
            ],
        ),
        new ActionButton(
            content: '✎',
            url: static function (GentorRelation $model) use ($urlGenerator): string {
                return $urlGenerator->generate('generatorrelation/edit', ['id' => $model->reqRelationId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('edit'),
            ],
        ),
        new ActionButton(
            content: '❌',
            url: static function (GentorRelation $model) use ($urlGenerator): string {
                return $urlGenerator->generate('generatorrelation/delete', ['id' => $model->reqRelationId()]);
            },
            attributes: [
                'title' => $translator->translate('delete'),
                'onclick' => "return confirm(" . "'" . $translator->translate('delete.record.warning') . "');",
            ],
        ),
    ]),
];
            
$toolbarString =
     new Form()->post($urlGenerator->generate('generatorrelation/index'))->csrf($csrf)->open() .
     new A()
    ->href($urlGenerator->generate('generatorrelation/add'))
    ->addClass('btn btn-info')
    ->content('➕')
    ->render() .
     new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render() .
     new Form()->close();

$gridSummary = $s->gridSummary(
    $paginator,
    $translator,
    (int) $s->getSetting('default_list_limit'),
    $translator->translate('generator.relations'),
    '',
);

// No URL creator: page links would be "#page=N".
echo GridView::widget()
    ->urlCreator(new UrlCreator($urlGenerator))
->accessibility(true)
->bodyRowAttributes(['class' => 'align-middle'])
->tableAttributes(['class' => 'table table-striped text-center h-75','id' => 'table-generator'])
->columns(...$columns)
->dataReader($paginator)
->headerRowAttributes(['class' => 'card-header bg-info text-black'])
->header($translator->translate('generator.relations'))
->id('w73-grid')
->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
->summaryTemplate($gridSummary)
->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
->noResultsText($translator->translate('no.records'))
->toolbar($toolbarString);
