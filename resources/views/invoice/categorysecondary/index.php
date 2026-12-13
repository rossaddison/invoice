<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\CategorySecondary\CategorySecondary;
use App\Invoice\Helpers\GoogleMapsLink;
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
 * @var App\Infrastructure\Persistence\CategorySecondary\CategorySecondary $categorysecondary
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
  ->href($urlGenerator->generate($currentRoute->getName() ?? 'categorysecondary/index'))
  ->id('btn-reset')
  ->render();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (CategorySecondary $model) => Html::encode($model->reqId()),
    ),
    // The relation is loaded with the list (CategorySecondaryRepository::findAllPreloaded), so this costs no query per row.
    new DataColumn(
        'category_primary_id',
        header: $translator->translate('category.primary'),
        content: static fn (CategorySecondary $model) => Html::encode($model->getCategoryPrimary()?->getName() ?? ''),
    ),
    new DataColumn(
        'name',
        header: $translator->translate('name'),
        content: static fn (CategorySecondary $model) => Html::encode($model->getName() ?? ''),
    ),
    // A HomeCare run's starting postcode, opening turn-by-turn directions to it in Google Maps.
    new DataColumn(
        'start_postcode',
        header: $translator->translate('run.start.postcode'),
        content: static function (CategorySecondary $model) use ($translator): string {
            $postcode = $model->getStartPostcode();
            return null === $postcode || '' === $postcode
                ? ''
                : Html::a(
                    '🧭 ' . $postcode,
                    GoogleMapsLink::directionsTo($postcode),
                    [
                        'target' => '_blank',
                        'rel' => 'noopener noreferrer',
                        'title' => $translator->translate('run.start.navigate'),
                    ]
                )->render();
        },
        encodeContent: false,
    ),
    new ActionColumn(buttons: [
        new ActionButton(
            content: '🔎',
            url: function (CategorySecondary $model) use ($urlGenerator): string {
                /** @psalm-suppress InvalidArgument */
                return $urlGenerator->generate('categorysecondary/view', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('view'),
            ],
        ),
        new ActionButton(
            content: '✎',
            url: function (CategorySecondary $model) use ($urlGenerator): string {
                /** @psalm-suppress InvalidArgument */
                return $urlGenerator->generate('categorysecondary/edit', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('edit'),
            ],
        ),
        new ActionButton(
            content: '❌',
            url: function (CategorySecondary $model) use ($urlGenerator): string {
                /** @psalm-suppress InvalidArgument */
                return $urlGenerator->generate('categorysecondary/delete', ['id' => $model->reqId()]);
            },
            attributes: [
                'title' => $translator->translate('delete'),
                'onclick' => "return confirm(" . "'" . $translator->translate('delete.record.warning') . "');",
            ],
        ),
    ]),
];

$toolbarString =  new Form()->post($urlGenerator->generate('categorysecondary/index'))->csrf($csrf)->open()
    .  new A()
        ->href($urlGenerator->generate('categorysecondary/add'))
        ->addClass('text-decoration-none')
        ->content('➕')
        ->render()
    .  new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render()
    .  new Form()->close();

$gridSummary = $s->gridSummary($paginator, $translator, (int) $s->getSetting('default_list_limit'), $translator->translate('plural'), '');

// Without a URL creator the grid makes every page link "#page=N", which goes nowhere.
echo GridView::widget()
  ->urlCreator(new UrlCreator($urlGenerator))
  ->accessibility(true)
  ->bodyRowAttributes(['class' => 'align-middle'])
  ->tableAttributes(['class' => 'table table-striped text-center', 'id' => 'table-categorysecondary'])
  ->columns(...$columns)
  ->dataReader($paginator)
  ->headerRowAttributes(['class' => 'card-header bg-info text-black'])
  ->header($translator->translate('category.secondary'))
  ->id('w371-grid')
  ->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
  ->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
  ->summaryTemplate($gridSummary)
  ->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
  ->noResultsText($translator->translate('no.records'))
  ->toolbar($toolbarString);
