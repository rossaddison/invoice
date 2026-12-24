<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Task\Task;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Paginator\PageToken;
use Yiisoft\Html\Html;
use Yiisoft\View\WebView;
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
 * @var App\Infrastructure\Persistence\Task\Task $task
 * @var App\Invoice\Helpers\DateHelper $dateHelper
 * @var App\Invoice\Helpers\NumberHelper $numberHelper
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Invoice\Project\ProjectRepository $prjctR
 * @var App\Widget\Button $button
 * @var App\Widget\GridComponents $gridComponents
 * @var string $alert
 * @var string $csrf
 * @var array $statuses
 * @var CurrentRoute $currentRoute
 * @var OffsetPaginator $paginator
 * @var Yiisoft\Data\Cycle\Reader\EntityReader $tasks
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var WebView $this
 * @psalm-var positive-int $page
 */

// LooseEqualityComparison
echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';

$statuses = [
    1 => [
        'label' => $translator->translate('not.started'),
        'class' => 'secondary',
    ],
    2 => [
        'label' => $translator->translate('in.progress'),
        'class' => 'warning',
    ],
    3 => [
        'label' => $translator->translate('complete'),
        'class' => 'success',
    ],
    4 => [
        'label' => $translator->translate('invoiced'),
        'class' => 'primary',
    ],
];
$toolbarReset =  new A()
    ->addAttributes(['type' => 'reset'])
    ->addClass('btn btn-danger me-1 ajax-loader')
    ->content( new I()->addClass('bi bi-bootstrap-reboot'))
    ->href($urlGenerator->generate($currentRoute->getName() ?? 'task/index'))
    ->id('btn-reset')
    ->render();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (Task $model) => Html::encode($model->reqId()),
    ),
    new DataColumn(
        'project_id',
        header: $translator->translate('project'),
        content: static function (Task $model) use ($prjctR): string {
            return Html::encode(
                    ($p = $model->getProject()) !== null
                    && $prjctR->count($p->reqId()) > 0 ?
                    $prjctR->repoProjectquery($p->reqId())?->getName() ?? '' : '');
        },
    ),
    new DataColumn(
        'status',
        header: $translator->translate('status'),
        withSorting: true,
        content: static function (Task $model) use ($statuses): string {
            $status = $model->getStatus();
            if ($status > 0) {
                /**
                 * @var int $status
                 * @var array $statuses[$status]
                 */
                $statusArray = $statuses[$status];
                /**
                 * @var string $statusArray['label'])
                 */
                return Html::encode($statusArray['label']);
            }
            return '';
        },
    ),
    new DataColumn(
        'name',
        header: $translator->translate('name'),
        withSorting: true,
        content: static fn (Task $model): string => Html::encode($model->getName()),
    ),
    new DataColumn(
        'description',
        header: $translator->translate('description'),
        content: static fn (Task $model): string => Html::encode(ucfirst($model->getDescription())),
    ),
    new DataColumn(
        'price',
        header: $translator->translate('price'),
        content: static fn (Task $model): string => Html::encode($s->formatCurrency(null !== $model->getPrice() ? $model->getPrice() : 0.00)),
    ),
    new DataColumn(
        'finish_date',
        header: $translator->translate('task.finish.date'),
        content: static function (Task $model): string {
            /**
             * @psalm-suppress PossiblyInvalidMethodCall $model->getFinishDate()->format('Y-m-d')
             */
            return Html::encode($model->getFinishDate() instanceof \DateTimeImmutable ? $model->getFinishDate()->format('Y-m-d') : '');
        },
    ),
    new DataColumn(
        'tax_rate_id',
        header: $translator->translate('tax.rate'),
        content: static fn (Task $model): string => ($model->getTaxRate()?->reqId() > 0) ? Html::encode($model->getTaxrate()?->getTaxRateName()) : $translator->translate('none'),
    ),
    new ActionColumn(buttons: [
        new ActionButton(
            content: '🔎',
            url: static function (Task $model) use ($urlGenerator): string {
                return $urlGenerator->generate('task/view', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('view'),
            ],
        ),
        new ActionButton(
            content: '✎',
            url: static function (Task $model) use ($urlGenerator): string {
                return $urlGenerator->generate('task/edit', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('edit'),
            ],
        ),
        new ActionButton(
            content: '❌',
            url: static function (Task $model) use ($urlGenerator): string {
                return $urlGenerator->generate('task/delete', ['id' => $model->reqId()]);
            },
            attributes: [
                'title' => $translator->translate('delete'),
                'onclick' => "return confirm(" . "'" . $translator->translate('delete.record.warning') . "');",
            ],
        ),
    ]),
];

$paginator = (new OffsetPaginator($tasks))
    ->withPageSize($s->positiveListLimit())
    ->withCurrentPage($page)
    ->withToken(PageToken::next((string) $page));

$gridSummary = $s->gridSummary(
    $paginator,
    $translator,
    (int) $s->getSetting('default_list_limit'),
    $translator->translate('products'),
    '',
);

$toolbarString =  new Form()->post($urlGenerator->generate('task/index'))->csrf($csrf)->open()
    .  new A()
    ->href($urlGenerator->generate('task/add'))
    ->addClass('btn btn-info')
    ->content('➕')
    ->render()
    .  new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render()
    .  new Form()->close();

/**
 * Related logic: see vendor\yiisoft\yii-dataview\src\GridView.php for the sequence of functions which can effect rendering
 */
echo GridView::widget()
->accessibility(true)
->bodyRowAttributes(['class' => 'align-middle'])
->columns(...$columns)
->dataReader($paginator)
->urlCreator(new UrlCreator($urlGenerator))
->headerRowAttributes(['class' => 'card-header bg-info text-black'])
->header($translator->translate('tasks'))
->tableAttributes(['class' => 'table table-striped text-center h-75','id' => 'table-task'])
->id('w64-grid')
->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
->summaryTemplate($gridSummary)
->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
->noResultsText($translator->translate('no.records'))
->toolbar($toolbarString);
