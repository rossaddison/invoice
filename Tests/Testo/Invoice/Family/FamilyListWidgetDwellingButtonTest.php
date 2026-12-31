<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\Family\Widget\FamilyListWidget;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Reader\Iterable\IterableDataReader;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Widget\WidgetFactory;
use Yiisoft\Yii\DataView\Filter\Widget\Context as FilterContext;
use Yiisoft\Yii\DataView\Filter\Widget\DropdownFilter;
use Yiisoft\Yii\DataView\GridView\Column\CheckboxColumn;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;

/**
 * The Dwelling Generator button sits in the family list's toolbar, in a form of its own that the family checkboxes join,
 * and it only appears while Home Care is switched on. The product generator button is there either way.
 */
#[Test]
final class FamilyListWidgetDwellingButtonTest
{
    private function toolbar(bool $homeCareEnabled, int $categoryId = 0, int $secondaryId = 0): string
    {
        $urlGenerator = TypedMock::of(UrlGeneratorInterface::class);
        $urlGenerator->shouldReceive('generate')->andReturnUsing(static fn (string $name): string => '/invoice/' . $name);
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => $id);

        $widget = (new FamilyListWidget(new CurrentRoute(), $urlGenerator, $translator))
            ->withCsrf('token-1')
            ->withHomeCareEnabled($homeCareEnabled)
            ->withFilters([3 => 'Virtual Run', 4 => 'Other Run'], [8 => 'Virtual Area'], $categoryId, $secondaryId);
        $method = new \ReflectionMethod($widget, 'buildToolbarString');

        return (string) $method->invoke($widget);
    }

    public function theButtonAndItsFormAppearWhileHomeCareIsOn(): void
    {
        $html = $this->toolbar(true);

        Assert::true(str_contains($html, 'id="btn-generate-dwellings"'));
        Assert::true(str_contains($html, 'id="generate-dwellings-form"'));
        // the button joins that form by its id, wherever it sits in the toolbar
        Assert::true(str_contains($html, 'form="generate-dwellings-form"'));
        Assert::true(str_contains($html, '/invoice/family/generateDwellings'));
    }

    public function whileHomeCareIsOnBothGeneratorsAreInOneDropDown(): void
    {
        $html = $this->toolbar(true);

        Assert::true(str_contains($html, 'id="btn-generate"'));
        Assert::true(str_contains($html, 'data-bs-toggle="dropdown"'));
        Assert::true(str_contains($html, 'class="dropdown-menu"'));
        // both generators are menu items, and the product one keeps the id the page script looks for
        Assert::true(str_contains($html, 'class="dropdown-item" href="#" id="btn-generate-products"')
            || (str_contains($html, 'dropdown-item') && str_contains($html, 'id="btn-generate-products"')));
        Assert::same(substr_count($html, 'dropdown-item'), 2);
    }

    public function whileHomeCareIsOffThereIsNoDropDownJustTheProductButton(): void
    {
        $html = $this->toolbar(false);

        Assert::false(str_contains($html, 'dropdown'));
        Assert::true(str_contains($html, 'btn btn-success'));
        Assert::true(str_contains($html, 'id="btn-generate-products"'));
    }

    public function theDwellingsFormIsNotInsideTheToolbarForm(): void
    {
        $html = $this->toolbar(true);

        // a form inside a form is dropped by the browser, and the button would then belong to no form at all
        $toolbarFormEnds = (int) strpos($html, '</form>');
        $dwellingsFormStarts = (int) strpos($html, 'id="generate-dwellings-form"');
        Assert::true($toolbarFormEnds > 0);
        Assert::true($dwellingsFormStarts > $toolbarFormEnds);
        // the toolbar form and the generator form: side by side, neither inside the other
        Assert::same(substr_count($html, '<form'), 2);
        Assert::same(substr_count($html, '</form>'), 2);
    }

    public function theFormCarriesTheCsrfToken(): void
    {
        $html = $this->toolbar(true);

        Assert::true(str_contains($html, 'token-1'));
    }

    public function noButtonAndNoFormWhileHomeCareIsOff(): void
    {
        $html = $this->toolbar(false);

        Assert::false(str_contains($html, 'btn-generate-dwellings'));
        Assert::false(str_contains($html, 'generate-dwellings-form'));
        Assert::false(str_contains($html, 'generateDwellings'));
    }

    public function theProductGeneratorButtonIsThereEitherWay(): void
    {
        Assert::true(str_contains($this->toolbar(true), 'id="btn-generate-products"'));
        Assert::true(str_contains($this->toolbar(false), 'id="btn-generate-products"'));
    }

    public function theFirstColumnHasASelectAllCheckboxInItsHeader(): void
    {
        $urlGenerator = TypedMock::of(UrlGeneratorInterface::class);
        $urlGenerator->shouldReceive('generate')->andReturn('/x');
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => $id);
        $widget = (new FamilyListWidget(new CurrentRoute(), $urlGenerator, $translator))
            ->withCpR(TypedMock::of(CategoryPrimaryRepository::class))
            ->withCsR(TypedMock::of(CategorySecondaryRepository::class));
        $columns = (new \ReflectionMethod($widget, 'buildColumns'))->invoke($widget);

        Assert::true(is_array($columns));
        $first = $columns[0] ?? null;
        Assert::true($first instanceof CheckboxColumn);
        // multiple selection is what makes the grid draw the header checkbox that ticks the rest
        Assert::true($first->multiple);
    }

    public function theWidgetDefaultsToHomeCareOff(): void
    {
        $urlGenerator = TypedMock::of(UrlGeneratorInterface::class);
        $urlGenerator->shouldReceive('generate')->andReturn('/x');
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => $id);
        $widget = new FamilyListWidget(new CurrentRoute(), $urlGenerator, $translator);
        $method = new \ReflectionMethod($widget, 'buildToolbarString');

        Assert::false(str_contains((string) $method->invoke($widget), 'btn-generate-dwellings'));
    }

    /** @return array<string, string> the header filter of each filtered column, drawn */
    private function headerFilters(int $primary, int $secondary, int $street): array
    {
        $urlGenerator = TypedMock::of(UrlGeneratorInterface::class);
        $urlGenerator->shouldReceive('generate')->andReturn('/x');
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => $id);
        $widget = (new FamilyListWidget(new CurrentRoute(), $urlGenerator, $translator))
            ->withCpR(TypedMock::of(CategoryPrimaryRepository::class))
            ->withCsR(TypedMock::of(CategorySecondaryRepository::class))
            ->withFilters([3 => 'Virtual Run', 4 => 'Other Run'], [8 => 'Virtual Area'], $primary, $secondary)
            ->withStreetFilter([11 => 'Sample Way', 12 => 'Orchard Close'], $street);
        /** @var list<object> $columns */
        $columns = (new \ReflectionMethod($widget, 'buildColumns'))->invoke($widget);
        $chosen = ['category_primary_id' => $primary, 'category_secondary_id' => $secondary, 'family_name' => $street];
        $drawn = [];
        foreach ($columns as $column) {
            if ($column instanceof DataColumn && $column->filter instanceof DropdownFilter) {
                $value = (string) ($chosen[(string) $column->property] ?? 0);
                $context = new FilterContext((string) $column->property, '0' === $value ? null : $value, 'form');
                $drawn[(string) $column->property] = $column->filter->renderFilter($context);
            }
        }

        return $drawn;
    }

    public function theRunAreaAndStreetAreFilteredInTheColumnHeaders(): void
    {
        $drawn = $this->headerFilters(3, 8, 12);

        Assert::same(array_keys($drawn), ['family_name', 'category_primary_id', 'category_secondary_id']);
        Assert::true(str_contains($drawn['category_primary_id'], 'name="category_primary_id"'));
        Assert::true(str_contains($drawn['category_primary_id'], 'Virtual Run'));
        Assert::true(str_contains($drawn['category_secondary_id'], 'Virtual Area'));
        Assert::true(str_contains($drawn['family_name'], 'name="family_name"'));
        Assert::true(str_contains($drawn['family_name'], 'Orchard Close'));
        // the chosen ones are selected, and a blank first choice means all
        Assert::true(str_contains($drawn['category_primary_id'], '<option value="3" selected>'));
        Assert::true(str_contains($drawn['category_secondary_id'], '<option value="8" selected>'));
        Assert::true(str_contains($drawn['family_name'], '<option value="12" selected>'));
        Assert::false(str_contains($drawn['category_primary_id'], '<option value="4" selected>'));
        Assert::true(str_contains($drawn['family_name'], '<option value></option>'));
    }

    public function nothingIsSelectedWhileNoFilterIsChosen(): void
    {
        foreach ($this->headerFilters(0, 0, 0) as $html) {
            Assert::false(str_contains($html, ' selected'));
        }
    }

    public function theFiltersSubmitOnChangeWithoutInlineScript(): void
    {
        foreach ($this->headerFilters(0, 0, 0) as $html) {
            Assert::true(str_contains($html, 'data-yii-dataview-dropdown-filter-onchange'));
            Assert::false(str_contains($html, 'onChange'));
        }
    }

    public function theWholeGridDrawsTheThreeFiltersInItsHeaderRow(): void
    {
        $urlGenerator = TypedMock::of(UrlGeneratorInterface::class);
        $urlGenerator->shouldReceive('generate', 'generateFromCurrent')->andReturn('/x');
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => $id);
        WidgetFactory::initialize(new Container(ContainerConfig::create()->withDefinitions([
            UrlGeneratorInterface::class => $urlGenerator,
            TranslatorInterface::class => $translator,
            CurrentRoute::class => new CurrentRoute(),
        ])));
        $_GET = ['category_primary_id' => '3', 'family_name' => '12'];
        $widget = (new FamilyListWidget(new CurrentRoute(), $urlGenerator, $translator))
            ->withPaginator(new OffsetPaginator(new IterableDataReader([])))
            ->withCpR(TypedMock::of(CategoryPrimaryRepository::class))
            ->withCsR(TypedMock::of(CategorySecondaryRepository::class))
            ->withFilters([3 => 'Virtual Run'], [8 => 'Virtual Area'], 3, 0)
            ->withStreetFilter([12 => 'Sample Way'], 12);
        $html = $widget->render();
        $_GET = [];

        Assert::same(substr_count($html, '<select'), 3);
        Assert::true(str_contains($html, '<option value="3" selected>'));
        Assert::true(str_contains($html, '<option value="12" selected>'));
        // the drop-downs belong to the grid's own filter form, which is a GET form
        Assert::true(str_contains($html, 'method="GET"'));
    }

    public function theToolbarNoLongerHoldsTheCategoryFilters(): void
    {
        $html = $this->toolbar(false, 3, 8);

        Assert::false(str_contains($html, 'name="category_primary_id"'));
        Assert::false(str_contains($html, 'name="category_secondary_id"'));
    }

    public function theStreetOrderPageHasItsOwnLinkButton(): void
    {
        $html = $this->toolbar(false, 3, 8);

        Assert::true(str_contains($html, 'href="/invoice/family/streetOrder"'));
        Assert::true(str_contains($html, 'street.order'));
    }
}
