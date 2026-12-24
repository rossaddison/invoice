<?php

declare(strict_types=1);

namespace Tests\Testo\Widget;

use App\Widget\OffsetPagination;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Reader\Iterable\IterableDataReader;

/**
 * The pagination <nav>. Its aria-label was passed to Html::addCssClass(), so it was never an attribute of the nav (and with
 * yiisoft/html 4.3.0, which reads a string key there as a conditional class, it would have become a class called
 * "aria-label"). It is an attribute now: set unless the caller gave one.
 */
#[Test]
final class OffsetPaginationTest
{
    /**
     * @param int<1, max> $page
     * @return OffsetPaginator<array-key, array|object>
     */
    private function paginator(int $items = 55, int $page = 2): OffsetPaginator
    {
        $rows = array_map(static fn (int $i): array => ['id' => $i], range(1, $items));

        return (new OffsetPaginator(new IterableDataReader($rows)))->withPageSize(10)->withCurrentPage($page);
    }

    /**
     * @param array<string, mixed>|null $options
     */
    private function render(?array $options = null): string
    {
        $widget = (new OffsetPagination())
            ->paginator($this->paginator())
            ->urlGenerator(static fn (int $page): string => '/list?page=' . $page);
        if (null !== $options) {
            $widget = $widget->options($options);
        }

        return $widget->render();
    }

    public function theNavCarriesAnAriaLabelAsAnAttribute(): void
    {
        $html = $this->render();

        Assert::true(str_starts_with($html, '<nav aria-label="Page navigation">'));
    }

    public function theAriaLabelIsNotAddedAsACssClass(): void
    {
        $html = $this->render();

        Assert::false(str_contains($html, 'class="aria-label"'));
        Assert::false(str_contains($html, 'class="Page navigation"'));
        // the only class on the nav's own tag would be one the caller asked for
        $firstTagEnd = strpos($html, '>');
        Assert::true(false !== $firstTagEnd);
        Assert::false(str_contains(substr($html, 0, $firstTagEnd), 'class='));
    }

    public function anAriaLabelGivenByTheCallerIsKept(): void
    {
        $html = $this->render(['aria-label' => 'Seitennavigation']);

        Assert::true(str_starts_with($html, '<nav aria-label="Seitennavigation">'));
        Assert::false(str_contains($html, 'Page navigation'));
    }

    public function otherOptionsPassThroughAlongsideIt(): void
    {
        $html = $this->render(['class' => 'my-nav']);

        Assert::true(str_contains(substr($html, 0, 80), 'class="my-nav"'));
        Assert::true(str_contains(substr($html, 0, 80), 'aria-label="Page navigation"'));
    }

    public function thePagesAreStillLinkedFromTheGivenUrlGenerator(): void
    {
        $html = $this->render();

        Assert::true(str_contains($html, 'href="/list?page=1"'));
        Assert::true(str_contains($html, 'href="/list?page=6"'));
    }
}
