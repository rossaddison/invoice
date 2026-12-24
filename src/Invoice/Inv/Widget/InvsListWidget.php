<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Widget;

use App\Infrastructure\Persistence\Inv\Inv;
use App\Invoice\CategorySecondary\CategorySecondaryRepository as CSR;
use App\Invoice\DeliveryLocation\DeliveryLocationRepository as DLR;
use App\Invoice\Dwelling\DwellingRepository as DwR;
use App\Invoice\EmailTemplate\EmailTemplateRepository as ETR;
use App\Invoice\FromDropDown\FromDropDownRepository as FDR;
use App\Invoice\Inv\InvRepository as IR;
use App\Invoice\InvRecurring\InvRecurringRepository as IRR;
use App\Invoice\InvSentLog\InvSentLogRepository as ISLR;
use App\Invoice\Quote\QuoteRepository as QR;
use App\Invoice\SalesOrder\SalesOrderRepository as SOR;
use App\Invoice\Setting\SettingRepository as SR;
use App\Invoice\Worker\WorkerRepository as WR;
use App\Invoice\Inv\Widget\Trait\InvsAllocationCellTrait;
use App\Widget\GridComponents;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Reader\Iterable\IterableDataReader;
use Yiisoft\Data\Reader\OrderHelper;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Widget\Widget;
use Yiisoft\Yii\DataView\GridView\Column\ColumnInterface;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;
use Yiisoft\Yii\DataView\YiiRouter\UrlParameterProvider;

/**
 * Renders the paginated invoice grid.
 *
 * Column building is delegated to InvsColumnBuilder, group-by logic to
 * InvsGroupingHelper, and the toolbar to InvsToolbar — keeping this class
 * within the S1448 limit of 20 methods.
 *
 * The seven dropdown-filter option arrays are bundled into a single
 * InvsFilterOptions value object passed via withFilterOptions().
 */
final class InvsListWidget extends Widget
{
    use InvsAllocationCellTrait;

    private const string DOM_ID = 'InvsGridView';

    /** @var OffsetPaginator<array-key, array|object> */
    private ?OffsetPaginator $paginator = null;
    private ?IR $iR = null;
    private ?IRR $irR = null;
    private ?ISLR $islR = null;
    private ?QR $qR = null;
    private ?SOR $soR = null;
    private ?DLR $dlR = null;
    private ?SR $sR = null;
    private ?ETR $etR = null;
    private ?FDR $fdR = null;
    private ?WR $wR = null;
    private ?CSR $csR = null;
    private ?DwR $dwR = null;
    private string|\Stringable $csrf = '';
    private int $decimalPlaces = 2;
    private bool $visible = false;
    private bool $visibleInvSentLogColumn = false;
    private string $groupBy = 'none';
    private int $clientCount = 0;
    private string $gridSummary = '';
    private string $sortString = '-id';
    private ?InvsFilterOptions $filterOptions = null;
    private bool $stickyHeader = false;

    public function __construct(
        private readonly CurrentRoute $currentRoute,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly TranslatorInterface $translator,
        private readonly GridComponents $gridComponents,
    ) {
    }

    // -------------------------------------------------------------------------
    // Immutable setters
    // -------------------------------------------------------------------------

    /** @param OffsetPaginator<array-key, array|object> $paginator */
    public function withPaginator(OffsetPaginator $paginator): static
    {
        $new = clone $this;
        $new->paginator = $paginator;
        return $new;
    }

    public function withIR(IR $iR): static
    {
        $new = clone $this;
        $new->iR = $iR;
        return $new;
    }

    public function withLogRepositories(IRR $irR, ISLR $islR): static
    {
        $new = clone $this;
        $new->irR  = $irR;
        $new->islR = $islR;
        return $new;
    }

    public function withRelationRepositories(?QR $qR = null, ?SOR $soR = null, ?DLR $dlR = null): static
    {
        $new = clone $this;
        $new->qR  = $qR;
        $new->soR = $soR;
        $new->dlR = $dlR;
        return $new;
    }

    public function withSR(SR $sR): static
    {
        $new = clone $this;
        $new->sR = $sR;
        return $new;
    }

    public function withEmailRepositories(ETR $etR, FDR $fdR): static
    {
        $new = clone $this;
        $new->etR = $etR;
        $new->fdR = $fdR;
        return $new;
    }

    public function withWorkerRepository(WR $wR): static
    {
        $new = clone $this;
        $new->wR = $wR;
        return $new;
    }

    public function withCategorySecondaryRepository(CSR $csR): static
    {
        $new = clone $this;
        $new->csR = $csR;
        return $new;
    }

    public function withDwellingRepository(DwR $dwR): static
    {
        $new = clone $this;
        $new->dwR = $dwR;
        return $new;
    }

    public function withCsrf(string|\Stringable $csrf): static
    {
        $new = clone $this;
        $new->csrf = $csrf;
        return $new;
    }

    public function withDecimalPlaces(int $decimalPlaces): static
    {
        $new = clone $this;
        $new->decimalPlaces = $decimalPlaces;
        return $new;
    }

    public function withVisible(bool $visible): static
    {
        $new = clone $this;
        $new->visible = $visible;
        return $new;
    }

    public function withVisibleInvSentLogColumn(bool $visible): static
    {
        $new = clone $this;
        $new->visibleInvSentLogColumn = $visible;
        return $new;
    }

    public function withGroupBy(string $groupBy): static
    {
        $new = clone $this;
        $new->groupBy = $groupBy;
        return $new;
    }

    public function withClientCount(int $clientCount): static
    {
        $new = clone $this;
        $new->clientCount = $clientCount;
        return $new;
    }

    /**
     * $stickyHeader: the shared 'grid_sticky_header' setting, toggled from
     * the navbar's gear dropdown (SettingToggleController::gridStickyHeader(),
     * not the Settings tab form) and applied uniformly across every grid
     * that supports it (Invoice/Quote/SalesOrder/Product). Adds a
     * 'sticky-grid-header' class to the table element; the actual
     * position:sticky rule lives in src/Invoice/Asset/invoice/css/
     * overrides.css, generic across all of them rather than scoped to
     * #table-invoice specifically. Bundled onto this setter rather than
     * its own withStickyHeader() to stay within this class's own
     * 20-method S1448 limit (see class docblock).
     */
    public function withGridDisplayOptions(
        string $gridSummary,
        string $sortString,
        bool $stickyHeader = false,
    ): static {
        $new = clone $this;
        $new->gridSummary  = $gridSummary;
        $new->sortString   = $sortString;
        $new->stickyHeader = $stickyHeader;
        return $new;
    }

    public function withFilterOptions(InvsFilterOptions $filterOptions): static
    {
        $new = clone $this;
        $new->filterOptions = $filterOptions;
        return $new;
    }

    // -------------------------------------------------------------------------
    // Render
    // -------------------------------------------------------------------------

    #[\Override]
    public function render(): string
    {
        if ($this->paginator === null || $this->iR === null
            || $this->irR === null || $this->islR === null || $this->sR === null
            || $this->etR === null || $this->fdR === null || $this->wR === null
            || $this->csR === null || $this->dwR === null) {
            return '';
        }

        $groupBy        = $this->groupBy;
        $enableGrouping = $groupBy !== 'none';

        $htmxAttrs = [
            'hx-indicator'   => '#' . self::DOM_ID,
            'hx-target'      => '#' . self::DOM_ID,
            'hx-replace-url' => 'true',
            'hx-swap'        => 'outerHTML',
        ];

        // The slider moves through the pages by dragging, the links by one page, and both swap the grid in place
        // like the rest of this widget's links do (see InvsSliderPaging and src/typescript/slider-paginator.ts).
        $pagination = InvsSliderPaging::pagination(
            ['hx-boost' => 'true', ...$htmxAttrs],
            ['data-hx-target' => '#' . self::DOM_ID, 'data-hx-swap' => 'outerHTML'],
        );

        $urlCreator = new UrlCreator($this->urlGenerator);
        $urlCreator->__invoke([], OrderHelper::stringToArray($this->sortString));

        $getGroupValue = InvsGroupingHelper::makeGroupValueResolver($groupBy, $this->iR);

        // Computed groupings (quick_pay, amount_range, peppol_workflow) derive their
        // group key from runtime values, not DB columns, so rows arrive in an order
        // that scatters same-group items. Load all items, sort by group key in PHP,
        // then re-paginate so beforeRow sees adjacent same-group rows.
        /** @var OffsetPaginator<array-key, array<array-key, mixed>|object> $gridDataReader */
        $gridDataReader = $enableGrouping && InvsGroupingHelper::isComputedGrouping($groupBy)
            ? $this->buildSortedPaginator($this->paginator, $groupBy, $getGroupValue)
            : $this->paginator;

        $totalAmount  = 0.0;
        $totalPaid    = 0.0;
        $totalBalance = 0.0;
        foreach ($gridDataReader->read() as $invoice) {
            /** @var Inv $invoice */
            $totalAmount  += $invoice->getInvAmount()->getTotal()   ?? 0.0;
            $totalPaid    += $invoice->getInvAmount()->getPaid()    ?? 0.0;
            $totalBalance += $invoice->getInvAmount()->getBalance() ?? 0.0;
        }

        $groupTotals = $enableGrouping
            ? InvsGroupingHelper::computeGroupTotals($gridDataReader, $getGroupValue)
            : [];

        $columnBuilder = new InvsColumnBuilder(
            $this->translator,
            $this->urlGenerator,
            $this->gridComponents,
            $this->filterOptions ?? new InvsFilterOptions(),
            $this->visible,
            $this->visibleInvSentLogColumn,
            $this->csrf,
        );
        $columns = $columnBuilder->buildColumns(new InvsColumnParams(
            iR:           $this->iR,
            irR:          $this->irR,
            islR:         $this->islR,
            sR:           $this->sR,
            wR:           $this->wR,
            csR:          $this->csR,
            dwR:          $this->dwR,
            dp:           $this->decimalPlaces,
            totalAmount:  $totalAmount,
            totalPaid:    $totalPaid,
            totalBalance: $totalBalance,
            qR:           $this->qR,
            soR:          $this->soR,
            dlR:          $this->dlR,
            allocationCell: $this->allocationCell,
        ));

        $columnCount = count(array_filter(
            $columns,
            static fn (ColumnInterface $col): bool => $col->isVisible()
        ));

        $tableClass = ($this->visible ? 'table-responsive' : 'table')
            . ' table-bordered table-striped h-75 resizable-grid'
            . ($this->stickyHeader ? ' sticky-grid-header' : '');

        $gridView = GridView::widget()
            ->containerAttributes(['id' => self::DOM_ID, 'class' => 'position-relative'])
            ->bodyRowAttributes(['class' => 'align-left'])
            ->tableAttributes(['class' => $tableClass, 'id' => 'table-invoice'])
            ->columns(...$columns)
            ->columnGrouping(true)
            ->dataReader($gridDataReader)
            ->urlCreator($urlCreator)
            ->urlParameterProvider(new UrlParameterProvider($this->currentRoute))
            ->paginationWidget($pagination)
            ->pageSizeConstraint(InvsSliderPaging::sizes($this->paginator->getPageSize()))
            ->pageSizeWidget(InvsSliderPaging::pageSize(
                InvsSliderPaging::staffListLimitUrl($this->sR, $this->urlGenerator, $this->currentRoute),
            ))
            ->pageSizeTemplate(InvsSliderPaging::PAGE_SIZE_TEMPLATE)
            ->layout(InvsSliderPaging::layout())
            ->sortableLinkAttributes(['hx-boost' => 'true', ...$htmxAttrs])
            ->filterFormAttributes(['hx-boost' => 'true', ...$htmxAttrs])
            // yii-dataview 1.3's accessibility() opt-in (added scope="col"/
            // aria-sort on header cells and aria-current/aria-disabled/
            // aria-label/role="link" on pagination links -- disabled by
            // default, so none of this rendered before enabling it here).
            ->accessibility(true)
            // aria-hidden: purely decorative -- accessibility() above adds
            // the real aria-sort attribute on each sortable <th> (see
            // BaseListView/GlobalContext), so these glyphs would otherwise
            // be redundant, inconsistently-read Unicode noise on top of a
            // state a screen reader already announces correctly.
            ->sortableHeaderPrepend(
                '<div class="float-end text-secondary text-opacity-50" aria-hidden="true">⭥</div>'
            )
            ->sortableHeaderAscPrepend(
                '<div class="float-end fw-bold" aria-hidden="true">⭡</div>'
            )
            ->sortableHeaderDescPrepend(
                '<div class="float-end fw-bold" aria-hidden="true">⭣</div>'
            )
            ->headerRowAttributes(['class' => 'card-header bg-info text-black'])
            ->footerRowAttributes(['class' => 'card-footer bg-success text-white fw-bold'])
            ->enableFooter(true)
            ->emptyCell($this->translator->translate('not.set'))
            // WCAG 1.4.3: plain CSS `red` (#FF0000) on white is ~4.0:1,
            // below AA's 4.5:1 minimum for normal text. Bootstrap's own
            // --bs-danger (#dc3545) clears it (~4.5:1) and matches every
            // other "attention" color elsewhere in this grid.
            ->emptyCellAttributes(['class' => 'text-danger'])
            ->summaryAttributes([
                'class' =>
                'mt-3 me-3 summary d-flex justify-content-between align-items-center',
            ])
            ->summaryTemplate(
                '<div class="d-flex align-items-center">'
                . $this->gridSummary . '</div>'
            )
            ->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
            ->noResultsText($this->translator->translate('no.records'))
            ->toolbar(InvsToolbar::build(new InvsToolbarParams(
                translator:     $this->translator,
                urlGenerator:   $this->urlGenerator,
                currentRoute:   $this->currentRoute,
                csrf:           $this->csrf,
                iR:             $this->iR,
                sR:             $this->sR,
                clientCount:    $this->clientCount,
                groupBy:        $this->groupBy,
                enableGrouping: $enableGrouping,
                etR:            $this->etR,
                fdR:            $this->fdR,
            )));

        if ($enableGrouping) {
            $gridView = InvsGroupingHelper::applyGrouping(
                $gridView,
                $getGroupValue,
                $groupTotals,
                $this->decimalPlaces,
                $groupBy,
                $columnCount,
                $this->sR
            );
        }

        $output = '';
        if ($this->visible) {
            $output .= '<div class="text-start">';
        }
        $output .= $gridView->render();
        if ($this->visible) {
            $output .= '</div>';
        }
        return $output;
    }

    /**
     * Loads all filtered items, sorts them by computed group key in PHP, and
     * returns a fresh OffsetPaginator over the sorted list — keeping the original
     * page size and current page so pagination UI remains correct.
     *
     * @param OffsetPaginator<array-key, array<array-key, mixed>|object> $paginator
     * @param callable(Inv): string $getGroupValue
     * @return OffsetPaginator<array-key, array<array-key, mixed>|object>
     * @phpstan-return OffsetPaginator<int, Inv>
     * @psalm-return OffsetPaginator<int, Inv>
     */
    private function buildSortedPaginator(
        OffsetPaginator $paginator,
        string $groupBy,
        callable $getGroupValue,
    ): OffsetPaginator {
        $total = $paginator->getTotalItems();
        if ($total > 0) {
            /** @var list<Inv> $allItems */
            $allItems = iterator_to_array($paginator->withPageSize($total)->read());
            usort(
                $allItems,
                static fn (Inv $a, Inv $b): int =>
                strcmp(
                    InvsGroupingHelper::groupSortKey($groupBy, $getGroupValue($a)),
                    InvsGroupingHelper::groupSortKey($groupBy, $getGroupValue($b)),
                )
            );
        } else {
            $allItems = [];
        }

        return (new OffsetPaginator(new IterableDataReader($allItems)))
            ->withPageSize($paginator->getPageSize())
            ->withCurrentPage($paginator->getCurrentPage());
    }
}
