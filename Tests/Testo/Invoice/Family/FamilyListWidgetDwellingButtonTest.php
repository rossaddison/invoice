<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\Family\Widget\FamilyListWidget;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\DataView\GridView\Column\CheckboxColumn;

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
        // the toolbar form, the generator form and the category filter form: three side by side, none inside another
        Assert::same(substr_count($html, '<form'), 3);
        Assert::same(substr_count($html, '</form>'), 3);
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

    public function theListCanBeFilteredByCategoryPrimaryAndSecondary(): void
    {
        $html = $this->toolbar(false, 3, 8);

        Assert::true(str_contains($html, 'name="category_primary_id"'));
        Assert::true(str_contains($html, 'name="category_secondary_id"'));
        Assert::true(str_contains($html, 'Virtual Run'));
        Assert::true(str_contains($html, 'Virtual Area'));
        // the chosen ones are selected
        Assert::true(str_contains($html, '<option value="3" selected>'));
        Assert::true(str_contains($html, '<option value="8" selected>'));
        Assert::false(str_contains($html, '<option value="4" selected>'));
    }

    public function theStreetOrderPageHasItsOwnLinkButton(): void
    {
        $html = $this->toolbar(false, 3, 8);

        Assert::true(str_contains($html, 'href="/invoice/family/streetOrder"'));
        Assert::true(str_contains($html, 'street.order'));
    }
}
