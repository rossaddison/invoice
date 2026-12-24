<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\InvSentLog\InvSentLog;
use App\Widget\NoOpFilterFactory;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\I;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;
use Yiisoft\Yii\DataView\YiiRouter\UrlParameterProvider;

/**
 * @var App\Infrastructure\Persistence\UserInv\UserInv $userInv
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var Yiisoft\Data\Paginator\OffsetPaginator $paginator
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\FastRoute\UrlGenerator $urlGenerator
 * @var bool $viewInv
 * @var int $defaultPageSizeOffsetPaginator
 * @var string $alert
 * @var string $csrf
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsDataGuestInvNumberDropDownFilter
 */

// LooseEqualityComparison
echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';

/*
 * Related logic: see https://emojipedia.org/incoming-envelope
 */

$toolbarReset =  new A()
  ->addAttributes(['type' => 'reset'])
  ->addClass('btn btn-danger me-1 ajax-loader')
  ->content( new I()->addClass('bi bi-bootstrap-reboot'))
  ->href($urlGenerator->generate($currentRoute->getName() ?? 'invsentlog/guest'))
  ->id('btn-reset')
  ->render();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static function (InvSentLog $model): string {
            return (string) $model->reqId();
        },
    ),
    new DataColumn(
        property: 'filterInvNumber',
        header: $translator->translate('number'),
        content: static function (InvSentLog $model) use ($urlGenerator): A {
            return Html::a(($model->getInv()?->getNumber() ?? '#') . ' 🔍', $urlGenerator->generate(
                'inv/view',
                ['id' => $model->reqId()],
            ), ['class' => 'text-decoration-none']);
        },
        encodeContent: false,
        filter: $optionsDataGuestInvNumberDropDownFilter,
        filterFactory: new NoOpFilterFactory(),
        withSorting: false,
    ),
    new DataColumn(
        'inv_id',
        header: $translator->translate('setup.db.username.info'),
        content: static function (InvSentLog $model): string {
            return ($user = $model->getInv()?->getUser())
                    ? $user->getLogin()
                    : '❓';
        }
    ),
    new DataColumn(
        'client_id',
        header: $translator->translate('client'),
        content: static fn (InvSentLog $model): string => Html::encode($model->getClient()?->getClientFullName() ?? ''),
    ),
    new DataColumn(
        'date_sent',
        header: $translator->translate('email.date'),
        content: static fn (InvSentLog $model): string => ($model->getDateSent())->format('l, d-M-Y H:i:s T'),
    ),
];

$gridSummary = $s->gridSummary(
    $paginator,
    $translator,
    $defaultPageSizeOffsetPaginator,
    $translator->translate('email.logs'),
    '',
);

$toolbarString =  new Form()->post($urlGenerator->generate('invsentlog/guest'))->csrf($csrf)->open()
                 .  new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render()
                 .  new Form()->close();

echo GridView::widget()
  ->urlCreator(new UrlCreator($urlGenerator))
  ->urlParameterProvider(new UrlParameterProvider($currentRoute))
  ->accessibility(true)
  ->bodyRowAttributes(['class' => 'align-middle'])
  ->tableAttributes(['class' => 'table table-striped text-center h-10463', 'id' => 'table-invsentlog'])
  ->columns(...$columns)
  ->dataReader($paginator)
  ->headerRowAttributes(['class' => 'card-header bg-info text-black'])
  ->header('📨')
  ->id('w10463-grid')
  ->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
  ->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
  ->summaryTemplate($gridSummary)->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
  ->noResultsText($translator->translate('no.records'))
  ->toolbar($toolbarString);
