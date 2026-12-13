<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Profile\Profile;
use Yiisoft\Data\Paginator\OffsetPaginator;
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
use Yiisoft\Router\CurrentRoute;

/**
 * @var App\Infrastructure\Persistence\Profile\Profile $profile
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\Button $button
 * @var App\Widget\GridComponents $gridComponents
 * @var string $alert
 * @var string $csrf
 * @var CurrentRoute $currentRoute
 * @var OffsetPaginator $paginator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 */

echo $s->getSetting('disable_flash_messages') == '0' ? $alert : '';

$toolbarReset =  new A()
    ->addAttributes(['type' => 'reset'])
    ->addClass('btn btn-danger me-1 ajax-loader')
    ->content( new I()->addClass('bi bi-bootstrap-reboot'))
    ->href($urlGenerator->generate($currentRoute->getName() ?? 'profile/index'))
    ->id('btn-reset')
    ->render();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (Profile $model) => Html::encode($model->reqId()),
    ),
    new DataColumn(
        'company_id',
        header: $translator->translate('company'),
        content: static fn (Profile $model): string => Html::encode($model->getCompany()?->getName() ?? ''),
    ),
    new DataColumn(
        'email',
        header: $translator->translate('email.address'),
        content: static fn (Profile $model): string => Html::encode(ucfirst($model->getEmail() ?? '')),
    ),
    new DataColumn(
        'description',
        header: $translator->translate('description'),
        content: static fn (Profile $model): string => Html::encode(ucfirst($model->getDescription() ?? '')),
    ),
    new ActionColumn(buttons: [
        new ActionButton(
            content: '🔎',
            url: static function (Profile $model) use ($urlGenerator): string {
                return $urlGenerator->generate('profile/view', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('view'),
            ],
        ),
        new ActionButton(
            content: '✎',
            url: static function (Profile $model) use ($urlGenerator): string {
                return $urlGenerator->generate('profile/edit', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('edit'),
            ],
        ),
        new ActionButton(
            content: '❌',
            url: static function (Profile $model) use ($urlGenerator): string {
                return $urlGenerator->generate('profile/delete', ['id' => $model->reqId()]);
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
    $translator->translate('profiles'),
    '',
);

$toolbarString =  new Form()->post($urlGenerator->generate('profile/index'))->csrf($csrf)->open()
        .  new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render()
        .  new Form()->close();

// Without a URL creator the grid makes every page link "#page=N", which goes nowhere.
echo GridView::widget()
  ->urlCreator(new UrlCreator($urlGenerator))
->accessibility(true)
->bodyRowAttributes(['class' => 'align-middle'])
->tableAttributes(['class' => 'table table-striped text-center h-75','id' => 'table-profile'])
->columns(...$columns)
->dataReader($paginator)
->headerRowAttributes(['class' => 'card-header bg-info text-black'])
->header($translator->translate('profile.singular'))
->id('w122-grid')
->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
->summaryTemplate($gridSummary)
->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
->noResultsText($translator->translate('no.records'))
->toolbar($toolbarString);
