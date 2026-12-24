<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Project\Project;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Paginator\PageToken;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\I;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Yii\DataView\GridView\Column\ActionButton;
use Yiisoft\Yii\DataView\GridView\Column\ActionColumn;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;

/**
 * @var App\Infrastructure\Persistence\Project\Project $project
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var Yiisoft\Data\Cycle\Reader\EntityReader $projects
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var string $alert
 * @var string $csrf
 * @var CurrentRoute $currentRoute
 * @var OffsetPaginator $paginator
 * @psalm-var positive-int $page
 */

// LooseEqualityComparison
echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';

$toolbarReset =  new A()
    ->addAttributes(['type' => 'reset'])
    ->addClass('btn btn-danger me-1 ajax-loader')
    ->content( new I()->addClass('bi bi-bootstrap-reboot'))
    ->href($urlGenerator->generate($currentRoute->getName() ?? 'project/index'))
    ->id('btn-reset')
    ->render();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (Project $model) => Html::encode($model->reqId()),
    ),
    new DataColumn(
        'client_id',
        header: $translator->translate('client'),
        content: static function (Project $model): string {
            $clientName = $model->getClient()?->getClientName() ?? '';
            $clientSurname = $model->getClient()?->getClientSurname() ?? '';
            if ((strlen($clientName) > 0) && (strlen(($clientSurname)) > 0)) {
                return Html::encode($clientName . ' ' . $clientSurname);
            } else {
                return '#';
            }
        },
    ),
    new DataColumn(
        'name',
        header: $translator->translate('project.name'),
        content: static fn (Project $model): string => Html::encode(ucfirst($model->getName() ?? '')),
    ),
    new ActionColumn(
        before: Html::openTag('div', ['class' => 'btn-group', 'role' => 'group']),
        after: Html::closeTag('div'),
        buttons: [
        new ActionButton(
            content: '🔎',
            url: static function (Project $model) use ($urlGenerator): string {
                return $urlGenerator->generate('project/view', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('view'),
                'class' => 'btn btn-outline-primary btn-sm',
            ],
        ),
        new ActionButton(
            content: '✎',
            url: static function (Project $model) use ($urlGenerator): string {
                return $urlGenerator->generate('project/edit', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('edit'),
                'class' => 'btn btn-outline-warning btn-sm',
            ],
        ),
        new ActionButton(
            content: '❌',
            url: static function (Project $model) use ($urlGenerator): string {
                return $urlGenerator->generate('project/delete', ['id' => $model->reqId()]);
            },
            attributes: [
                'title' => $translator->translate('delete'),
                'onclick' => "return confirm(" . "'" . $translator->translate('delete.record.warning') . "');",
                'class' => 'btn btn-outline-danger btn-sm',
            ],
        ),
    ]),
];

$paginator = (new OffsetPaginator($projects))
    ->withPageSize($s->positiveListLimit())
    ->withCurrentPage($page)
    ->withToken(PageToken::next((string) $page));

$gridSummary = $s->gridSummary(
    $paginator,
    $translator,
    (int) $s->getSetting('default_list_limit'),
    $translator->translate('projects'),
    '',
);

$toolbarString =  new Form()->post($urlGenerator->generate('project/index'))->csrf($csrf)->open()
    .  new A()
    ->href($urlGenerator->generate('project/add'))
    ->addClass('btn btn-info')
    ->content('➕')
    ->render()
    .  new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render()
    .  new Form()->close();

echo GridView::widget()
->accessibility(true)
->bodyRowAttributes(['class' => 'align-middle'])
->tableAttributes(['class' => 'table table-striped text-center h-75','id' => 'table-project'])
->columns(...$columns)
->dataReader($paginator)
->urlCreator(new UrlCreator($urlGenerator))
->headerRowAttributes(['class' => 'card-header bg-info text-black'])
->header($translator->translate('project'))
->id('w84-grid')
->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
->summaryTemplate($gridSummary)
->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
->noResultsText($translator->translate('no.records'))
->toolbar($toolbarString);
