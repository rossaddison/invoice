<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Trait;

use App\Invoice\{
    CategorySecondary\CategorySecondaryRepository as CSR,
    Inv\HomeCareCards,
    Inv\HomeCareRunContext,
    Inv\InvIndexComputedDeps,
    Inv\InvIndexFilter,
    Inv\InvIndexListDeps,
    Inv\InvIndexNavDeps,
    Inv\InvIndexViewChoice,
    Inv\PullPointMapDownload,
    Inv\InvForm,
    Inv\InvRepository as IR,
    Inv\Widget\InvAllocationCell,
    Inv\Widget\InvsCardsWidget,
    Inv\Widget\InvsFilterOptions,
    Inv\Widget\InvsListWidget,
    InvRecurring\InvRecurringRepository as IRR,
    Worker\WorkerRepository as WR,
};
use App\Auth\Permissions;
use App\Widget\Bootstrap5ModalInv;
use Yiisoft\{
    Data\Paginator\OffsetPaginator,
    Data\Paginator\PageToken,
    Data\Reader\Sort,
    Html\Html,
    Router\HydratorAttribute\RouteArgument,
};
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 */
trait Index
{
    public function index(
        Request $request,
        InvIndexListDeps $list,
        InvIndexNavDeps $nav,
        InvIndexFilter $filter,
        #[RouteArgument('_language')]
        string $_language,
        #[RouteArgument('page')]
        string $page = '1',
        #[RouteArgument('status')]
        string $status = '0',
    ): Response {
        $visible = $this->sR->getSetting('columns_all_visible');
        $visibleToggleInvSentLogColumn =
            $this->sR->getSetting('column_inv_sent_log_visible');
        $invForm = new InvForm();
        $bootstrap5ModalInv = new Bootstrap5ModalInv(
            $this->translator,
            $this->webViewRenderer,
            $list->clientRepo,
            $list->groupRepo,
            $this->sR,
            $nav->ucR,
            $invForm,
        );
        $this->session->set('_language', $_language);
        // The informational flashes below only show on a full page. A partial (HTMX) request such as a pager click
        // returns just the list, so anything queued then would wait in the session and all appear on the next full page.
        $partial = $request->hasHeader('Hx-Request');
        if (!$partial) {
            $this->disableReadOnlyStatusMessage();
        }
        $active_clients = $nav->ucR->getClientsWithUserAccounts();
        if ($active_clients) {
            $page           = $filter->page ?? $page;
            $effectiveStatus = isset($filter->filterStatus)
                && !empty($filter->filterStatus)
                ? (int) $filter->filterStatus : (int) $status;
            $sortString     = $filter->sort ?? '-id';
            $sort           = Sort::only([
                'id', 'status_id', 'number', 'date_created', 'date_due', 'client_id',
            ])->withOrderString($sortString);

            $run  = $this->indexHomeCareRunContext($request, $filter);
            $invs = $list->invRepo->filterCombined($filter, $run, $effectiveStatus);

            $currentPage = max(1, (int) $page);
            $pageSize    = max(1, (int) ($this->sR->getSetting('default_list_limit') ?: 1));

            // HomeCare only: the same filtered invoices as cards, one per house, in run order.
            $cardView  = $this->homeCareCardViewRequested($filter);
            $pullPointMapDownload = null;
            if ($cardView) {
                [$paginator, $pullPointMapDownload] = $this->indexCards(
                    $invs->read(),
                    $nav->homeCareCards,
                    $request,
                    $effectiveStatus,
                    $currentPage,
                    $pageSize,
                    $_language,
                );
            } else {
                $paginator = (new OffsetPaginator($invs))
                    ->withPageSize($pageSize)
                    ->withCurrentPage($currentPage)
                    ->withSort($sort)
                    ->withToken(PageToken::next((string) $currentPage));
            }

            $inv_statuses = $list->invRepo->getStatuses($this->translator);
            $label        = $list->invRepo->getSpecificStatusArrayLabel($status);

            if (!$partial) {
                $this->draftFlash($_language);
                $this->markSentFlash($_language);
                $this->homeCareRunFlash($nav->csR, $_language);
            }

            $computed = new InvIndexComputedDeps(
                paginator: $paginator,
                inv_statuses: $inv_statuses,
                gridSummary: $this->indexGridSummary($paginator, $pageSize, $label),
                defaultInvoiceGroup: $this->indexDefaultInvoiceGroup($list),
                defaultInvoicePaymentMethod: $this->indexDefaultInvoicePaymentMethod($nav),
                sortString: $sortString,
                effectiveStatus: $effectiveStatus,
                visible: $visible !== '0',
                visibleToggleInvSentLogColumn: $visibleToggleInvSentLogColumn !== '0',
                cardView: $cardView,
                pullPointMapDownload: $pullPointMapDownload,
            );

            if ($partial) {
                return $this->renderIndexHtmxResponse($request, $list, $nav, $filter, $computed);
            }

            $parameters = $this->buildIndexParameters($list, $nav, $filter, $bootstrap5ModalInv, $computed)
                + [
                    'cardView'         => $cardView,
                    'homeCareEnabled'  => '1' === $this->sR->getSetting('homecare_auto_invoice_enabled'),
                    'gpsEnabled'       => $this->homeCareAdminControls(),
                    'homeCareCards'    => $nav->homeCareCards,
                    'queryParams'      => $request->getQueryParams(),
                    'pullPointMapDownload' => $computed->pullPointMapDownload,
                ];
            return $this->webViewRenderer->render('index', $parameters);
        }
        $this->flashMessage(
            'info',
            $this->translator->translate('user.client.active.no')
        );
        return $this->webService->getRedirectResponse('client/index');
    }

    /**
     * Whether the index shows HomeCare cards instead of the grid (see InvIndexViewChoice).
     */
    private function homeCareCardViewRequested(InvIndexFilter $filter): bool
    {
        return (new InvIndexViewChoice($this->session, $this->sR))->cardsRequested($filter->view);
    }

    /**
     * The filtered invoices in card order (street, house number, pull points grouped; invoices with no dwelling last),
     * paged like the grid, and, for a user who may edit, what the toolbar needs to offer the pull point map: the
     * download address (carrying the current filter) and how many pull points have and have not got GPS.
     *
     * @param iterable<array-key, array<array-key, mixed>|object> $invs
     * @param positive-int $currentPage
     * @param positive-int $pageSize
     * @param string $language the route's `_language` argument: every route is under it, and a URL made without it
     * fails ("expects at least argument values for [_language]")
     * @return array{
     *     0: OffsetPaginator<array-key, array|object>,
     *     1: PullPointMapDownload|null
     * }
     */
    private function indexCards(
        iterable $invs,
        HomeCareCards $cards,
        Request $request,
        int $effectiveStatus,
        int $currentPage,
        int $pageSize,
        string $language,
    ): array {
        $ordered   = $cards->order($invs);
        /** @var OffsetPaginator<array-key, array|object> $paginator */
        $paginator = (new OffsetPaginator($ordered))
            ->withPageSize($pageSize)
            ->withCurrentPage($currentPage)
            ->withToken(PageToken::next((string) $currentPage));
        if (!$this->homeCareAdminControls()) {
            return [$paginator, null];
        }
        $map   = $cards->pullPointMap($ordered->read());
        $query = array_diff_key($request->getQueryParams(), ['page' => true, 'view' => true, 'sort' => true])
            + ($effectiveStatus > 0 ? ['filterStatus' => (string) $effectiveStatus] : []);
        return [
            $paginator,
            PullPointMapDownload::forMap($this->url_generator, $language, $query, $map),
        ];
    }

    /**
     * An admin overrides everything: with HomeCare on, the Worker column shows the full
     * per-side allocation controls instead of the single whole-house dropdown. Anyone
     * without edit.inv (an observer) keeps the plain column.
     */
    private function adminAllocationCell(): ?InvAllocationCell
    {
        return $this->homeCareAdminControls() ? $this->allocationCells->adminCell() : null;
    }

    /**
     * The admin's override of the lead's "today's crew" form, above the grid.
     */
    private function adminCrewToolbar(): string
    {
        return $this->homeCareAdminControls() ? $this->allocationCells->adminCrewToolbar() : '';
    }

    private function homeCareAdminControls(): bool
    {
        return '1' === $this->sR->getSetting('homecare_auto_invoice_enabled')
            && $this->userService->hasPermission(Permissions::EDIT_INV);
    }

    /**
     * The HTMX-partial-refresh branch of index() (in-place pagination/
     * sorting) — extracted alongside buildIndexParameters() so index()
     * itself stays under SonarQube's php:S138 150-line ceiling; see
     * InvIndexComputedDeps's own docblock for why $computed exists at all.
     */
    private function renderIndexHtmxResponse(
        Request $request,
        InvIndexListDeps $list,
        InvIndexNavDeps $nav,
        InvIndexFilter $filter,
        InvIndexComputedDeps $computed,
    ): Response {
        if ($computed->cardView) {
            return $this->htmlResponseFactory->createResponse(
                InvsCardsWidget::widget()
                    ->withPaginator($computed->paginator)
                    ->withSR($this->sR)
                    ->withCards($nav->homeCareCards)
                    ->withCsrf((string) (
                        ((array) $request->getParsedBody())['_csrf'] ?? ''
                    ))
                    ->withGridSummary($computed->gridSummary)
                    ->withGpsEnabled($this->homeCareAdminControls())
                    ->withPullPointMapDownload($computed->pullPointMapDownload)
                    ->render()
            );
        }
        return $this->htmlResponseFactory->createResponse(
            InvsListWidget::widget()
                ->withPaginator($computed->paginator)
                ->withIR($list->invRepo)
                ->withLogRepositories($list->irR, $list->islR)
                ->withRelationRepositories($nav->qR, $nav->soR, $nav->dlR)
                ->withSR($this->sR)
                ->withEmailRepositories($nav->etR, $nav->fdR)
                ->withWorkerRepository($nav->wR)
                ->withAllocationCell($this->adminAllocationCell())
                ->withCategorySecondaryRepository($nav->csR)
                ->withDwellingRepository($nav->dwR)
                ->withCsrf((string) (
                    ((array) $request->getParsedBody())['_csrf'] ?? ''
                ))
                ->withDecimalPlaces(
                    (int) $this->sR->getSetting('tax_rate_decimal_places')
                )
                ->withVisible($computed->visible)
                ->withVisibleInvSentLogColumn(
                    $computed->visibleToggleInvSentLogColumn
                )
                ->withGroupBy($filter->groupBy ?? 'none')
                ->withClientCount($list->clientRepo->count())
                ->withGridDisplayOptions(
                    $computed->gridSummary,
                    $computed->sortString,
                    // LooseEqualityComparison
                    $this->sR->getSetting('grid_sticky_header') === '1'
                )
                ->withFilterOptions(new InvsFilterOptions([
                    'invNumber'       => $this->optionsDataInvNumberFilter($list->invRepo),
                    'creditInvNumber' => $this->optionsDataCreditInvNumberFilter($list->invRepo),
                    'familyName'      => $this->optionsDataFamilyNameFilter($list->invRepo),
                    'clients'         => $this->optionsDataClientsFilter($list->invRepo),
                    'clientGroup'     => $this->optionsDataClientGroupFilter($list->clientRepo),
                    'yearMonth'       => $this->optionsDataYearMonthFilter(),
                    'status'          => $this->optionsDataStatusFilter($list->invRepo),
                    'categorySecondaryRun' => $nav->csR->optionsDataCategorySecondaries(),
                ]))
                ->render()
        );
    }

    /**
     * The view-data array for index()'s normal (non-HTMX) render path —
     * see renderIndexHtmxResponse()'s own docblock for why this is
     * extracted, and InvIndexComputedDeps's for why $computed exists.
     * @return array<string, mixed>
     */
    private function buildIndexParameters(
        InvIndexListDeps $list,
        InvIndexNavDeps $nav,
        InvIndexFilter $filter,
        Bootstrap5ModalInv $bootstrap5ModalInv,
        InvIndexComputedDeps $computed,
    ): array {
        return [
            'alert'              => $this->alert(),
            'clientCount'        => $list->clientRepo->count(),
            'decimalPlaces'      =>
                (int) $this->sR->getSetting('tax_rate_decimal_places'),
            'defaultInvoiceGroup'         => $computed->defaultInvoiceGroup,
            'defaultInvoicePaymentMethod' => $computed->defaultInvoicePaymentMethod,
            'groupBy'            => $filter->groupBy,
            'gridSummary'        => $computed->gridSummary,
            'iR'                 => $list->invRepo,
            'irR'                => $list->irR,
            'islR'               => $list->islR,
            'inv_statuses'       => $computed->inv_statuses,

            'paginator'          => $computed->paginator,
            'qR'                 => $nav->qR,
            'dlR'                => $nav->dlR,
            'soR'                => $nav->soR,
            'wR'                 => $nav->wR,
            'allocationCell'     => $this->adminAllocationCell(),
            'crewToolbar'        => $this->adminCrewToolbar(),
            'csR'                => $nav->csR,
            'dwR'                => $nav->dwR,
            'sortString'         => $computed->sortString,
            'status'             => $computed->effectiveStatus,
            'visible'            => $computed->visible,
            'visibleToggleInvSentLogColumn' =>
                $computed->visibleToggleInvSentLogColumn,
            'optionsClientsDropDownFilter' =>
                $this->optionsDataClientsFilter($list->invRepo),
            'optionsClientGroupDropDownFilter' =>
                $this->optionsDataClientGroupFilter($list->clientRepo),
            'optionsInvNumberDropDownFilter' =>
                $this->optionsDataInvNumberFilter($list->invRepo),
            'optionsCreditInvNumberDropDownFilter' =>
                $this->optionsDataCreditInvNumberFilter($list->invRepo),
            'optionsFamilyNameDropDownFilter' =>
                $this->optionsDataFamilyNameFilter($list->invRepo),
            'optionsYearMonthDropDownFilter' =>
                $this->optionsDataYearMonthFilter(),
            'optionsStatusDropDownFilter' =>
                $this->optionsDataStatusFilter($list->invRepo),
            'optionsCategorySecondaryRunDropDownFilter' =>
                $nav->csR->optionsDataCategorySecondaries(),
            'modal_add_inv' =>
                $bootstrap5ModalInv->renderPartialLayoutWithFormAsString(
                    'inv',
                    []
                ),
            'modal_create_recurring_multiple' =>
                $this->indexModalCreateRecurringMultiple($list->irR),
            'modal_copy_inv_multiple' =>
                $this->indexModalCopyInvMultiple(
                    $list->clientRepo->repoUserClient(
                        $nav->ucR->getClientsWithUserAccounts()
                    )
                ),
            'etR'                => $nav->etR,
            'fdR'                => $nav->fdR,
        ];
    }

    /**
     * Allocates (or clears) the HomeCare worker on an invoice, from the
     * dropdown InvsColumnBuilder renders in the inv/index grid. Read-only
     * for a worker's own inv/guest visibility — see
     * InvRepository::repoWorkerVisible() / Trait\Guest.php.
     */
    public function setWorker(
        Request $request,
        #[RouteArgument('inv_id')] string $inv_id,
        IR $iR,
        WR $wR,
    ): Response {
        $body = $request->getParsedBody() ?? [];
        /** @var string $worker_id */
        $worker_id = is_array($body) ? ($body['worker_id'] ?? '') : '';
        $inv = $inv_id !== '' ? $iR->repoInvUnLoadedquery((int) $inv_id) : null;
        if ($inv !== null) {
            $worker = $worker_id !== '' ? $wR->repoWorkerquery((int) $worker_id) : null;
            $inv->setWorker($worker);
            // The moment of allocation, not the invoice's own id/date_created,
            // is what repoWorkerVisible() sorts inv/guest by for a worker —
            // see Inv::$worker_allocated_at's own docblock. Re-set on every
            // reassignment; cleared back to null when unassigned.
            $inv->setWorkerAllocatedAt($worker !== null ? new \DateTimeImmutable() : null);
            $iR->save($inv);
            $this->flashMessage('info', $this->translator->translate('worker.assigned'));
        }
        return $this->webService->getRedirectResponse('inv/index');
    }

    /**
     * Resolves the effective HomeCare "current run" category_secondary for
     * this request: whatever the grid's filterCategorySecondaryRun dropdown
     * was submitted as, or — only when that query param wasn't present at
     * all (a plain, unfiltered visit) — the id configured in Settings.
     * array_key_exists() on the raw query params (not the hydrated $filter
     * object) is what distinguishes "never touched" from "explicitly
     * cleared via the dropdown's blank option", since both produce an empty
     * $filter->filterCategorySecondaryRun.
     */
    private function indexHomeCareRunContext(Request $request, InvIndexFilter $filter): HomeCareRunContext
    {
        $touched = array_key_exists('filterCategorySecondaryRun', $request->getQueryParams());
        $configuredId = (int) $this->sR->getSetting('homecare_current_run_category_secondary_id');
        $effectiveId = $touched ? (int) $filter->filterCategorySecondaryRun : $configuredId;
        return new HomeCareRunContext(
            categorySecondaryId: $effectiveId,
            applyDateFilter: $effectiveId > 0 && $effectiveId === $configuredId,
            lastRunDate: $this->sR->getSetting('homecare_current_run_last_run_date'),
        );
    }

    /** @param OffsetPaginator<array-key, array|object> $paginator */
    private function indexGridSummary(
        OffsetPaginator $paginator,
        int $pageSize,
        string $label,
    ): string {
        return $this->sR->gridSummary(
            $paginator,
            $this->translator,
            $pageSize,
            $this->translator->translate('invoices'),
            $label,
        );
    }

    private function indexDefaultInvoiceGroup(InvIndexListDeps $list): string
    {
        $notSet = $this->sR->getSetting('not.set');
        $gRObj = $list->groupRepo->repoGroupquery(
            (int) $this->sR->getSetting('default_invoice_group')
        );
        return (null !== $gRObj && strlen($gRObj->getName() ?? '') > 0)
            ? ($gRObj->getName() ?? $notSet)
            : $notSet;
    }

    private function indexDefaultInvoicePaymentMethod(InvIndexNavDeps $nav): string
    {
        $notSet = $this->sR->getSetting('not.set');
        $pmRObj = $nav->pmR->repoPaymentMethodquery(
            (int) $this->sR->getSetting('invoice_default_payment_method')
        );
        return (null !== $pmRObj && strlen($pmRObj->getName() ?? '') > 0)
            ? ($pmRObj->getName() ?? $notSet)
            : $notSet;
    }

    private function disableReadOnlyStatusMessage(): void
    {
        // LooseEqualityComparison
        if ($this->sR->getSetting('disable_read_only') === '') {
            $this->flashMessage('warning', $this->translator->translate(
                'security.disable.read.only.empty'
            ));
        }
        // LooseEqualityComparison
        if ($this->sR->getSetting('disable_read_only') === '1') {
            $this->flashMessage('warning', $this->translator->translate(
                'security.disable.read.only.warning'
            ));
        }
    }

    private function indexModalCreateRecurringMultiple(IRR $irR): string
    {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/inv/modal_create_recurring_multiple',
            [
            'recur_frequencies' => $irR->recurFrequencies(),
        ]
        );
    }

    private function indexModalCopyInvMultiple(iterable $clients): string
    {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/inv/modal_copy_inv_multiple',
            ['clients' => $clients]
        );
    }

    private function draftFlash(string $_language): void
    {
        $draft   = $this->sR->getSetting('generate_invoice_number_for_draft');
        $setting = $this->sR->withKey('generate_invoice_number_for_draft');
        $setting_url = '';
        if (null !== $setting) {
            $setting_id  = $setting->reqSettingId();
            $setting_url = $this->url_generator->generate(
                'setting/draft',
                ['_language' => $_language, 'setting_id' => $setting_id],
            );
        }
        $level  = $draft === '0' ? 'warning' : 'info'; // LooseEqualityComparison
        $on_off = $draft === '0' ? 'off' : 'on'; // LooseEqualityComparison
        $message = $this->translator->translate('draft.number.' . $on_off)
            . str_repeat('&nbsp;', 2)
            . (!empty($setting_url)
                ? (string) Html::a(
                    Html::tag('i', '', ['class' => 'bi bi-pencil']),
                    $setting_url,
                    ['class' => 'btn btn-primary']
                )
                : '');
        $this->flashMessage($level, $message);
    }

    /**
     * Surfaces the configured HomeCare "current run" (Settings → invoices
     * tab) as an info flash with a link back to it, so it stays
     * discoverable even after a manager has cleared or changed the grid's
     * Current Run dropdown filter.
     */
    private function homeCareRunFlash(CSR $csR, string $_language): void
    {
        $categorySecondaryId = (int) $this->sR->getSetting(
            'homecare_current_run_category_secondary_id'
        );
        if ($categorySecondaryId <= 0) {
            return;
        }
        $categorySecondary = $csR->repoCategorySecondaryQuery($categorySecondaryId);
        if ($categorySecondary === null) {
            return;
        }
        $lastRunDate = $this->sR->getSetting('homecare_current_run_last_run_date');
        $linkText = ($categorySecondary->getName() ?? '')
            . ($lastRunDate !== '' ? ' — ' . $this->translator->translate('since')
                . ' ' . $lastRunDate : '');
        $link = Html::a(
            $linkText,
            $this->url_generator->generate('inv/index', ['_language' => $_language], [
                'filterCategorySecondaryRun' => (string) $categorySecondaryId,
            ]),
            ['class' => 'btn btn-primary'],
        );
        $this->flashMessage(
            'info',
            $this->translator->translate('homecare.current.run') . ' '
                . str_repeat('&nbsp;', 2) . (string) $link
        );
    }
}
