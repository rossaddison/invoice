<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Widget;

use App\Invoice\Family\FamilyLabel;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\InvSentLog\InvSentLog;
use App\Invoice\DeliveryLocation\DeliveryLocationRepository as DLR;
use App\Invoice\Inv\InvRepository as IR;
use App\Invoice\InvRecurring\InvRecurringRepository as IRR;
use App\Invoice\InvSentLog\InvSentLogRepository as ISLR;
use App\Invoice\Quote\QuoteRepository as QR;
use App\Invoice\SalesOrder\SalesOrderRepository as SOR;
use App\Invoice\Inv\Widget\Trait\InvsCategorySecondaryRunColumnTrait;
use App\Invoice\Inv\Widget\Trait\InvsColumnVisibilityTrait;
use App\Invoice\Inv\Widget\Trait\InvsDoNotSendColumnTrait;
use App\Invoice\Inv\Widget\Trait\InvsDwellingHouseNumberColumnTrait;
use App\Invoice\Inv\Widget\Trait\InvsDwellingPostcodeColumnTrait;
use App\Invoice\Inv\Widget\Trait\InvsEditColumnLookupTrait;
use App\Invoice\Inv\Widget\Trait\InvsWorkerColumnTrait;
use App\Widget\NoOpFilterFactory;
use App\Invoice\Setting\SettingRepository as SR;
use App\Widget\GridComponents;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\I;
use Yiisoft\Html\Tag\Input\Checkbox;
use Yiisoft\Html\Tag\Label;
use Yiisoft\Html\Tag\Span;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\DataView\Filter\Widget\DropdownFilter;
use Yiisoft\Yii\DataView\Filter\Widget\TextInputFilter;
use Yiisoft\Yii\DataView\GridView\Column\ActionButton;
use Yiisoft\Yii\DataView\GridView\Column\ActionColumn;
use Yiisoft\Yii\DataView\GridView\Column\Base\DataContext;
use Yiisoft\Yii\DataView\GridView\Column\CheckboxColumn;
use Yiisoft\Yii\DataView\GridView\Column\ColumnInterface;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;

/**
 * Column builders extracted from InvsListWidget to stay within S1448 (≤ 20 methods)
 * and S138 (≤ 150 lines per function).
 *
 * Methods that share a domain concern are grouped into array-returning helpers
 * (buildSentLogColumns, buildAmountColumns, buildDateColumns,
 * buildOptionalLinkColumns) and spread into the main $columns array.
 */
final class InvsColumnBuilder
{
    use InvsCategorySecondaryRunColumnTrait;
    use InvsColumnVisibilityTrait;
    use InvsDoNotSendColumnTrait;
    use InvsDwellingHouseNumberColumnTrait;
    use InvsDwellingPostcodeColumnTrait;
    use InvsEditColumnLookupTrait;
    use InvsWorkerColumnTrait;

    private const string ROUTE_EDIT          = 'inv/edit';
    private const string FILTER_CLASS        = 'native-reset inv-filter';
    private const string AMOUNT_FILTER_CLASS = 'native-reset inv-amount-filter';
    private const string AMOUNT_FILTER_STYLE =
        'text-align: right; display: block; width: 100%;';
    private const string BDG_TXT_DARK = 'badge bg-warning text-dark';
    private const string BDG_BG_SCS  = 'badge bg-success';

    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly GridComponents $gridComponents,
        private readonly InvsFilterOptions $filterOptions,
        private readonly bool $visible,
        private readonly bool $visibleInvSentLogColumn,
        private readonly string|\Stringable $csrf = '',
    ) {
    }

    /**
     * @return ColumnInterface[]
     */
    public function buildColumns(InvsColumnParams $p): array
    {
        $iR           = $p->iR;
        $irR          = $p->irR;
        $islR         = $p->islR;
        $sR           = $p->sR;
        $dp           = $p->dp;
        $totalAmount  = $p->totalAmount;
        $totalPaid    = $p->totalPaid;
        $totalBalance = $p->totalBalance;
        $t   = $this->translator;
        $ug  = $this->urlGenerator;
        $vis = $this->visible;

        $homeCareEnabled = $sR->getSetting('homecare_auto_invoice_enabled') === '1';
        /** @var list<string> $hiddenColumns */
        $hiddenColumns = array_values(array_filter(explode(
            ',',
            $sR->getSetting('homecare_hidden_inv_columns')
        )));
        $isHidden = fn (string $key): bool =>
            $this->isColumnHidden($key, $homeCareEnabled, $hiddenColumns);

        $columns = [
            $this->buildCheckboxColumn(),
            $this->buildWorkflowTypeColumn(!$isHidden('workflow_type') && !$p->isWindowCleaning()),
            $this->buildEditColumn($sR),
            $this->buildWorkerColumn($p, $homeCareEnabled),
            $this->buildDoNotSendColumn($homeCareEnabled),
            $this->buildPdfEmailColumn(!$isHidden('pdf_email')),
            $this->buildInvNumberColumn(),
            $this->buildFamilyNameColumn(!$isHidden('family_name'), $homeCareEnabled),
            $this->buildDwellingHouseNumberColumn($p->dwR, $homeCareEnabled),
            $this->buildDwellingPostcodeColumn($p->dwR, $homeCareEnabled),
            $this->buildCategorySecondaryRunColumn($p->csR, $homeCareEnabled),
            $this->buildYearMonthColumn(!$isHidden('year_month')),
            $this->buildStatusColumn($iR, $irR, $sR),
            $this->buildQuickPayColumn(!$isHidden('quick_pay')),
            ...$this->buildPaidBalanceColumns($sR, $dp, $totalPaid, $totalBalance),
            $this->buildClientActiveColumn(!$isHidden('client_active')),
            $this->buildCreditNoteColumn($iR, !$isHidden('credit_note')),
            ...$this->buildSentLogColumns($islR),
            new DataColumn(
                property: 'filterClient',
                header: $t->translate('client'),
                content: static fn (Inv $model): string =>
                    Html::encode($model->getClient()?->getClientFullName()),
                encodeContent: false,
                // First DropdownFilter in this app switched from the
                // native-reset class (this app's own CSP workaround,
                // still used by every other filter below) to the vendor's
                // own opt-out mechanism (useInlineJs(false),
                // yiisoft/yii-dataview#355) -- see
                // project_yii_dataview_csp_upstream_resolution memory.
                // Loaded via App\Invoice\Asset\YiiDataViewNoInlineJsAsset,
                // registered in inv/index.php.
                filter: DropdownFilter::widget()
                    ->addAttributes(['id' => 'filter-client', 'name' => 'client_id',
                        'class' => 'inv-filter',
                        'aria-label' => $t->translate('filter.by') . ' ' . $t->translate('client'),
                        'title' => $t->translate('client')])
                    ->optionsData($this->filterOptions->clients)
                    ->useInlineJs(false),
                filterFactory: new NoOpFilterFactory(),
                withSorting: false,
                visible: !$isHidden('client'),
            ),

            new DataColumn(
                'client_number',
                header: $t->translate('client.number'),
                content: static fn (Inv $m): string =>
                    Html::encode($m->getClient()?->getClientNumber()),
                encodeContent: false,
                visible: !$isHidden('client_number')
            ),

            new DataColumn(
                property: 'filterClientAddress1',
                header: $t->translate('street.address'),
                content: static fn (Inv $m): string =>
                    Html::encode($m->getClient()?->getClientAddress1()),
                encodeContent: false,
                filter: TextInputFilter::widget()->addAttributes([
                    'id' => 'filter-address-1', 'class' => self::FILTER_CLASS,
                    'aria-label' => $t->translate('filter.by') . ' ' . $t->translate('street.address'),
                    'title' => $t->translate('street.address'),
                    'placeholder' => $t->translate('street.address')]),
                filterFactory: new NoOpFilterFactory(),
                visible: !$isHidden('client_address_1')
            ),

            new DataColumn(
                'client_address_2',
                header: $t->translate('street.address.2'),
                content: static fn (Inv $m): string =>
                    Html::encode($m->getClient()?->getClientAddress2()),
                encodeContent: false,
                visible: !$isHidden('client_address_2')
            ),

            new DataColumn(
                property: 'filterClientGroup',
                header: $t->translate('client.group'),
                content: static fn (Inv $model): string =>
                    $model->getClient()?->getClientGroup() ?? '',
                filter: DropdownFilter::widget()
                    ->addAttributes(['id' => 'filter-client-group', 'name' => 'number',
                        'class' => self::FILTER_CLASS,
                        'aria-label' => $t->translate('filter.by') . ' ' . $t->translate('client.group'),
                        'title' => $t->translate('client.group')])
                    ->optionsData($this->filterOptions->clientGroup),
                filterFactory: new NoOpFilterFactory(),
                withSorting: false,
                visible: !$isHidden('client_group'),
            ),

            new DataColumn(
                'time_created',
                header: $t->translate('datetime.immutable.time.created'),
                content: static fn (Inv $m): string =>
                    $m->getTimeCreated()->format('H:i:s'),
                visible: $vis && !$isHidden('time_created')
            ),

            ...$this->buildDateColumns(),
            ...$this->buildAmountColumns($sR, $dp, $totalAmount),

            new DataColumn(
                header: '🚚',
                content: static fn (Inv $model): A =>
                    Html::a(
                        Html::tag('i', '', ['class' => 'bi-plus']),
                        $ug->generate(
                            'del/add',
                            ['client_id' => $model->reqClientId()],
                            ['origin' => 'inv', 'origin_id' => $model->reqId(),
                                'action' => 'index']
                        ),
                        [
                            'data-bs-toggle' => 'tooltip',
                            'title' => $t->translate('delivery.add'),
                            'aria-label' => $t->translate('delivery.add'),
                        ]
                    ),
                encodeContent: false,
                visible: $vis && !$isHidden('delivery_add'),
                withSorting: false,
            ),

            $this->buildDeleteColumn($sR, !$isHidden('delete')),
        ];

        array_push($columns, ...$this->buildOptionalLinkColumns($p));

        return $columns;
    }

    // ── Grouped array-returning helpers ───────────────────────────────────────

    /**
     * Sent-log toggle, count, and inline-table columns.
     *
     * @return DataColumn<*>[]
     */
    private function buildSentLogColumns(ISLR $islR): array
    {
        $ug             = $this->urlGenerator;
        $gridComponents = $this->gridComponents;
        $t              = $this->translator;

        $toggleAnchor = (new A())
            ->addAttributes(['type' => 'reset', 'data-bs-toggle' => 'tooltip',
                'title' => $t->translate('hide.or.unhide.columns')])
            ->addClass('btn btn-info me-1 ajax-loader')
            ->content('↔️')
            ->href($ug->generate('setting/toggleinvsentlogcolumn'))
            ->id('btn-all-visible');

        return [
            new DataColumn(
                'invsentlogs',
                header: (new Label())->content('↔️')
                    ->addAttributes(['data-bs-toggle' => 'tooltip', 'title' => 'toggle'])
                    ->render(),
                encodeHeader: false,
                content: static function (Inv $model) use ($islR, $toggleAnchor): string|A {
                    return $islR->repoInvSentLogEmailedCountForEachInvoice(
                        $model->reqId()
                    ) > 0 ? $toggleAnchor : '0 📧';
                },
                encodeContent: false,
            ),
            new DataColumn(
                'invsentlogs',
                header: (new Label())->content('➡️📧')
                    ->addAttributes(['data-bs-toggle' => 'tooltip',
                        'title' => $t->translate('email.logs.with.filter')])
                    ->render(),
                encodeHeader: false,
                content: static function (Inv $model) use ($islR, $ug, $t): string|A {
                    $count = $islR->repoInvSentLogEmailedCountForEachInvoice(
                        $model->reqId()
                    );
                    if ($count > 0) {
                        return (new A())
                            ->addAttributes(['type' => 'reset',
                                'data-bs-toggle' => 'tooltip',
                                'title' => $t->translate('email.logs')])
                            ->addClass('btn btn-success me-1')
                            ->content((string) $count)
                            ->href($ug->generate(
                                'invsentlog/index',
                                [],
                                ['filterInvNumber' => $model->getNumber()]
                            ))
                            ->id('btn-all-visible');
                    }
                    return '0 📧';
                },
                encodeContent: false,
                visible: $this->visible,
            ),
            new DataColumn(
                header: (new Label())->content('|||')
                    ->addAttributes(['data-bs-toggle' => 'tooltip',
                        'title' => $t->translate('email.logs.table')])
                    ->render(),
                encodeHeader: false,
                content: static function (Inv $model) use ($islR, $ug, $gridComponents): string {
                    $modelId     = $model->reqId();
                    $invSentLogs = $islR->repoInvSentLogForEachInvoice($modelId);
                    $model->setInvSentLogs();
                    /** @var InvSentLog $invSentLog */
                    foreach ($invSentLogs as $invSentLog) {
                        $model->addInvSentLog($invSentLog);
                    }
                    return $gridComponents->gridMiniTableOfInvSentLogsForInv(
                        $model,
                        4,
                        $ug
                    );
                },
                visible: $this->visibleInvSentLogColumn,
                encodeContent: false,
            ),
        ];
    }

    /**
     * Total amount column with footer total.
     *
     * @return DataColumn<*>[]
     */
    private function buildAmountColumns(
        SR $sR,
        int $dp,
        float $totalAmount,
    ): array {
        $t = $this->translator;
        return [
            new DataColumn(
                property: 'filterInvAmountTotal',
                header: $t->translate('total') . '➡️' . $sR->getSetting('currency_symbol'),
                content: static function (Inv $model) use ($dp): Label {
                    $total = $model->getInvAmount()->getTotal();
                    return (new Label())
                        ->attributes(['class' => $total > 0.00
                            ? self::BDG_BG_SCS : self::BDG_TXT_DARK])
                        ->content(Html::encode(null !== $total
                            ? number_format($total, $dp)
                            : number_format(0, $dp)));
                },
                encodeContent: false,
                filter: TextInputFilter::widget()->addAttributes([
                    'id' => 'filter-amount-total', 'class' => self::AMOUNT_FILTER_CLASS,
                    'aria-label' => $t->translate('filter.by') . ' ' . $t->translate('total'),
                    'title' => $t->translate('total'),
                    'placeholder' => $t->translate('total')]),
                filterFactory: new NoOpFilterFactory(),
                withSorting: false,
                footer: (new Span())->addClass('inv-footer-amount')
                    ->addAttributes(['style' => self::AMOUNT_FILTER_STYLE])
                    ->content(
                        Html::tag(
                            'small',
                            $t->translate('total') . ':',
                            ['class' => 'inv-footer-label']
                        )
                        . ' ' . $sR->getSetting('currency_symbol')
                        . ' ' . number_format($totalAmount, $dp)
                    )
                    ->encode(false)->render(),
            ),
        ];
    }

    /**
     * Paid and balance columns — placed adjacent to Quick Pay in the grid.
     *
     * @return DataColumn<*>[]
     */
    private function buildPaidBalanceColumns(
        SR $sR,
        int $dp,
        float $totalPaid,
        float $totalBalance,
    ): array {
        $t = $this->translator;
        return [
            new DataColumn(
                property: 'filterInvAmountPaid',
                header: $t->translate('paid') . '➡️' . $sR->getSetting('currency_symbol'),
                content: static function (Inv $model) use ($dp, $t): Label {
                    $paid  = $model->getInvAmount()->getPaid();
                    $value = (null !== $paid && $paid > 0.00) ? $paid : 0.00;
                    $isUnderpaid = $model->getInvAmount()->getPaid()
                        < $model->getInvAmount()->getTotal();
                    $class = $isUnderpaid ? 'badge bg-danger' : self::BDG_BG_SCS;
                    // WCAG 1.4.1: color alone used to distinguish underpaid vs
                    // fully-paid used to be the only differentiator between two
                    // badges showing the same kind of value -- an icon + title
                    // now carry that distinction too, not just the badge color.
                    $icon  = $isUnderpaid ? '⚠️ ' : '✅ ';
                    $title = $isUnderpaid ? $t->translate('unpaid') : $t->translate('paid');
                    return (new Label())
                        ->attributes([
                            'class' => $class,
                            'data-bs-toggle' => 'tooltip',
                            'title' => $title,
                        ])
                        ->content($icon . Html::encode(number_format($value, $dp)));
                },
                encodeContent: false,
                filter: TextInputFilter::widget()->addAttributes([
                    'id' => 'filter-amount-paid', 'class' => self::AMOUNT_FILTER_CLASS,
                    'aria-label' => $t->translate('filter.by') . ' ' . $t->translate('paid'),
                    'title' => $t->translate('paid'),
                    'placeholder' => $t->translate('paid')]),
                filterFactory: new NoOpFilterFactory(),
                withSorting: false,
                footer: (new Span())->addClass('inv-footer-amount')
                    ->addAttributes(['style' => self::AMOUNT_FILTER_STYLE])
                    ->content(
                        Html::tag(
                            'small',
                            $t->translate('paid') . ':',
                            ['class' => 'inv-footer-label']
                        )
                        . ' ' . $sR->getSetting('currency_symbol')
                        . ' ' . number_format($totalPaid, $dp)
                    )
                    ->encode(false)->render(),
            ),
            new DataColumn(
                property: 'filterInvAmountBalance',
                header: $t->translate('balance') . '➡️' . $sR->getSetting('currency_symbol'),
                content: static function (Inv $model) use ($dp): Label {
                    $bal   = $model->getInvAmount()->getBalance();
                    $value = (null !== $bal && $bal > 0.00) ? $bal : 0.00;
                    return (new Label())
                        ->attributes(['class' => $bal > 0.00
                            ? self::BDG_BG_SCS : self::BDG_TXT_DARK])
                        ->content(Html::encode(number_format($value, $dp)));
                },
                encodeContent: false,
                filter: TextInputFilter::widget()->addAttributes([
                    'id' => 'filter-amount-balance', 'class' => self::AMOUNT_FILTER_CLASS,
                    'aria-label' => $t->translate('filter.by') . ' ' . $t->translate('balance'),
                    'title' => $t->translate('balance'),
                    'placeholder' => $t->translate('balance')]),
                filterFactory: new NoOpFilterFactory(),
                withSorting: false,
                footer: (new Span())->addClass('inv-footer-amount')
                    ->addAttributes(['style' => self::AMOUNT_FILTER_STYLE])
                    ->content(
                        Html::tag(
                            'small',
                            $t->translate('balance') . ':',
                            ['class' => 'inv-footer-label']
                        )
                        . ' ' . $sR->getSetting('currency_symbol')
                        . ' ' . number_format($totalBalance, $dp)
                    )
                    ->encode(false)->render(),
            ),
        ];
    }

    /**
     * Date-modified and date-due columns.
     *
     * @return DataColumn<*>[]
     */
    private function buildDateColumns(): array
    {
        $t = $this->translator;
        return [
            new DataColumn(
                'date_modified',
                header: $t->translate('datetime.immutable.date.modified'),
                content: static function (Inv $m) use ($t): Label {
                    // LooseEqualityComparison
                    $isModified = $m->getDateModified()->format('U.u')
                        !== $m->getDateCreated()->format('U.u');
                    $cls = $isModified ? 'badge bg-danger' : self::BDG_BG_SCS;
                    // WCAG 1.4.1: the badge color used to be the only cue that
                    // this invoice was edited after creation -- an icon + title
                    // now carry that too.
                    $icon = $isModified ? '✏️ ' : '';
                    $attributes = ['class' => $cls];
                    if ($isModified) {
                        $attributes['data-bs-toggle'] = 'tooltip';
                        $attributes['title'] = $t->translate('datetime.immutable.date.modified');
                    }
                    return (new Label())
                        ->attributes($attributes)
                        ->content($icon . Html::encode($m->getDateModified()->format('Y-m-d')));
                },
                encodeContent: false,
                visible: $this->visible
            ),
            new DataColumn(
                'date_due',
                header: $t->translate('due.date'),
                content: static function (Inv $m) use ($t): Label {
                    $now = new \DateTimeImmutable('now');
                    $due = $m->getDateDue();
                    $isOverdue = $due <= $now;
                    // WCAG 1.4.1: same fix as date_modified above -- badge
                    // color was the sole indicator of "overdue".
                    $icon = $isOverdue ? '⏰ ' : '';
                    $attributes = ['class' => $due > $now
                            ? self::BDG_BG_SCS : self::BDG_TXT_DARK];
                    if ($isOverdue) {
                        $attributes['data-bs-toggle'] = 'tooltip';
                        $attributes['title'] = $t->translate('overdue');
                    }
                    return (new Label())
                        ->attributes($attributes)
                        ->content($icon . Html::encode($due->format('Y-m-d')));
                },
                encodeContent: false,
                withSorting: true,
                visible: $this->visible
            ),
        ];
    }

    /**
     * Quote-link, sales-order-link, and delivery-location columns — only added
     * when the matching repository is present in InvsColumnParams, and (quote and sales order) when the install
     * is not a window-cleaning business.
     *
     * @return DataColumn<*>[]
     */
    private function buildOptionalLinkColumns(InvsColumnParams $p): array
    {
        $cols = [];
        $showQuoteAndSalesOrder = !$p->isWindowCleaning();
        if ($p->qR !== null && $showQuoteAndSalesOrder) {
            $cols[] = $this->buildQuoteLinkColumn($p->qR);
        }
        if ($p->soR !== null && $showQuoteAndSalesOrder) {
            $cols[] = $this->buildSoLinkColumn($p->soR);
        }
        if ($p->dlR !== null) {
            $dlR    = $p->dlR;
            $t      = $this->translator;
            $vis    = $this->visible;
            $cols[] = new DataColumn(
                'delivery_location_id',
                header: $t->translate('delivery.location.global.location.number'),
                content: static function (Inv $model) use ($dlR): string {
                    $dlId = $model->getDeliveryLocationId();
                    $dl   = ($dlId !== null && $dlR->repoCount($dlId) > 0)
                        ? $dlR->repoDeliveryLocationquery($dlId)
                        : null;
                    return null !== $dl
                        ? Html::encode($dl->getGlobalLocationNumber())
                        : '';
                },
                encodeContent: false,
                visible: $vis,
                withSorting: false,
            );
        }
        return $cols;
    }

    /** @return DataColumn<*> */
    private function buildQuoteLinkColumn(QR $qR): DataColumn
    {
        $ug = $this->urlGenerator;
        $t  = $this->translator;
        return new DataColumn(
            'quote_id',
            header: $t->translate('quote.number.status'),
            content: static function (Inv $model) use ($qR, $ug): string|A {
                $quoteId = (int) $model->getQuoteId();
                $quote   = $qR->repoQuoteUnloadedquery($quoteId);
                if (null !== $quote) {
                    $statusId = $quote->reqStatusId();
                    return Html::a(
                        ($quote->getNumber() ?? '#') . ' '
                            . $qR->getSpecificStatusArrayLabel((string) $statusId),
                        $ug->generate('quote/view', ['id' => $quoteId]),
                        ['style' => 'text-decoration:none',
                            'class' => 'label '
                                . $qR->getSpecificStatusArrayClass((string) $statusId)],
                    );
                }
                return '';
            },
            visible: $this->visible,
            withSorting: false,
        );
    }

    /** @return DataColumn<*> */
    private function buildSoLinkColumn(SOR $soR): DataColumn
    {
        $ug = $this->urlGenerator;
        $t  = $this->translator;
        return new DataColumn(
            'so_id',
            header: $t->translate('salesorder.number.status'),
            content: static function (Inv $model) use ($soR, $ug): string|A {
                $soId = $model->getSoId();
                $so   = $soR->repoSalesOrderUnloadedquery((int) $soId);
                if (null !== $so) {
                    $statusId = $so->getStatusId();
                    if (null !== $statusId) {
                        return Html::a(
                            ($so->getNumber() ?? '#') . ' '
                                . $soR->getSpecificStatusArrayLabel((string) $statusId),
                            $ug->generate('salesorder/view', ['id' => $soId]),
                            ['style' => 'text-decoration:none',
                                'class' => 'label '
                                    . $soR->getSpecificStatusArrayClass($statusId)],
                        );
                    }
                }
                return '';
            },
            visible: $this->visible,
            withSorting: false,
        );
    }

    // ── Individual column builders ────────────────────────────────────────────

    /** @return DataColumn<*> */
    private function buildWorkflowTypeColumn(bool $visible = true): DataColumn
    {
        $t = $this->translator;
        return new DataColumn(
            header: (new Label())->content('🔀')
                ->addAttributes(['data-bs-toggle' => 'tooltip',
                    'title' => $t->translate('invoice') . ' / '
                        . $t->translate('quote') . ' → '
                        . $t->translate('salesorder') . ' → '
                        . $t->translate('invoice')])
                ->render(),
            encodeHeader: false,
            content: static function (Inv $model) use ($t): string {
                if (($model->getSoId() ?? 0) > 0) {
                    return '<span class="badge bg-primary" data-bs-toggle="tooltip" title="'
                        . Html::encode(
                            $t->translate('quote') . ' → '
                            . $t->translate('salesorder') . ' → '
                            . $t->translate('invoice')
                            . ' (' . $t->translate('peppol') . ')'
                        )
                        . '">🔀</span>';
                }
                if (($model->getQuoteId() ?? 0) > 0) {
                    return '<span class="badge bg-info text-dark" data-bs-toggle="tooltip" title="'
                        . Html::encode(
                            $t->translate('quote') . ' → '
                            . $t->translate('invoice')
                        )
                        . '">💬→📄</span>';
                }
                return '<span class="badge bg-secondary" data-bs-toggle="tooltip" title="'
                    . Html::encode($t->translate('invoice'))
                    . '">📄</span>';
            },
            encodeContent: false,
            withSorting: false,
            visible: $visible,
        );
    }

    /** @return DataColumn<*> */
    private function buildFamilyNameColumn(bool $visible = true, bool $homeCare = false): DataColumn
    {
        $t = $this->translator;
        return new DataColumn(
            property: 'filterFamilyName',
            header: FamilyLabel::translate($t, 'family.name', $homeCare),
            content: static fn (Inv $model): string => $model->getFirstItemFamilyName(),
            encodeContent: false,
            filter: DropdownFilter::widget()
                ->addAttributes(['id' => 'filter-family-name', 'name' => 'number',
                    'class' => self::FILTER_CLASS,
                    'aria-label' => $t->translate('filter.by') . ' ' . FamilyLabel::translate($t, 'family.name', $homeCare),
                    'title' => FamilyLabel::translate($t, 'family.name', $homeCare)])
                ->optionsData($this->filterOptions->familyName),
            filterFactory: new NoOpFilterFactory(),
            withSorting: false,
            visible: $visible,
        );
    }

    /** @return DataColumn<*> */
    private function buildYearMonthColumn(bool $visible = true): DataColumn
    {
        $t      = $this->translator;
        $header = $t->translate(
            'datetime.immutable.date.created.mySql.format.year.month.filter'
        );
        return new DataColumn(
            property: 'filterDateCreatedYearMonth',
            header: $header,
            content: static fn (Inv $model): string =>
                $model->getDateCreated()->format('Y-m-d'),
            filter: DropdownFilter::widget()
                ->addAttributes(['id' => 'filter-year-month', 'name' => 'number',
                    'class' => self::FILTER_CLASS,
                    'aria-label' => $t->translate('filter.by') . ' ' . $header,
                    'title' => $header])
                ->optionsData($this->filterOptions->yearMonth),
            filterFactory: new NoOpFilterFactory(),
            withSorting: false,
            visible: $this->visible && $visible,
        );
    }

    /** @return DataColumn<*> */
    private function buildClientActiveColumn(bool $visible = true): DataColumn
    {
        $ug = $this->urlGenerator;
        $t  = $this->translator;
        return new DataColumn(
            header: (new Label())->content('🔛️')
                ->addAttributes(['data-bs-toggle' => 'tooltip',
                    'title' => $t->translate('active')])
                ->render(),
            encodeHeader: false,
            property: 'id',
            content: static function (Inv $model) use ($ug, $t): A {
                $isActive = $model->getClient()?->getClientActive();
                $label = $t->translate('edit') . ' ' . $t->translate('client')
                    . ' (' . $t->translate('active') . ': '
                    . ($isActive ? '✅' : '❌') . ')';
                return (new A())
                    ->addAttributes([
                        'style' => 'text-decoration:none',
                        'data-bs-toggle' => 'tooltip',
                        'title' => $label,
                        'aria-label' => $label,
                    ])
                    ->href($ug->generate('client/edit', [
                        'id' => $model->getClient()?->reqId(), 'origin' => 'inv',
                    ]))
                    ->content($isActive ? '✅' : '❌');
            },
            visible: $visible,
        );
    }

    private function buildCheckboxColumn(): CheckboxColumn
    {
        $t = $this->translator;
        return new CheckboxColumn(
            content: static function (Checkbox $input, DataContext $context) use ($t): string {
                $inv = $context->data;
                if (!$inv instanceof Inv) {
                    return '';
                }
                $id = $inv->reqId();
                return $input
                    ->addAttributes([
                        'id'             => $id,
                        'name'           => 'checkbox[]',
                        'data-bs-toggle' => 'tooltip',
                        // LooseEqualityComparison
                        'title'          => (float) $inv->getInvAmount()
                            ->getTotal() === 0.0
                            ? $t->translate(
                                'index.checkbox.add.some.items.to.enable'
                            )
                            : '',
                    ])
                    ->value($id)
                    ->disabled($inv->getInvAmount()->getTotal() > 0 ? false : true)
                    ->render();
            },
            multiple: true,
        );
    }

    private function buildEditColumn(SR $sR): ActionColumn
    {
        $ug = $this->urlGenerator;
        $t  = $this->translator;
        return new ActionColumn(
            header: '',
            before: Html::openTag('div', ['class' => 'btn-group', 'role' => 'group']),
            after:  Html::closeTag('div'),
            buttons: [
                new ActionButton(
                    content: static function (Inv $inv) use ($sR): string {
                        $ro  = $inv->getIsReadOnly() ? 'true' : 'false';
                        $dRO = $sR->getSetting('disable_read_only');
                        $st  = (string) $inv->reqStatusId();
                        return self::lookupString(
                            [
                            'false' => ['0' => ['1' => '✎'], '1' => ['1' => '❗✎']],
                            'true'  => ['0' => ['2' => '🚫'], '1' => ['2' => '❗']],
                        ],
                            $ro,
                            $dRO,
                            $st,
                            '🚫',
                        );
                    },
                    url: static function (Inv $inv) use ($sR, $ug): string {
                        $ro  = $inv->getIsReadOnly() ? 'true' : 'false';
                        $dRO = $sR->getSetting('disable_read_only');
                        $st  = (string) $inv->reqStatusId();
                        $id  = $inv->reqId();
                        $url = $ug->generate(self::ROUTE_EDIT, ['id' => $id]);
                        return self::lookupString(
                            [
                            'false' => ['0' => ['1' => $url], '1' => ['1' => $url]],
                            'true'  => ['0' => ['2' => ''], '1' => ['2' => $url]],
                        ],
                            $ro,
                            $dRO,
                            $st,
                            '',
                        );
                    },
                    attributes: static function (Inv $inv) use ($sR, $t): array {
                        $ro  = $inv->getIsReadOnly() ? 'true' : 'false';
                        $dRO = $sR->getSetting('disable_read_only');
                        $st  = (string) $inv->reqStatusId();
                        return self::lookupAttributes(
                            [
                            'false' => [
                                '0' => ['1' => ['data-bs-toggle' => 'tooltip',
                                    'title' => $t->translate('edit'),
                                    'class' => 'btn btn-outline-warning btn-sm']],
                                '1' => ['1' => ['data-bs-toggle' => 'tooltip',
                                    'title' => $t->translate(
                                        'security.disable.read.only.true.draft.check.and.mark'
                                    ),
                                    'class' => 'btn btn-warning btn-sm']],
                            ],
                            'true' => [
                                '0' => ['2' => ['data-bs-toggle' => 'tooltip',
                                    'title' => $t->translate('sent'),
                                    'disabled' => 'disabled',
                                    'aria-disabled' => 'true',
                                    'class' => 'btn btn-secondary btn-sm disabled',
                                    'style' => 'pointer-events:none']],
                                '1' => ['2' => ['data-bs-toggle' => 'tooltip',
                                    'title' => $t->translate(
                                        'security.disable.read.only.true.sent.check.and.mark'
                                    ),
                                    'class' => 'btn btn-outline-danger btn-sm']],
                            ],
                        ],
                            $ro,
                            $dRO,
                            $st,
                            [],
                        );
                    },
                ),
            ],
        );
    }

    private function buildPdfEmailColumn(bool $visible = true): ActionColumn
    {
        $ug = $this->urlGenerator;
        $t  = $this->translator;
        return new ActionColumn(
            header: '',
            // No id: this string is reused for every row (see RowActionsDropdown's
            // docblock). It also used to carry 'data-toggle' (Bootstrap 4), so it
            // never opened; 'data-bs-toggle' and an accessible name are in the helper.
            before: RowActionsDropdown::open($t->translate('download.pdf') . ' / ' . $t->translate('email')),
            buttons: [
                new ActionButton(
                    url: static fn (Inv $inv): string =>
                        $ug->generate('inv/pdfDashboardExcludeCf', ['id' => $inv->reqId()]),
                    attributes: ['data-bs-toggle' => 'tooltip', 'target' => '_blank',
                        'title' => $t->translate('download.pdf'),
                        'class' => 'bi bi-file-pdf btn btn-outline-danger btn-sm dropdown-item'],
                ),
                new ActionButton(
                    url: static fn (Inv $inv): string =>
                        $ug->generate('inv/pdfDashboardIncludeCf', ['id' => $inv->reqId()]),
                    attributes: ['data-bs-toggle' => 'tooltip', 'target' => '_blank',
                        'title' => $t->translate('download.pdf') . '➡️'
                            . $t->translate('custom.field'),
                        'class' => 'bi bi-file-pdf-fill btn btn-danger btn-sm dropdown-item'],
                ),
                new ActionButton(
                    content: '📨',
                    url: static function (Inv $inv) use ($ug): string {
                        return $inv->reqStatusId() !== 1
                            ? $ug->generate('inv/emailStage0', ['id' => $inv->reqId()])
                            : '';
                    },
                    attributes: ['data-bs-toggle' => 'tooltip',
                        'title' => $t->translate('email.warning.draft'),
                        'class' => 'btn btn-outline-primary btn-lg dropdown-item'],
                ),
            ],
            after: Html::closeTag('div') . Html::closeTag('div') . Html::closeTag('div'),
            visible: $visible,
        );
    }

    private function buildDeleteColumn(SR $sR, bool $visible = true): ActionColumn
    {
        $ug = $this->urlGenerator;
        $t  = $this->translator;
        return new ActionColumn(
            header: '🗑️',
            before: Html::openTag('div', ['class' => 'btn-group', 'role' => 'group']),
            after:  Html::closeTag('div'),
            buttons: [
                new ActionButton(
                    content: '🗑️',
                    url: static function (Inv $inv) use ($sR, $ug): string {
                        return $inv->getIsReadOnly() === false
                            && $sR->getSetting('disable_read_only') === '0'
                            && $inv->getSoId() === null
                            && $inv->getQuoteId() === null
                            ? $ug->generate('inv/delete', ['id' => $inv->reqId()])
                            : '';
                    },
                    attributes: static function (Inv $inv) use ($sR, $t): array {
                        if ($inv->getIsReadOnly() === false
                            && $sR->getSetting('disable_read_only') === '0'
                            && $inv->getSoId() === null
                            && $inv->getQuoteId() === null) {
                            return ['data-bs-toggle' => 'tooltip',
                                'title' => $t->translate('delete'),
                                'class' => 'btn btn-outline-danger btn-sm',
                                'data-confirm' => $t->translate('delete.record.warning')];
                        }
                        return ['data-bs-toggle' => 'tooltip',
                            'title' => $t->translate('delete'),
                            'disabled' => 'disabled', 'aria-disabled' => 'true',
                            'class' => 'btn btn-secondary btn-sm disabled',
                            'style' => 'pointer-events:none'];
                    },
                ),
            ],
            visible: $this->visible && $visible,
        );
    }

    /** @return DataColumn<*> */
    private function buildInvNumberColumn(): DataColumn
    {
        $ug = $this->urlGenerator;
        $t  = $this->translator;
        return new DataColumn(
            property: 'filterInvNumber',
            header: $t->translate('number'),
            content: static function (Inv $model) use ($ug): A {
                // Family name already has its own grid column, so only the item's
                // product name goes in the tooltip — the button itself stays a
                // single line instead of wrapping across 2-3 lines in a narrow column.
                return (new A())
                    ->addAttributes([
                        'class' => 'btn btn-primary btn-lg',
                        'style' => 'text-decoration:none',
                        'data-bs-toggle' => 'tooltip',
                        'title' => $model->getFirstItemProductName()
                            . ' '
                            . $model->getDateSupplied()->format('l, j, F')
                            . ' '
                            . ($model->getNote() ?? '')
                    ])
                    ->content($model->getNumber() ?? '#')
                    ->href($ug->generate('inv/view', ['id' => $model->reqId()]));
            },
            encodeContent: false,
            filter: DropdownFilter::widget()
                ->addAttributes(['id' => 'filter-inv-number', 'name' => 'number',
                    'class' => self::FILTER_CLASS,
                    'aria-label' => $t->translate('filter.by') . ' ' . $t->translate('number'),
                    'title' => $t->translate('number')])
                ->optionsData($this->filterOptions->invNumber),
            filterFactory: new NoOpFilterFactory(),
            withSorting: false,
        );
    }

    /** @return DataColumn<*> */
    private function buildStatusColumn(IR $iR, IRR $irR, SR $sR): DataColumn
    {
        $t      = $this->translator;
        $header = '<span data-bs-toggle="tooltip" data-bs-html="false" title="'
            . Html::encode(
                '🌎 ' . $t->translate('all')
                . '<br/>🗋 ' . $t->translate('draft')
                . '<br/>📨 ' . $t->translate('sent')
                . '<br/>👀 ' . $t->translate('viewed')
                . '<br/>😀 ' . $t->translate('paid')
                . '<br/>🏦 ' . $t->translate('overdue')
                . '<br/>📋 ' . $t->translate('unpaid')
                . '<br/>📃 ' . $t->translate('reminder')
                . '<br/>📄 ' . $t->translate('letter')
                . '<br/>⚖️ ' . $t->translate('claim')
                . '<br/>🏛️ ' . $t->translate('judgement')
                . '<br/>👮 ' . $t->translate('enforcement')
                . '<br/>🛑️ ' . $t->translate('credit.invoice.for.invoice')
                . '<br/>❎ ' . $t->translate('loss')
            )
            . '">📊 ' . $t->translate('status') . '</span>';
        return new DataColumn(
            property: 'filterStatus',
            header: $header,
            encodeHeader: false,
            content: static function (Inv $model) use ($iR, $irR, $sR, $t): string {
                $statusId = $model->reqStatusId();
                $paid     = $model->getInvAmount()->getPaid() ?? 0.0;
                $total    = $model->getInvAmount()->getTotal() ?? 0.0;
                if ($total > 0.0 && $paid >= $total && $statusId !== 4) {
                    $statusId = 4;
                }
                $emoji    = $iR->getSpecificStatusArrayEmoji($statusId);
                $label    = $iR->getSpecificStatusArrayLabel((string) $statusId);
                if ($model->getIsReadOnly()
                    // LooseEqualityComparison
                    && $sR->getSetting('disable_read_only') === '0') {
                    $label .= ' 🚫';
                }
                if ($irR->repoCount($model->reqId()) > 0) {
                    $label .= ' ' . $t->translate('recurring') . ' 🔄';
                }
                return '<span data-bs-toggle="tooltip" title="'
                    . Html::encode($label) . '" class="badge text-bg-'
                    . $iR->getSpecificStatusArrayClass($statusId) . '">'
                    . $emoji . Html::encode($label) . '</span>';
            },
            filter: DropdownFilter::widget()
                ->addAttributes(['id' => 'filter-status', 'name' => 'status',
                    'class' => self::FILTER_CLASS,
                    'aria-label' => $t->translate('filter.by') . ' ' . $t->translate('status'),
                    'title' => $t->translate('status')])
                ->optionsData($this->filterOptions->status),
            filterFactory: new NoOpFilterFactory(),
            encodeContent: false,
            withSorting: false,
            visible: $this->visible,
        );
    }

    /** @return DataColumn<*> */
    private function buildCreditNoteColumn(IR $iR, bool $visible = true): DataColumn
    {
        $ug = $this->urlGenerator;
        $t  = $this->translator;
        return new DataColumn(
            header: (new Label())->content('💳')
                ->addAttributes(['data-bs-toggle' => 'tooltip',
                    'title' => $t->translate('credit.invoice.for.invoice')])
                ->render(),
            encodeHeader: false,
            property: 'filterCreditInvNumber',
            content: static function (Inv $model) use ($iR, $ug): A {
                $parentId = $model->getCreditinvoiceParentId();
                if ($parentId !== null) {
                    $parent = $iR->repoInvUnLoadedquery($parentId);
                    if (null !== $parent) {
                        return (new A())
                            ->addAttributes(['style' => 'text-decoration:none'])
                            ->content(($parent->getNumber() ?? '#') . '💳')
                            ->href($ug->generate('inv/view', ['id' => $parentId]));
                    }
                }
                // WCAG 2.4.4/4.1.2: href('') made this a real, focusable
                // link to the current page with no visible content and no
                // purpose. href(null) omits the attribute entirely, so it
                // renders as a plain, inert <a> outside the tab order.
                return (new A())->content('')->href(null);
            },
            encodeContent: false,
            filter: DropdownFilter::widget()
                ->addAttributes(['id' => 'filter-credit-inv-number',
                    'class' => self::FILTER_CLASS,
                    'aria-label' => $t->translate('filter.by') . ' '
                        . $t->translate('credit.invoice.for.invoice'),
                    'title' => $t->translate('credit.invoice.for.invoice')])
                ->optionsData($this->filterOptions->creditInvNumber),
            filterFactory: new NoOpFilterFactory(),
            withSorting: false,
            visible: $this->visible && $visible,
        );
    }
}
