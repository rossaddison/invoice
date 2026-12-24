<?php

declare(strict_types=1);

namespace Tests\Testo\Widget\DataView;

use App\Widget\DataView\Pagination\SliderPagination;
use LogicException;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Data\Paginator\KeysetPaginator;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Reader\Iterable\IterableDataReader;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Yii\DataView\Pagination\PaginationContext;
use Yiisoft\Yii\DataView\Pagination\PaginatorNotSetException;
use Yiisoft\Yii\DataView\Pagination\PaginatorNotSupportedException;

/**
 * The page slider: previous and next links with a range input between them. 55 rows at 10 a page make 6 pages.
 */
#[Test]
final class SliderPaginationTest
{
    /**
     * @param int<1, max> $page
     * @return OffsetPaginator<array-key, array|object>
     */
    private function paginator(int $items = 55, int $page = 3): OffsetPaginator
    {
        $rows = array_map(static fn (int $i): array => ['id' => $i], range(1, $items));

        return (new OffsetPaginator(new IterableDataReader($rows)))->withPageSize(10)->withCurrentPage($page);
    }

    private function context(bool $accessibility = false): PaginationContext
    {
        return new PaginationContext(
            '/inv/index?page=' . PaginationContext::URL_PLACEHOLDER,
            '/inv/index?page=' . PaginationContext::URL_PLACEHOLDER,
            '/inv/index',
            $accessibility,
        );
    }

    /**
     * @param int<1, max> $page
     */
    private function widget(int $items = 55, int $page = 3, bool $accessibility = false): SliderPagination
    {
        return (new SliderPagination())
            ->paginator($this->paginator($items, $page))
            ->context($this->context($accessibility));
    }

    public function itRendersARangeInputOverAllThePages(): void
    {
        $html = $this->widget()->render();

        Assert::true(str_contains($html, 'type="range"'));
        Assert::true(str_contains($html, 'min="1"'));
        Assert::true(str_contains($html, 'max="6"'));
        Assert::true(str_contains($html, 'step="1"'));
        Assert::true(str_contains($html, 'value="3"'));
    }

    public function thePageAndTheTotalAreShownInAnOutput(): void
    {
        Assert::true(str_contains($this->widget()->render(), '<output>3 / 6</output>'));
    }

    public function itCarriesTheUrlsTheScriptNeeds(): void
    {
        $html = $this->widget()->render();

        Assert::true(str_contains($html, 'data-first-page-url="/inv/index"'));
        Assert::true(str_contains($html, 'data-url-pattern="/inv/index?page=' . PaginationContext::URL_PLACEHOLDER . '"'));
    }

    public function theLinksPointOneWayEach(): void
    {
        $html = $this->widget(page: 3)->render();

        Assert::true(str_contains($html, '<a href="/inv/index?page=2">⟨</a>'));
        Assert::true(str_contains($html, '<a href="/inv/index?page=4">⟩</a>'));
    }

    public function theFirstPageUsesTheFirstPageUrlAndHasNoPreviousLink(): void
    {
        $html = $this->widget(page: 1)->render();

        Assert::true(str_contains($html, '<span>⟨</span>'));
        Assert::false(str_contains($html, '>⟨</a>'));
        Assert::true(str_contains($html, '<a href="/inv/index?page=2">⟩</a>'));
    }

    public function thePreviousLinkOfPageTwoIsTheFirstPageUrl(): void
    {
        Assert::true(str_contains($this->widget(page: 2)->render(), '<a href="/inv/index">⟨</a>'));
    }

    public function theLastPageHasNoNextLink(): void
    {
        $html = $this->widget(page: 6)->render();

        Assert::true(str_contains($html, '<span>⟩</span>'));
        Assert::false(str_contains($html, '>⟩</a>'));
        Assert::true(str_contains($html, '<a href="/inv/index?page=5">⟨</a>'));
    }

    public function aSinglePageRendersNothingUnlessAsked(): void
    {
        Assert::same($this->widget(items: 5, page: 1)->render(), '');
        Assert::true(str_contains($this->widget(items: 5, page: 1)->showOnSinglePage()->render(), 'type="range"'));
    }

    public function noPagesAtAllStillGivesAWellFormedSlider(): void
    {
        $html = $this->widget(items: 0, page: 1)->showOnSinglePage()->render();

        Assert::true(str_contains($html, 'min="1"'));
        Assert::true(str_contains($html, 'max="1"'));
        Assert::true(str_contains($html, '<output>1 / 1</output>'));
    }

    public function inlineJavaScriptIsTheDefault(): void
    {
        $html = $this->widget()->render();

        Assert::true(str_contains($html, 'oninput='));
        Assert::true(str_contains($html, 'onchange='));
        Assert::false(str_contains($html, SliderPagination::DELEGATED_MARKER));
    }

    public function theInlineHandlerLoadsThePageOnReleaseAndNotWhileDragging(): void
    {
        $html = $this->widget()->render();

        Assert::true(preg_match('/oninput="[^"]*location/', $html) === 0);
        Assert::true(preg_match('/onchange="[^"]*window\.location\.href/', $html) === 1);
        Assert::true(str_contains($html, PaginationContext::URL_PLACEHOLDER));
    }

    public function withoutInlineJavaScriptItIsMarkedForTheDelegatedScript(): void
    {
        $html = $this->widget()->useInlineJs(false)->render();

        Assert::true(str_contains($html, SliderPagination::DELEGATED_MARKER));
        Assert::false(str_contains($html, 'onchange='));
        Assert::false(str_contains($html, 'oninput='));
    }

    public function accessibilityAttributesAreAddedOnlyWhenTheContextAsksForThem(): void
    {
        $plain = $this->widget()->render();
        Assert::false(str_contains($plain, 'aria-label'));

        $accessible = $this->widget(accessibility: true)->render();
        Assert::true(str_contains($accessible, '<nav aria-label="Pagination">'));
        Assert::true(str_contains($accessible, 'aria-label="Page"'));
        Assert::true(str_contains($accessible, 'aria-label="Previous page"'));
        Assert::true(str_contains($accessible, 'aria-label="Next page"'));
    }

    public function aDisabledControlIsMarkedAsSuchWhenAccessibilityIsOn(): void
    {
        $html = $this->widget(page: 1, accessibility: true)->render();

        Assert::true(str_contains($html, 'aria-disabled="true"'));
        Assert::true(str_contains($html, 'role="link"'));
    }

    public function ariaLabelsCanBeReplacedOrOmitted(): void
    {
        $html = $this->widget(accessibility: true)
            ->ariaLabelNav('Seiten')
            ->ariaLabelSlider(null)
            ->ariaLabelPrevious('Zurück')
            ->ariaLabelNext('Weiter')
            ->render();

        Assert::true(str_contains($html, '<nav aria-label="Seiten">'));
        Assert::false(str_contains($html, 'aria-label="Page"'));
        Assert::true(str_contains($html, 'aria-label="Zurück"'));
        Assert::true(str_contains($html, 'aria-label="Weiter"'));
    }

    public function labelsAndAttributesCanBeSet(): void
    {
        $html = $this->widget(page: 1)
            ->labelPrevious('Prev')
            ->labelNext('Next')
            ->containerAttributes(['class' => 'bar'])
            ->sliderAttributes(['class' => 'thumb'])
            ->outputAttributes(['class' => 'num'])
            ->linkAttributes(['class' => 'lnk'])
            ->disabledLinkAttributes(['class' => 'off'])
            ->render();

        Assert::true(str_contains($html, '<nav class="bar">'));
        Assert::true(str_contains($html, 'class="thumb"'));
        Assert::true(str_contains($html, '<output class="num">'));
        Assert::true(str_contains($html, '<a class="lnk" href="/inv/index?page=2">Next</a>'));
        Assert::true(str_contains($html, '<span class="off">Prev</span>'));
    }

    public function theMethodsReturnNewInstances(): void
    {
        $widget = $this->widget();

        Assert::true($widget !== $widget->useInlineJs(false));
        Assert::true($widget !== $widget->showOnSinglePage());
        Assert::true($widget !== $widget->labelNext('x'));
        // the original still renders inline JavaScript
        $widget->useInlineJs(false);
        Assert::true(str_contains($widget->render(), 'onchange='));
    }

    public function aKeysetPaginatorIsNotSupported(): void
    {
        /** @var IterableDataReader<array-key, array<array-key, mixed>|object> $reader the types the widget's interface names */
        $reader = (new IterableDataReader([['id' => 1], ['id' => 2]]))
            ->withSort(Sort::only(['id'])->withOrder(['id' => 'asc']));
        $thrown = null;
        try {
            (new SliderPagination())->paginator(new KeysetPaginator($reader));
        } catch (PaginatorNotSupportedException $e) {
            $thrown = $e;
        }

        Assert::true($thrown instanceof PaginatorNotSupportedException);
    }

    public function renderingWithoutAPaginatorOrAContextIsAnError(): void
    {
        $noPaginator = null;
        try {
            (new SliderPagination())->context($this->context())->render();
        } catch (PaginatorNotSetException $e) {
            $noPaginator = $e;
        }
        Assert::true($noPaginator instanceof PaginatorNotSetException);

        $noContext = null;
        try {
            (new SliderPagination())->paginator($this->paginator())->render();
        } catch (LogicException $e) {
            $noContext = $e;
        }
        Assert::true($noContext instanceof LogicException);
    }
}
