<?php

declare(strict_types=1);

namespace App\Invoice\Family\Widget;

use App\Invoice\Family\FamilyLabel;
use App\Invoice\Family\FamilySortParameterProvider;
use App\Infrastructure\Persistence\Family\Family;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\Family\FamilyController;
use App\Widget\GridPagination;
use App\Widget\NoOpFilterFactory;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Reader\OrderHelper;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\I;
use Yiisoft\Html\Tag\Input\Checkbox;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Widget\Widget;
use Yiisoft\Yii\DataView\Filter\Widget\DropdownFilter;
use Yiisoft\Yii\DataView\GridView\Column\ActionButton;
use Yiisoft\Yii\DataView\GridView\Column\ActionColumn;
use Yiisoft\Yii\DataView\GridView\Column\Base\DataContext;
use Yiisoft\Yii\DataView\GridView\Column\CheckboxColumn;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\Pagination\OffsetPagination;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;
use Yiisoft\Yii\DataView\YiiRouter\UrlParameterProvider;

final class FamilyListWidget extends Widget
{
    private const string DOM_ID = 'FamilyGridView';
    private const string ROUTE_INDEX = 'family/index';
    private const string DIV_FLOAT = 'float-end m-3';
    private const string DWELLINGS_FORM_ID = 'generate-dwellings-form';

    /** @var OffsetPaginator<array-key, array|object> */
    private ?OffsetPaginator $paginator = null;
    private ?CategoryPrimaryRepository $cpR = null;
    private ?CategorySecondaryRepository $csR = null;
    private string|\Stringable $csrf = '';
    private string $gridSummary = '';
    private string $sortString = FamilyController::DEFAULT_SORT;
    private bool $homeCareEnabled = false;
    /** @var array<array-key, string> */
    private array $categories = [];
    /** @var array<array-key, string> */
    private array $secondaries = [];
    private int $categoryId = 0;
    private int $secondaryId = 0;
    /** @var array<array-key, string> */
    private array $streets = [];
    private int $familyId = 0;

    public function __construct(
        private readonly CurrentRoute $currentRoute,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly TranslatorInterface $translator,
    ) {
    }

    /** @param OffsetPaginator<array-key, array|object> $paginator */
    public function withPaginator(OffsetPaginator $paginator): static
    {
        $new = clone $this;
        $new->paginator = $paginator;
        return $new;
    }

    public function withCpR(CategoryPrimaryRepository $cpR): static
    {
        $new = clone $this;
        $new->cpR = $cpR;
        return $new;
    }

    public function withCsR(CategorySecondaryRepository $csR): static
    {
        $new = clone $this;
        $new->csR = $csR;
        return $new;
    }

    public function withCsrf(string|\Stringable $csrf): static
    {
        $new = clone $this;
        $new->csrf = $csrf;
        return $new;
    }

    /** The Dwelling Generator button and its checkboxes appear only while Home Care is switched on. */
    public function withHomeCareEnabled(bool $homeCareEnabled): static
    {
        $new = clone $this;
        $new->homeCareEnabled = $homeCareEnabled;
        return $new;
    }

    /**
     * The category primary (run) and category secondary (area) choices of the list filter, and the ones chosen (0 = all).
     *
     * @param array<array-key, string> $categories
     * @param array<array-key, string> $secondaries
     */
    public function withFilters(array $categories, array $secondaries, int $categoryId, int $secondaryId): static
    {
        $new = clone $this;
        $new->categories = $categories;
        $new->secondaries = $secondaries;
        $new->categoryId = $categoryId;
        $new->secondaryId = $secondaryId;
        return $new;
    }

    /**
     * The street choices of the street column's filter, and the one chosen
     * (0 = all).
     *
     * @param array<array-key, string> $streets family id => label
     */
    public function withStreetFilter(array $streets, int $familyId): static
    {
        $new = clone $this;
        $new->streets = $streets;
        $new->familyId = $familyId;
        return $new;
    }

    public function withGridSummary(string $gridSummary): static
    {
        $new = clone $this;
        $new->gridSummary = $gridSummary;
        return $new;
    }

    public function withSortString(string $sortString): static
    {
        $new = clone $this;
        $new->sortString = $sortString;
        return $new;
    }

    #[\Override]
    public function render(): string
    {
        if ($this->paginator === null || $this->cpR === null || $this->csR === null) {
            return '';
        }

        $htmxAttrs = [
            'hx-indicator'   => '#' . self::DOM_ID,
            'hx-target'      => '#' . self::DOM_ID,
            'hx-select'      => '#' . self::DOM_ID,
            'hx-replace-url' => 'true',
            'hx-swap'        => 'outerHTML',
        ];

        $pagination = OffsetPagination::widget()->addLinkAttributes([
            'hx-boost' => 'true',
            ...$htmxAttrs,
        ]);

        $street = $this->familyId > 0 ? ['family_name' => "$this->familyId"] : [];
        $query = $this->filterQueryParameters() + $street;
        $urlCreator = new UrlCreator($this->urlGenerator);
        $urlCreator->__invoke([], OrderHelper::stringToArray($this->sortString));

        return GridView::widget()
            ->accessibility(true)
            ->containerAttributes(['id' => self::DOM_ID, 'class' => 'position-relative'])
            ->bodyRowAttributes(['class' => 'align-middle'])
            ->tableAttributes(['class' => 'table table-striped text-center h-75', 'id' => 'table-family'])
            ->columns(...$this->buildColumns())
            ->dataReader($this->paginator)
            ->urlCreator($urlCreator)
            ->urlParameterProvider($this->sortAwareProvider())
            ->urlQueryParameters($query)
            ->paginationWidget(GridPagination::forGrid($pagination))
            ->sortableLinkAttributes(['hx-boost' => 'true', ...$htmxAttrs])
            ->filterFormAttributes(['hx-boost' => 'true', ...$htmxAttrs])
            ->headerRowAttributes(['class' => 'card-header bg-info text-black'])
            ->header(FamilyLabel::translate($this->translator, 'families', $this->homeCareEnabled))
            ->multiSort(true)
            ->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
            ->summaryTemplate('<div class="d-flex align-items-center">' . $this->gridSummary . '</div>')
            ->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
            ->noResultsText($this->translator->translate('no.records'))
            ->toolbar($this->buildToolbarString())
            ->render();
    }

    private function sortAwareProvider(): FamilySortParameterProvider
    {
        $inner = new UrlParameterProvider($this->currentRoute);
        return new FamilySortParameterProvider($inner, $this->sortString);
    }

    private function buildToolbarString(): string
    {
        $ug = $this->urlGenerator;
        $t  = $this->translator;

        $generateProductsButton = (new A())
            ->addAttributes(['type' => 'reset'])
            ->addClass('btn btn-success')
            ->href('#')
            ->content('☑️' . $t->translate('generate') . ' ' . $t->translate('products') . '🏭')
            ->id('btn-generate-products')
            ->render();

        $toolbarFilter = (new A())
            ->addAttributes(['type' => 'reset'])
            ->addClass('family_filters_submit btn btn-info me-1')
            ->content(new I()->addClass('bi bi-bootstrap-reboot'))
            ->href('#family_filters_submit')
            ->id('family_filters_submit')
            ->render();

        $toolbarReset = (new A())
            ->addAttributes(['type' => 'reset'])
            ->addClass('btn btn-danger me-1 ajax-loader')
            ->content(new I()->addClass('bi bi-bootstrap-reboot'))
            ->href($ug->generate($this->currentRoute->getName() ?? self::ROUTE_INDEX))
            ->id('btn-reset')
            ->render();

        $addFamily = (new A())
            ->href($ug->generate('family/add'))
            ->addClass('btn btn-info')
            ->addAttributes(['hx-boost' => 'false'])
            ->content('➕')
            ->render();

        // opens the street order page on the run and area chosen in the filters
        $streetOrder = (new A())
            ->href($ug->generate('family/streetOrder', [], $this->filterQueryParameters()))
            ->addClass('btn btn-outline-primary ms-1')
            ->addAttributes(['hx-boost' => 'false', 'title' => $t->translate('street.order')])
            ->content('🚦 ' . $t->translate('street.order'))
            ->render();

        return (new Form())
                ->post($ug->generate(self::ROUTE_INDEX))
                ->csrf($this->csrf)
                ->open()
            . $addFamily
            . $streetOrder
            . $this->generateControls($generateProductsButton)
            . (new Div())->addClass(self::DIV_FLOAT)->content($toolbarFilter)->encode(false)->render()
            . (new Div())->addClass(self::DIV_FLOAT)->content($toolbarReset)->encode(false)->render()
            . (new Form())->close()
            // after the toolbar form closes: a form cannot sit inside another form, and the browser would drop it
            . $this->dwellingsForm();
    }

    /** @return array<string, string> the chosen filters, carried in the sort and page links */
    private function filterQueryParameters(): array
    {
        return ($this->categoryId > 0 ? ['category_primary_id' => (string) $this->categoryId] : [])
            + ($this->secondaryId > 0 ? ['category_secondary_id' => (string) $this->secondaryId] : []);
    }

    /**
     * The generators. While Home Care is off, the one Generate products button. While it is on, a Generate drop-down
     * with both: Generate products (the same link, so the page script still finds it by its id) and Generate dwellings,
     * the Dwelling Generator: a submit button that joins an empty form of its own (see dwellingsForm()) by its id.
     * The family checkboxes join the same form (see buildColumns()), so ticking families and pressing the button
     * posts family_ids[] without any JavaScript.
     */
    private function generateControls(string $generateProductsButton): string
    {
        if (!$this->homeCareEnabled) {
            return (new Div())->addClass(self::DIV_FLOAT)->content($generateProductsButton)->encode(false)->render();
        }
        $t = $this->translator;
        $products = (new A())
            ->addAttributes(['type' => 'reset'])
            ->addClass('dropdown-item')
            ->href('#')
            ->content('☑️' . $t->translate('generate') . ' ' . $t->translate('products') . '🏭')
            ->id('btn-generate-products')
            ->render();
        $dwellings = Html::button('🏠 ' . $t->translate('generate') . ' ' . $t->translate('dwellings'))
            ->type('submit')
            ->addAttributes(['form' => self::DWELLINGS_FORM_ID])
            ->addClass('dropdown-item')
            ->id('btn-generate-dwellings')
            ->render();
        $toggle = Html::button('🏭 ' . $t->translate('generate'))
            ->type('button')
            ->addClass('btn btn-success dropdown-toggle')
            ->id('btn-generate')
            ->addAttributes(['data-bs-toggle' => 'dropdown', 'aria-expanded' => 'false'])
            ->render();
        $menu = Html::tag('ul', '<li>' . $products . '</li><li>' . $dwellings . '</li>', ['class' => 'dropdown-menu'])
            ->encode(false)
            ->render();
        $group = (new Div())->addClass('btn-group')->content($toggle . $menu)->encode(false)->render();

        return (new Div())->addClass(self::DIV_FLOAT)->content($group)->encode(false)->render();
    }

    /**
     * The Dwelling Generator's form: empty, with the CSRF token, posting to family/generateDwellings. The button and
     * the family checkboxes belong to it through their form attribute, so it can sit outside the toolbar form.
     */
    private function dwellingsForm(): string
    {
        if (!$this->homeCareEnabled) {
            return '';
        }

        return (new Form())
            ->post($this->urlGenerator->generate('family/generateDwellings'))
            ->csrf($this->csrf)
            ->id(self::DWELLINGS_FORM_ID)
            ->addAttributes(['hx-boost' => 'false'])
            ->open() . (new Form())->close();
    }

    /** @return list<CheckboxColumn|DataColumn<*>|ActionColumn> */
    private function buildColumns(): array
    {
        \assert($this->cpR !== null && $this->csR !== null);

        $cpR = $this->cpR;
        $csR = $this->csR;
        $ug  = $this->urlGenerator;
        $t   = $this->translator;
        // while Home Care is on the checkboxes also belong to the Dwelling Generator's form (see generateControls())
        $dwellingsForm = $this->homeCareEnabled ? self::DWELLINGS_FORM_ID : null;
        $on = static fn (Family $m): string => $m->isContracted() ? '✔' : '';
        $street = FamilyLabel::translate($t, 'family', $this->homeCareEnabled);
        $streetFilter = $this->filterFor('filter-street', $street, $this->streets);
        $primary = $t->translate('category.primary');
        $primaries = $this->categories;
        $primaryFilter = $this->filterFor('filter-primary', $primary, $primaries);
        $secondary = $t->translate('category.secondary');
        $secondaries = $this->secondaries;
        $areaFilter = $this->filterFor('filter-area', $secondary, $secondaries);

        return [
            new CheckboxColumn(
                content: static function (Checkbox $input, DataContext $context) use ($dwellingsForm): string {
                    $family = $context->data;
                    if (($family instanceof Family) && (($id = $family->reqId()) > 0)) {
                        return $input
                            ->addAttributes(array_filter([
                                'id'             => $id,
                                'name'           => 'family_ids[]',
                                'data-bs-toggle' => 'tooltip',
                                'form'           => $dwellingsForm,
                            ], static fn (mixed $v): bool => null !== $v))
                            ->value($id)
                            ->disabled(
                                null !== $family->getFamilyCommalist()
                                && null !== $family->getFamilyProductprefix()
                                    ? false : true
                            )
                            ->render();
                    }
                    return '';
                },
                multiple: true,
            ),
            new DataColumn(
                property: 'id',
                header: $t->translate('id'),
                content: static fn (Family $m): string => Html::encode($m->reqId()),
                withSorting: true,
            ),
            new DataColumn(
                property: 'family_name',
                header: FamilyLabel::translate($t, 'family', $this->homeCareEnabled),
                content: static fn (Family $m): string =>
                    '<span data-family-name>' . Html::encode($m->getFamilyName() ?? '') . '</span>',
                encodeContent: false,
                // the filter sends the street's id as ?family_name=N (a
                // drop-down takes its name from the property)
                filter: $streetFilter,
                filterFactory: new NoOpFilterFactory(),
                withSorting: true,
            ),
            new DataColumn(
                property: 'family_commalist',
                header: $t->translate('family.comma.list'),
                content: static fn (Family $m): string =>
                    '<span data-family-commalist>' . Html::encode($m->getFamilyCommalist() ?? '') . '</span>',
                encodeContent: false,
                withSorting: true,
            ),
            new DataColumn(
                property: 'family_productprefix',
                header: $t->translate('family.product.prefix'),
                content: static fn (Family $m): string =>
                    '<span data-family-prefix>' . Html::encode($m->getFamilyProductprefix() ?? '') . '</span>',
                encodeContent: false,
                withSorting: true,
            ),
            new DataColumn('contracted', $t->translate('contracted'), content: $on),
            new DataColumn(
                'category_primary_id',
                header: $t->translate('category.primary'),
                content: static function (Family $m) use ($cpR, $t): string {
                    $cp = $cpR->repoCategoryPrimaryQuery($m->getCategoryPrimaryId());
                    return null !== $cp
                        ? ($cp->getName() ?? $t->translate('not.set'))
                        : $t->translate('not.set');
                },
                filter: $primaryFilter,
                filterFactory: new NoOpFilterFactory(),
            ),
            new DataColumn(
                'category_secondary_id',
                header: $t->translate('category.secondary'),
                content: static function (Family $m) use ($csR, $t): string {
                    $cs = $csR->repoCategorySecondaryQuery($m->getCategorySecondaryId());
                    return null !== $cs
                        ? ($cs->getName() ?? $t->translate('not.set'))
                        : $t->translate('not.set');
                },
                filter: $areaFilter,
                filterFactory: new NoOpFilterFactory(),
            ),
            new DataColumn(
                property: 'street_sort_order',
                header: $t->translate('street.sort.order'),
                content: static fn (Family $m): string =>
                    Html::encode((string) $m->getStreetSortOrder()),
                withSorting: true,
            ),
            $this->buildActionColumn($ug, $t),
        ];
    }

    /**
     * A drop-down in the column header. The list is filtered by hand in
     * FamilyController::index(), so the grid's own filtering is switched off
     * (NoOpFilterFactory) as on inv/index; the blank first option means all.
     *
     * @param array<array-key, string> $o
     */
    private function filterFor(string $id, string $name, array $o): DropdownFilter
    {
        $by = $this->translator->translate('filter.by') . ' ' . $name;
        $attributes = ['id' => $id, 'class' => 'form-select form-select-sm'];
        $attributes['aria-label'] = $by;
        $attributes['title'] = $name;

        return DropdownFilter::widget()
            ->addAttributes($attributes)
            ->optionsData(array_map('strval', $o))
            ->useInlineJs(false);
    }

    private function buildActionColumn(UrlGeneratorInterface $ug, TranslatorInterface $t): ActionColumn
    {
        return new ActionColumn(
            before: Html::openTag('div', ['class' => 'btn-group', 'role' => 'group']),
            after: Html::closeTag('div'),
            buttons: [
                new ActionButton(
                    content: '🔎',
                    url: static fn (Family $m): string =>
                        $ug->generate('family/view', ['id' => $m->reqId()]),
                    attributes: [
                        'class'          => 'btn btn-outline-secondary btn-sm',
                        'data-bs-toggle' => 'tooltip',
                        'title'          => $t->translate('view'),
                        'hx-boost'       => 'false',
                    ],
                ),
                new ActionButton(
                    content: '✎',
                    url: static fn (Family $m): string =>
                        $ug->generate('family/edit', ['id' => $m->reqId()]),
                    attributes: [
                        'class'          => 'btn btn-outline-primary btn-sm',
                        'data-bs-toggle' => 'tooltip',
                        'title'          => $t->translate('edit'),
                        'hx-boost'       => 'false',
                    ],
                ),
                new ActionButton(
                    content: '❌',
                    url: static fn (Family $m): string =>
                        $ug->generate('family/delete', ['id' => $m->reqId()]),
                    attributes: [
                        'class'   => 'btn btn-outline-danger btn-sm',
                        'title'   => $t->translate('delete'),
                        'data-confirm' => $t->translate('delete.record.warning'),
                        'hx-boost' => 'false',
                    ],
                ),
            ],
        );
    }
}
