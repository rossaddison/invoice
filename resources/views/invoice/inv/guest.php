<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Inv\Inv;
use App\Invoice\Dwelling\DwellingPostcodeLink;
use App\Invoice\Dwelling\PullPointDelegateCell;
use App\Invoice\Enum\DoNotSendReason;
use App\Invoice\Inv\Widget\HomeCareInstallBanner;
use App\Invoice\Inv\Widget\InvAllocationCell;
use App\Invoice\Inv\Widget\InvCrewToolbar;
use App\Invoice\Inv\Widget\InvsSliderPaging;
use App\Invoice\Inv\Widget\RowActionsDropdown;
use App\Invoice\Helpers\GoogleMapsLink;
use App\Widget\Button;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Button as HtmlButton;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\H4;
use Yiisoft\Html\Tag\I;
use Yiisoft\Html\Tag\Label;
use Yiisoft\Html\Tag\Option;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Paginator\PageToken;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Reader\OrderHelper;
use Yiisoft\Yii\DataView\Filter\Widget\DropdownFilter;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\GridView\Column\ActionButton;
use Yiisoft\Yii\DataView\GridView\Column\ActionColumn;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\Column\ColumnInterface;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;

const NATIVE_RESET_INV_FILTER = 'native-reset inv-filter';
const NATIVE_RESET_INV_AMOUNT_FILTER = 'native-reset inv-amount-filter';

/**
 * @var App\Infrastructure\Persistence\Inv\Inv $inv
 * @var App\Infrastructure\Persistence\UserInv\UserInv $userInv
 * @var App\Invoice\Dwelling\DwellingRepository $dwR
 * @var App\Invoice\InvWorkerAllocation\InvWorkerAllocationService $allocations
 * @var array<int, string> $workerNames
 * @var int|null $leadWorkerId
 * @var list<int> $crewIds
 * @var bool $crewFrontBack
 * @var array{name: string, postcode: string|null}|null $todayRun
 * @var App\Invoice\Helpers\DateHelper $dateHelper
 * @var App\Invoice\Inv\InvRepository $iR
 * @var App\Invoice\InvAmount\InvAmountRepository $iaR
 * @var App\Invoice\InvRecurring\InvRecurringRepository $irR
 * @var App\Invoice\PaymentInformation\Service\BacsPaymentService $bacsPaymentService
 * @var App\Invoice\SalesOrder\SalesOrderRepository $soR
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Infrastructure\Persistence\Worker\Worker|null $worker
 * @var App\Widget\Button $button
 * @var App\Widget\GridComponents $gridComponents
 * @var Yiisoft\Data\Paginator\OffsetPaginator $sortedAndPagedPaginator
 * @var Yiisoft\Data\Reader\Sort $sort
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\FastRoute\UrlGenerator $urlGenerator
 * @var Yiisoft\Yii\DataView\YiiRouter\UrlCreator $urlCreator
 * @var Yiisoft\Data\Cycle\Reader\EntityReader $invs
 * @var bool $viewInv
 * @var bool $viewPayment
 * @var int $decimalPlaces
 * @var int $defaultPageSizeOffsetPaginator
 * @var int $userInvListLimit
 * @var string $alert
 * @var string $csrf
 * @var string $label
 * @var string $modal_add_quote 
 * @var string $modalBacsQuickPay
 * @var string $sortString
 * @var string $status
 * @psalm-var positive-int $page
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsStatusDropDownFilter
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsInvNumberDropDownFilter
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsCreditInvNumberDropDownFilter
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsClientsDropDownFilter
 */

$toolbarReset =  new A()
    ->addAttributes(['type' => 'reset'])
    ->addClass('btn btn-danger me-1 ajax-loader')
    ->content( new I()->addClass('bi bi-bootstrap-reboot'))
    ->href($urlGenerator->generate($currentRoute->getName() ?? 'inv/guest'))
    ->id('btn-reset')
    ->render();

// Handled client-side by ColumnResizer.autoFit()/reset() (src/typescript/
// column-resizer.ts) — not a form submission/reload, since column widths
// are a pure client-side/localStorage concern.
$autoFitColumns = new HtmlButton()
    ->type('button')
    ->addAttributes(['data-bs-toggle' => 'tooltip',
        'title' => Html::encode($translator->translate('autofit.columns'))])
    ->addClass('btn btn-warning me-1')
    ->content('📐')
    ->id('btn-autofit-columns')
    ->render();

$resetColumnWidths = new HtmlButton()
    ->type('button')
    ->addAttributes(['data-bs-toggle' => 'tooltip',
        'title' => Html::encode($translator->translate('reset.column.widths'))])
    ->addClass('btn btn-warning me-1')
    ->content('🔄')
    ->id('btn-reset-column-widths')
    ->render();

// Same PDF as the staff-side inv/index toolbar's own run-sheet button
// (InvsToolbar::build()), scoped to this signed-in guest's own
// worker-/client-visible invoices via inv/guest/runsheetpdf -- see
// Trait\Guest::guestRunSheetPdf()'s own comment. Same icon pair,
// border, and native-tooltip choices as that button (see its own
// comment for why: no translated text label, no separate info-circle
// icon).
$runSheetPdf = new A()
    ->addAttributes(['data-bs-toggle' => 'tooltip',
        'title' => Html::encode(
            $translator->translate('run.sheet.pdf.tooltip'),
        )])
    ->addClass('btn btn-info border border-dark me-1')
    ->href($urlGenerator->generate('inv/guest/runsheetpdf'))
    ->content(
        new I()->addClass('bi bi-geo-alt-fill'),
        new I()->addClass('bi bi-file-pdf-fill ms-1'),
    )
    ->id('btn-guest-run-sheet-pdf')
    ->render();

echo new Div();

/**
 * @var ColumnInterface[] $columns
 */
// The per-side allocation cell is a HomeCare field worker (or lead) feature:
// null for an ordinary client guest, which hides the column entirely.
$allocationCell = $worker !== null
    ? new InvAllocationCell(
        $allocations,
        $urlGenerator,
        $translator,
        $csrf,
        $worker->reqId(),
        $leadWorkerId,
        $workerNames,
        $crewIds,
        $crewFrontBack,
    )
    : null;
// The lead's "Delegated" button on a pull point (the lead only).
$pullPointCell = $worker !== null && $leadWorkerId !== null && $leadWorkerId === $worker->reqId()
    ? new PullPointDelegateCell($dwR, $urlGenerator, $translator, $csrf)
    : null;
// The lead's "today's crew" form above the grid (the lead is the one worker
// whose id is the homecare_lead_worker_id setting).
$crewToolbar = $worker !== null && $leadWorkerId !== null && $leadWorkerId === $worker->reqId()
    ? new InvCrewToolbar($urlGenerator, $translator, $csrf, $workerNames, $crewIds, $crewFrontBack)->render()
    : '';
// The lead's Start button: today's run from the run calendar, opening its starting postcode in
// Google Maps for the van.
$startButton = $worker !== null && $leadWorkerId !== null && $leadWorkerId === $worker->reqId()
    && null !== $todayRun && null !== $todayRun['postcode']
    ? Html::a(
        '🧭 ' . $translator->translate('run.start.navigate') . ': ' . $todayRun['name'] . ' (' . $todayRun['postcode'] . ')',
        GoogleMapsLink::directionsTo($todayRun['postcode']),
        ['class' => 'btn btn-primary mb-2', 'target' => '_blank', 'rel' => 'noopener noreferrer']
    )->render()
    : '';
// Build enabled payment gateways list once for use in the paid column
$enabledGateways = $s->paymentGatewaysEnabledDriverList();

// homecare_hidden_inv_guest_columns — see partial_settings_homecare.php.
// A no-op while HomeCare is off, same reasoning as
// InvsColumnVisibilityTrait on the staff-side inv/index grid.
$homeCareEnabled = $s->getSetting('homecare_auto_invoice_enabled') === '1';
/** @var list<string> $hiddenGuestColumns */
$hiddenGuestColumns = array_values(array_filter(explode(',',
    $s->getSetting('homecare_hidden_inv_guest_columns'))));
$isGuestColumnHidden = static fn(string $key): bool =>
    $homeCareEnabled && in_array($key, $hiddenGuestColumns, true);

$columns = [
    new DataColumn(
        property: 'filterInvNumber',
        header: $translator->translate('number'),
        content: static function (Inv $model) use ($urlGenerator): A {
            return   new A()
                    ->addClass('text-decoration-none')
                    ->content(($model->getNumber() ?? '#') . ' 🔍')
                    ->href($urlGenerator->generate(
                                        'inv/view', ['id' => $model->reqId()]));
        },
        encodeContent: false,
        filter: DropdownFilter::widget()
                ->addAttributes([
                    'id'         => 'filter-inv-number',
                    'class'      => NATIVE_RESET_INV_FILTER,
                    'aria-label' => $translator->translate('filter.by') . ' '
                        . $translator->translate('number'),
                    'title'      => $translator->translate('number'),
                ])
                ->optionsData($optionsInvNumberDropDownFilter),
        withSorting: false,
    ),
    // HomeCare postcode (Inv → Client → Dwelling), linking to Google Maps.
    // Same content as the staff inv/index column, InvsDwellingPostcodeColumnTrait.
    new DataColumn(
        property: 'filterDwellingPostcode',
        header: $translator->translate('dwelling.postcode'),
        content: static fn (Inv $model): string => DwellingPostcodeLink::html(
            $model->getClientDwellingId(),
            $dwR,
            $translator->translate('dwelling.postcode.pending'),
            $translator->translate('dwelling.pull.point')
        ),
        encodeContent: false,
        withSorting: false,
        visible: $homeCareEnabled,
    ),
    new DataColumn(
        header: $translator->translate('dwelling.pull.point'),
        content: static fn (Inv $model): string => $pullPointCell?->render($model) ?? '',
        encodeContent: false,
        withSorting: false,
        visible: $pullPointCell !== null,
    ),
    new DataColumn(
        property: 'filterInvAmountPaid',
        header: $translator->translate('paid')
            . ' ( ' . $s->getSetting('currency_symbol') . ' ) ',
        content: static function (Inv $model) use (
            $decimalPlaces, $urlGenerator, $enabledGateways, $translator
        ): string {
            $invAmountPaid  = $model->getInvAmount()->getPaid();
            $invAmountTotal = $model->getInvAmount()->getTotal();
            $paid    = $invAmountPaid  ?? 0.00;
            $total   = $invAmountTotal ?? 0.00;
            $isPaid  = $model->reqStatusId() === 4 || ($total > 0.00 && $paid >= $total);
            $paidFormatted = Html::encode(
                number_format($paid > 0.00 ? $paid : 0.00, $decimalPlaces)
            );
            $labelClass = $isPaid ? 'text-success' : 'text-danger';
            // WCAG 1.4.1: text color used to be the only cue distinguishing
            // "paid" from "not yet paid" -- an icon + title now carry that
            // distinction too.
            $icon = $isPaid ? '✅ ' : '⚠️ ';
            $title = $isPaid ? $translator->translate('paid') : $translator->translate('unpaid');
            $html = '<span class="' . $labelClass . '" data-bs-toggle="tooltip" title="'
                . Html::encode($title) . '">' . $icon . $paidFormatted . '</span>';
            $payableStatus = in_array($model->reqStatusId(), [2, 3, 5, 6], true);
            if ($payableStatus && !empty($enabledGateways)) {
                $dropdownId = 'pay-drop-' . Html::encode((string) $model->reqId());
                $items = '';
                foreach ($enabledGateways as $gateway) {
                    $displayName = str_replace('_', ' ', (string) $gateway);
                    $url = $urlGenerator->generate('paymentinformation/inform', [
                        'gateway' => $gateway,
                        'url_key' => $model->getUrlKey(),
                    ]);
                    $items .= '<li><a class="dropdown-item" href="'
                        . Html::encode($url) . '">'
                        . Html::encode($displayName) . '</a></li>';
                }
                $html .= ' <div class="dropdown d-inline-block">'
                    . '<button class="btn btn-sm btn-outline-primary dropdown-toggle"'
                    . ' type="button" id="' . $dropdownId . '"'
                    . ' data-bs-toggle="dropdown" aria-expanded="false">'
                    . '💳 ' . Html::encode($translator->translate('pay.now'))
                    . '</button>'
                    . '<ul class="dropdown-menu" aria-labelledby="'
                    . $dropdownId . '">' . $items . '</ul></div>';
            }
            return $html;
        },
        encodeContent: false,
        filter: \Yiisoft\Yii\DataView\Filter\Widget\TextInputFilter::widget()
                ->addAttributes([
                    'id'          => 'filter-amount-paid',
                    'class'       => NATIVE_RESET_INV_AMOUNT_FILTER,
                    'aria-label'  => $translator->translate('filter.by') . ' '
                        . $translator->translate('paid'),
                    'title'       => $translator->translate('paid'),
                    'placeholder' => $translator->translate('paid'),
                ]),
        withSorting: false,
        visible: $viewPayment && !$isGuestColumnHidden('paid'),
    ),
    new ActionColumn(
        header: '',
        // WCAG 4.1.2: this toggle button had no visible text and no
        // aria-label -- a screen reader announced it as a nameless button.
        // The shared helper carries no id: this string is reused for every row (see
        // RowActionsDropdown's docblock -- it used to repeat id="dropdownMenuButton").
        before: RowActionsDropdown::open($translator->translate('download.pdf')),
        buttons: [
            new ActionButton(
                url: static function (Inv $inv) use ($urlGenerator): string {
                    return $urlGenerator->generate('inv/pdfDashboardExcludeCf',
                            ['id' => $inv->reqId()]);
                },
                attributes: [
                    'data-bs-toggle' => 'tooltip',
                    'target' => '_blank',
                    'title' => $translator->translate('download.pdf'),
                    'class' => 'bi bi-file-pdf btn btn-outline-danger btn-sm'
                    . ' dropdown-item',
                ],
            ),
            new ActionButton(
                url: static function (Inv $inv) use ($urlGenerator):
                string {
                    return $urlGenerator->generate('inv/pdfDashboardIncludeCf',
                            ['id' => $inv->reqId()]);
                },
                attributes: [
                    'data-bs-toggle' => 'tooltip',
                    'target' => '_blank',
                    'title' => $translator->translate('download.pdf')
                        . '➡️' . $translator->translate('custom.field'),
                    'class' => 'bi bi-file-pdf-fill btn btn-danger btn-sm'
                    . ' dropdown-item',
                ],
            ),
        ],
        after: Html::closeTag('div')
               . Html::closeTag('div')
               . Html::closeTag('div'),
    ),
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (Inv $model) => (string) $model->reqId(),
        withSorting: true,
        visible: false,
    ),
    new DataColumn(
        property: 'filterStatus',
        header: '<span data-bs-toggle="tooltip" data-bs-html="true" title="' .
                Html::encode('🌎 ' . $translator->translate('all') . '<br/>🗋 '
                        . $translator->translate('draft')
                        . '<br/>📨 ' . $translator->translate('sent')
                        . '<br/>👀 ' . $translator->translate('viewed')
                        . '<br/>😀 ' . $translator->translate('paid')
                        . '<br/>🏦 ' . $translator->translate('overdue')
                        . '<br/>📋 ' . $translator->translate('unpaid')
                        . '<br/>📃 ' . $translator->translate('reminder')
                        . '<br/>📄 ' . $translator->translate('letter')
                        . '<br/>⚖️ ' . $translator->translate('claim')
                        . '<br/>🏛️ ' . $translator->translate('judgement')
                        . '<br/>👮 ' . $translator->translate('enforcement')
                        . '<br/>🛑️ ' . $translator->translate(
                                                    'credit.invoice.for.invoice')
                        . '<br/>❎ ' . $translator->translate('loss'))
                        . '">📊 ' . $translator->translate('status') . '</span>',
        encodeHeader: false,
        content: static function (Inv $model) use ($iR, $s, $irR, $translator):
                                                                        string {
            $statusId = $model->reqStatusId();
            $emoji = $iR->getSpecificStatusArrayEmoji($statusId);
            $label = $iR->getSpecificStatusArrayLabel((string) $statusId);
            
            // Add read-only indicator
            if (($model->getIsReadOnly())
                                && $s->getSetting('disable_read_only') == '0') {
                $label .= ' 🚫';
            }
            // Add recurring indicator
            if ($irR->repoCount($model->reqId()) > 0) {
                $label .= ' ' . $translator->translate('recurring') . ' 🔄';
            }
            
            return '<span data-bs-toggle="tooltip" title="'
            . Html::encode($label) . '" class="badge text-bg-'
            . $iR->getSpecificStatusArrayClass($statusId) . '">'
            . $emoji . ' ' . $label .  '</span>';
        },
        filter: DropdownFilter::widget()
            ->addAttributes([
                'id'         => 'filter-status',
                'name'       => 'status',
                'class'      => NATIVE_RESET_INV_FILTER,
                'aria-label' => $translator->translate('filter.by') . ' '
                    . $translator->translate('status'),
                'title'      => $translator->translate('status'),
            ])
            ->optionsData($optionsStatusDropDownFilter),
        encodeContent: false,
        withSorting: false,
        visible: true,
    ),
    // HomeCare field worker's do-not-send flag — only ever shown/settable
    // on the worker-scoped guest view, never for an ordinary client guest.
    new DataColumn(
        header: $translator->translate('do.not.send'),
        content: static function (Inv $model) use ($urlGenerator, $csrf, $translator): string {
            $current = $model->getDoNotSendReason();
            $options = new Option()->value('')
                ->content($translator->translate('do.not.send.not.set'))
                ->render();
            foreach (DoNotSendReason::cases() as $reason) {
                $option = new Option()->value($reason->value)
                    ->content($translator->translate('do.not.send.reason.' .
                    $reason->value));
                if ($reason->value === $current) {
                    $option = $option->selected(true);
                }
                $options .= $option->render();
            }
            return new Form()
                ->post($urlGenerator->generate('inv/setdonotsend',
                        ['inv_id' => $model->reqId()]))
                ->csrf($csrf)
                ->addAttributes(['class' => 'd-flex gap-1'])
                ->content(
                    // WCAG 1.3.1/3.3.2: no label at all -- the adjacent save
                    // button has a title, this <select> had nothing.
                    Html::openTag('select', [
                        'name' => 'reason',
                        'class' => 'form-select form-select-sm',
                        'aria-label' => $translator->translate('do.not.send')
                            . ' #' . ($model->getNumber() ?? ''),
                    ]) . $options . Html::closeTag('select')
                    . Html::tag('button', '💾', [
                        'type' => 'submit',
                        'class' => 'btn btn-outline-danger btn-sm',
                        'title' => $translator->translate('do.not.send'),
                    ])
                )
                ->encode(false)
                ->render();
        },
        encodeContent: false,
        visible: $worker !== null,
        withSorting: false,
    ),
    // HomeCare per-side allocation: who has the fronts/backs, their status,
    // the settle buttons, and (lead only) the allocate form.
    new DataColumn(
        header: $translator->translate('allocation'),
        content: static fn (Inv $model): string => $allocationCell?->render($model) ?? '',
        encodeContent: false,
        visible: $allocationCell !== null,
        withSorting: false,
    ),
    // Credit note for the invoice
    new DataColumn(
        header:  new Label()->content('💳')->addAttributes(
            [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('credit.invoice.for.invoice')
            ])->render(),
        encodeHeader: false,
        property: 'filterCreditInvNumber',
        content: static function (Inv $model) use ($urlGenerator, $iR): A {
            if (null!== ($cipId = $model->getCreditinvoiceParentId())) {
                $visible = $iR->repoInvUnLoadedquery($cipId);
                if (null !== $visible) {
                    $url = ($visible->getNumber() ?? '#') . '💳';
                    return   new A()
                            ->addClass('text-decoration-none')
                            ->content($url)
                            ->href($urlGenerator->generate('inv/view',
                                    ['id' => $cipId]));
                }
            }
            // WCAG 2.4.4/4.1.2: href('') made this a real, focusable link
            // to the current page with no visible content and no purpose
            // -- a keyboard user tabbing through the grid landed on a
            // phantom stop that did nothing perceivable. href(null) omits
            // the attribute entirely, so this renders as a plain, inert
            // <a> outside the tab order, the way "no credit note" should.
            return  new A()->content('')->href(null);
        },
        encodeContent: false,
        filter: DropdownFilter::widget()
                ->addAttributes([
                    'id'         => 'filter-credit-inv-number',
                    'class'      => NATIVE_RESET_INV_FILTER,
                    'aria-label' => $translator->translate('filter.by') . ' '
                        . $translator->translate('credit.invoice.for.invoice'),
                    'title'      => $translator->translate(
                        'credit.invoice.for.invoice'),
                ])
                ->optionsData($optionsCreditInvNumberDropDownFilter),
        withSorting: false,
        visible: !$isGuestColumnHidden('credit_note'),
    ),
    /**
     * Related logic: see https://github.com/rossaddison/yii-dataview/commit/9e908d87cddd0661b440cb989429e1652e00a9fe
     */
    new DataColumn(
        property: 'filterClient',
        header: $translator->translate('client'),
        content: static fn (Inv $model):
            string => Html::encode($model->getClient()?->getClientFullName()),
        encodeContent: false,
        filter: DropdownFilter::widget()
                ->addAttributes([
                    'id'         => 'filter-client',
                    'name'       => 'client_id',
                    'class'      => NATIVE_RESET_INV_FILTER,
                    'aria-label' => $translator->translate('filter.by') . ' '
                        . $translator->translate('client'),
                    'title'      => $translator->translate('client'),
                ])
                ->optionsData($optionsClientsDropDownFilter),
        withSorting: false,
        // A field worker (or the lead) never sees client names: data protection. The workers
        // identify a house by its number, street and postcode.
        visible: null === $worker && !$isGuestColumnHidden('client'),
    ),
    new DataColumn(
        'date_created',
        header: $translator->translate('date.created'),
        content: static fn (Inv $model):
            string => (!is_string($dateCreated = $model->getDateCreated()) ?
                $dateCreated->format('Y-m-d') : ''),
        withSorting: false,
        visible: !$isGuestColumnHidden('date_created'),
    ),
    new DataColumn(
        'date_due',
        header: $translator->translate('due.date'),
        content: static function (Inv $model) use ($translator): Yiisoft\Html\Tag\CustomTag {
            $now = new \DateTimeImmutable('now');
            $isOverdue = $model->getDateDue() <= $now;
            $dateText = !is_string($dateDue = $model->getDateDue()) ?
                    $dateDue->format('Y-m-d') : '';
            $attributes = ['class' => $isOverdue ?
                        'badge text-bg-warning' : 'badge text-bg-success'];
            // WCAG 1.4.1: badge color used to be the only cue that this
            // invoice is overdue -- an icon + title now carry that too.
            if ($isOverdue) {
                $attributes['data-bs-toggle'] = 'tooltip';
                $attributes['title'] = $translator->translate('overdue');
            }
            return Html::tag('label')
                    ->attributes($attributes)
                    ->content(($isOverdue ? '⏰ ' : '') . $dateText);
        },
        encodeContent: false,
        withSorting: true,
        visible: !$isGuestColumnHidden('date_due'),
    ),
    new DataColumn(
        property: 'filterInvAmountTotal',
        header: $translator->translate('total')
            . ' ( ' . $s->getSetting('currency_symbol')
            . ' ) ',
        content: static function (Inv $model) use ($decimalPlaces): Label {
            $invAmountTotal = $model->getInvAmount()->getTotal();
            return
                 new Label()
                    ->attributes(['class' => $invAmountTotal > 0.00 ?
                            'text-success' : 'text-danger'])
                    ->content(Html::encode(null !== $invAmountTotal
                            ? number_format($invAmountTotal, $decimalPlaces)
                            : number_format(0, $decimalPlaces)));
        },
        encodeContent: false,
        filter: \Yiisoft\Yii\DataView\Filter\Widget\TextInputFilter::widget()
                ->addAttributes([
                    'id'          => 'filter-amount-total',
                    'class'       => NATIVE_RESET_INV_AMOUNT_FILTER,
                    'aria-label'  => $translator->translate('filter.by') . ' '
                        . $translator->translate('total'),
                    'title'       => $translator->translate('total'),
                    'placeholder' => $translator->translate('total'),
                ]),
        withSorting: false,
        visible: $viewPayment && !$isGuestColumnHidden('total'),
    ),
    new DataColumn(
        property: 'filterInvAmountBalance',
        header: $translator->translate('balance')
            . ' ( ' . $s->getSetting('currency_symbol') . ' ) ',
        content: static function (Inv $model) use ($decimalPlaces, $translator): Label {
            $invAmntBal = $model->getInvAmount()->getBalance() ?? 0;
            $stillOwing = $invAmntBal > 0.00;
            // WCAG 1.4.1: text color used to be the only cue that there's
            // still a balance outstanding -- an icon + title now carry
            // that too.
            $icon = $stillOwing ? '⚠️ ' : '✅ ';
            $title = $stillOwing
                ? $translator->translate('unpaid')
                : $translator->translate('paid');
            return new Label()
                    ->attributes([
                        'class' => $stillOwing ? 'text-danger' : 'text-success',
                        'data-bs-toggle' => 'tooltip',
                        'title' => $title,
                    ])
                    ->content($icon . Html::encode(
                            number_format($invAmntBal, $decimalPlaces)));
        },
        encodeContent: false,
        filter: \Yiisoft\Yii\DataView\Filter\Widget\TextInputFilter::widget()
                ->addAttributes([
                    'id'          => 'filter-amount-balance',
                    'class'       => NATIVE_RESET_INV_AMOUNT_FILTER,
                    'aria-label'  => $translator->translate('filter.by') . ' '
                        . $translator->translate('balance'),
                    'title'       => $translator->translate('balance'),
                    'placeholder' => $translator->translate('balance'),
                ]),
        withSorting: false,
        visible: $viewPayment && !$isGuestColumnHidden('balance'),
    ),
];

$sort = Sort::only([
        'status_id', 'number', 'date_created', 'date_due', 'id', 'client_id'])
        ->withOrderString($sortString);

$sortedAndPagedPaginator = (new OffsetPaginator($invs))
                    ->withPageSize($userInvListLimit > 0 ? $userInvListLimit : 10)
                    ->withCurrentPage($page)
                    ->withSort($sort)
                    ->withToken(PageToken::next((string) $page));


$bacsButton = $viewPayment && $bacsPaymentService->isCompanyPrivateActive()
    ? '<button type="button" class="btn btn-outline-success ms-2"'
      . ' data-bs-toggle="modal" data-bs-target="#bacsQuickPayModal">'
      . '🏦 ' . Html::encode($translator->translate('bacs.pay.by.bank.transfer'))
      . '</button>'
    : '';

$qrButton = $s->getSetting('homecare_auto_invoice_enabled') === '1'
    ? new A()
        ->addClass('btn btn-outline-secondary ms-2')
        ->addAttributes(['target' => '_blank'])
        ->content(new I()->addClass('bi bi-qr-code') . ' ' . $translator->translate('print.qr.code'))
        ->encode(false)
        ->href($urlGenerator->generate('inv/guest/qr'))
        ->render()
    : '';

// HomeCare offline PWA (see docs/HOMECARE_OFFLINE_PWA_AUGUST_2026.md) —
// worker-only, same $worker !== null gating already used for the
// do-not-send column above. An ordinary client guest never sees this.
$homeCareOfflineButtons = $worker !== null
    ? Html::openTag('button', [
            'type' => 'button',
            'id' => 'homecare-offline-download-btn',
            'class' => 'btn btn-outline-primary ms-2',
        ])
        . Html::encode($translator->translate('homecare.offline.download.button'))
        . Html::closeTag('button')
        . new A()
            ->addClass('btn btn-outline-secondary ms-2')
            ->content($translator->translate('homecare.offline.view.button'))
            ->href($urlGenerator->generate('inv/guest/offline'))
            ->render()
        . Html::tag('span', '', ['id' => 'homecare-offline-status', 'class' => 'ms-2'])
    : '';

// "Add to Home Screen" install nudge — worker-only, same gating as
// above. Exists because of a real, verified risk (see
// docs/HOMECARE_OFFLINE_PWA_DATA_FLOW_AUGUST_2026.md's "Out of scope"
// section): iOS Safari evicts IndexedDB/Cache Storage after 7 days
// without a visit unless the site is added to the home screen, and
// nothing here previously nudged a worker to do that. Starts fully
// hidden (d-none throughout) — initHomeCareInstallPrompt()
// (src/typescript/homecare-install-prompt.ts) decides at runtime
// whether to reveal it at all, and which of the two message spans
// applies, since that depends on the actual browser/platform.
$homeCareInstallBanner = $worker !== null ? HomeCareInstallBanner::html($translator) : '';

$toolbarString =  new Form()->post(
                $urlGenerator->generate('inv/guest'))->csrf($csrf)->open()
        .  new Div()->addClass('float-start m-3')->content(
                 new H4()
                    ->addClass('me-3 d-inline-block')
                    ->content($translator->translate('invoice')
                )
            .   $toolbarReset
            .   $autoFitColumns
            .   $resetColumnWidths
            .   $runSheetPdf
            .   Button::ascDesc(
                $urlGenerator, 'client_id', 'warning',
                $translator->translate('client'), true)
            .   $bacsButton
            .   $qrButton
            .   $homeCareOfflineButtons
                )->encode(false)->render()
        .  new Form()->close();

$gridSummary = $s->gridSummary(
    $sortedAndPagedPaginator,
    $translator,
    !empty($userInvListLimit) ? $userInvListLimit : 10,
    $translator->translate('invoices'),
    $label,
);

$urlCreator = new UrlCreator($urlGenerator);
$order =  OrderHelper::stringToArray($sortString);
$urlCreator->__invoke([], $order);

echo $homeCareInstallBanner;
echo $startButton;
echo $crewToolbar;

// Per-observer preference (UserInv.sticky_grid_header), not the
// admin-controlled shared 'grid_sticky_header' setting the four
// staff-facing grids (Invoice/Quote/SalesOrder/Product) toggle from the
// navbar's gear dropdown -- see
// docs/STICKY_NAVBAR_AND_GRID_HEADER_SEPTEMBER_2026.md's "per-observer"
// section. This view builds its own GridView directly rather than
// through one of the *ListWidget classes those four use, so the class is
// appended here inline instead of via a withStickyHeader()-style setter;
// the shared '.sticky-grid-header thead th' rule in overrides.css isn't
// scoped to any one #table-id and already matches this grid's own
// bg-info header row (headerRowAttributes below), so no new CSS is needed.
$stickyGridHeaderClass = $userInv->getStickyGridHeader() ? ' sticky-grid-header' : '';

echo GridView::widget()
    ->bodyRowAttributes(['class' => 'align-middle'])
    ->tableAttributes([
        'class' => 'table table-striped text-center h-75 resizable-grid' . $stickyGridHeaderClass,
        'id' => 'table-invoice-guest'])
    ->columns(...$columns)
    ->columnGrouping(true)
    ->dataReader($sortedAndPagedPaginator)
    ->urlCreator($urlCreator)
    // yii-dataview 1.3's accessibility() opt-in (added scope="col"/
    // aria-sort on header cells and aria-current/aria-disabled/aria-label/
    // role="link" on pagination links -- disabled by default, so none of
    // this rendered before enabling it here).
    ->accessibility(true)
    // the up and down symbol will appear at first indicating that the column
    // can be sorted. It also appears in this state if another column has been
    // sorted
    //
    // aria-hidden: purely decorative -- accessibility() above adds the
    // real aria-sort attribute on each sortable <th>, so these glyphs
    // would otherwise be redundant, inconsistently-read Unicode noise on
    // top of a state a screen reader already announces correctly.
    ->sortableHeaderPrepend(
                '<div class="float-end text-secondary text-opacity-50" aria-hidden="true">⭥</div>')
    // the up arrow will appear if column values are ascending
    ->sortableHeaderAscPrepend('<div class="float-end fw-bold" aria-hidden="true">⭡</div>')
    // the down arrow will appear if column values are descending
    ->sortableHeaderDescPrepend('<div class="float-end fw-bold" aria-hidden="true">⭣</div>')
    ->headerRowAttributes(['class' => 'card-header bg-info text-black'])
    ->emptyCell($translator->translate('not.set'))
    // WCAG 1.4.3: plain CSS `red` (#FF0000) on white is ~4.0:1, below
    // AA's 4.5:1 minimum. Bootstrap's own text-danger (#dc3545, ~4.5:1)
    // matches every other "attention" color already used in this grid.
    ->emptyCellAttributes(['class' => 'text-danger'])
    ->id('w9-grid')
    // Drag the slider to move through the pages and the other one to change how many rows a page has, or use the
    // previous and next links. Both slider's handlers are delegated (src/typescript/slider-paginator.ts), the size is
    // saved on this user's own row (userinv/guestlimit), and the grid's layout puts the two together in one box.
    ->paginationWidget(InvsSliderPaging::pagination())
    ->pageSizeConstraint(InvsSliderPaging::sizes($sortedAndPagedPaginator->getPageSize()))
    ->pageSizeWidget(InvsSliderPaging::pageSize(
        InvsSliderPaging::guestListLimitUrl($urlGenerator, $userInv->reqId()),
    ))
    ->pageSizeTemplate(InvsSliderPaging::PAGE_SIZE_TEMPLATE)
    ->layout(InvsSliderPaging::layout())
    ->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
    ->summaryTemplate($gridSummary)
    ->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
    ->noResultsText($translator->translate('no.records'))
    ->toolbar($toolbarString);
?>
<div id="angular-amount-magnifier-app">
    <app-root></app-root>
</div>

<?php
/**
 * InvoiceAmountMagnifier + group-toggle logic moved to the shared
 * src/typescript/list-utils.ts + inv-index.ts (bundled into
 * invoice-typescript-iife.js) — the same code the authenticated
 * inv/index.php page already uses, reached here via
 * InvoiceApp.initInvIndex('table-invoice-guest', ...) self-invoking from
 * index.ts when #table-invoice-guest is present. This also eliminates what
 * was a near-duplicate implementation. script-src no longer needs
 * 'unsafe-inline' for this.
 */

$invStyle = <<<CSS
.amount-magnifiable {
    transition: all 0.25s ease-in-out;
    display: inline-block;
}

.amount-magnifiable:hover {
    cursor: pointer;
}

/* Ensure magnified elements appear above other content */
.amount-magnifiable[style*="z-index: 1000"] {
    z-index: 1000 !important;
    position: relative !important;
}

/* Group Header Styles */
.group-header {
    background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%) !important;
    border-top: 3px solid #495057 !important;
    border-bottom: 1px solid #495057 !important;
}

.group-header td {
    position: sticky;
    top: 0;
    z-index: 10;
}

.group-header:hover {
    background: linear-gradient(135deg, #5a6268 0%, #495057 100%) !important;
}

/* Grouping controls */
.btn-group .form-select {
    border-left: 0;
    border-radius: 0 0.375rem 0.375rem 0;
}

.btn-group label.btn {
    border-right: 0;
    border-radius: 0.375rem 0 0 0.375rem;
}

/* Collapsible group rows */
.group-collapsible {
    cursor: pointer;
    user-select: none;
}

.group-collapsed + tr {
    display: none;
}

/* Group toggle icon animation */
.group-toggle-icon {
    transition: transform 0.3s ease;
}

.group-toggle-icon.bi-chevron-right {
    transform: rotate(0deg);
}

.group-toggle-icon.bi-chevron-down {
    transform: rotate(0deg);
}

/* Add subtle indentation for grouped rows */
.group-header + tr td:first-child {
    border-left: 4px solid #007bff;
}

/* Make invoice rows within groups slightly indented visually */
tbody tr:not(.group-header) {
    background-color: rgba(0, 0, 0, 0.02);
}

tbody tr:not(.group-header):hover {
    background-color: rgba(0, 123, 255, 0.1);
}

/* Sticky group headers when scrolling */
@media (min-width: 768px) {
    .group-header td {
        position: sticky;
        top: 60px; /* Adjust based on your header height */
        z-index: 20;
    }
}

/* Status column tooltip font size - 2x larger */
.label[data-bs-toggle="tooltip"] + .tooltip .tooltip-inner,
.tooltip.show .tooltip-inner {
    font-size: 2em !important;
}

/* ── Filter row: shared styles ── */
.inv-filter {
    font-size: 1rem;
    font-weight: 500;
    max-width: 160px;
    border-left: 4px solid transparent;
    border-radius: 4px;
    padding: 4px 8px;
    width: 100%;
    box-sizing: border-box;
}

/* Colour-coded left border per filter */
#filter-inv-number        { border-left-color: #0d6efd; } /* blue   – invoice #    */
#filter-credit-inv-number { border-left-color: #6610f2; } /* indigo – credit note  */
#filter-status            { border-left-color: #198754; } /* green  – status       */
#filter-client     { border-left-color: #0dcaf0; } /* cyan  – client    */

/* Amount text filters */
.inv-amount-filter {
    font-size: 1rem;
    font-weight: 500;
    text-align: right;
    border-left: 4px solid transparent;
    border-radius: 4px;
    padding: 4px 8px;
    width: 100%;
    box-sizing: border-box;
}

#filter-amount-total   { border-left-color: #20c997; } /* teal   – total   */
#filter-amount-paid    { border-left-color: #198754; } /* green  – paid    */
#filter-amount-balance { border-left-color: #ffc107; } /* amber  – balance */

@media (max-width: 767.98px) {
    .inv-filter, .inv-amount-filter {
        max-width: 100%;
        font-size: 1.1rem;
        padding: 8px 10px;
        display: block;
        margin-bottom: 4px;
    }
}
CSS;

echo Html::style($invStyle);

$filterPromptLabels = json_encode([
    'filter-inv-number'        => '— ' . $translator->translate('number') . ' —',
    'filter-credit-inv-number' => '— ' . $translator->translate(
        'credit.invoice.for.invoice') . ' —',
    'filter-status'            => '— ' . $translator->translate('status') . ' —',
    'filter-client'     => '— ' . $translator->translate('client') . ' —',
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
// Consumed by InvoiceApp.initInvIndex('table-invoice-guest', 'inv-guest-filter-config')
// self-invoking from index.ts — a JSON data-island rather than an
// executable inline <script>, matching inv/index.php's #inv-filter-config
// pattern, so script-src no longer needs 'unsafe-inline' for this.
echo Html::tag('script', $filterPromptLabels, ['type' => 'application/json', 'id' => 'inv-guest-filter-config']);

// Consumed by initHomeCareOffline() (src/typescript/homecare-offline.ts) —
// same JSON-data-island reasoning as inv-guest-filter-config above. Only
// worker-scoped guests ever have the download button this drives, but the
// island itself is harmless to emit unconditionally.
$homeCareOfflineLabels = json_encode([
    'success' => $translator->translate('homecare.offline.download.success'),
    'failed' => $translator->translate('homecare.offline.download.failed'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
echo Html::tag('script', $homeCareOfflineLabels, ['type' => 'application/json', 'id' => 'homecare-offline-i18n']);

// MobilePreviewToggle already instantiated by
// InvoiceApp.initInvIndex('table-invoice-guest', ...) above — was a
// near-duplicate of the same class in src/typescript/inv-index.ts.

if ($viewPayment && $bacsPaymentService->isCompanyPrivateActive()) {
   echo $modalBacsQuickPay;
}
