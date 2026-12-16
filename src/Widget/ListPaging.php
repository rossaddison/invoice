<?php

declare(strict_types=1);

namespace App\Widget;

use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Reader\ReadableDataInterface;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Yii\DataView\Pagination\OffsetPagination;
use Yiisoft\Yii\DataView\Pagination\PaginationContext;

/**
 * Paging for a list that is a hand-written table, not a grid: the page comes
 * from `?page=`, and the pager keeps the list's other query parameters (its
 * search filters), so the next page is the same search.
 */
final class ListPaging
{
    private const string PAGE = 'page';

    /**
     * The reader on the page the query names, held between the first page and
     * the last page the rows fill, so a stale link shows the last page.
     *
     * @param array<array-key, array|string> $query
     * @param positive-int $pageSize
     * @return OffsetPaginator<array-key, array<array-key, mixed>|object>
     */
    public static function paginator(
        ReadableDataInterface $reader,
        int $pageSize,
        array $query,
    ): OffsetPaginator {
        $paginator = (new OffsetPaginator($reader))->withPageSize($pageSize);
        $asked = $query[self::PAGE] ?? null;
        $page = is_string($asked) && ctype_digit($asked) ? (int) $asked : 1;
        $last = max(1, $paginator->getTotalPages());
        return $paginator->withCurrentPage(max(1, min($page, $last)));
    }

    /**
     * The pager: empty when everything fits on one page.
     *
     * @param OffsetPaginator<array-key, array<array-key, mixed>|object> $paginator
     * @param array<array-key, array|string> $query
     */
    public static function pager(
        OffsetPaginator $paginator,
        UrlGeneratorInterface $urlGenerator,
        string $route,
        array $query,
    ): string {
        $filters = array_diff_key($query, [self::PAGE => true]);
        return OffsetPagination::create(
            $paginator,
            $urlGenerator->generate(
                $route,
                [],
                $filters + [self::PAGE => PaginationContext::URL_PLACEHOLDER],
            ),
            $urlGenerator->generate($route, [], $filters),
        )
            ->listTag('ul')
            ->listAttributes(['class' => 'pagination'])
            ->itemTag('li')
            ->itemAttributes(['class' => 'page-item'])
            ->linkAttributes(['class' => 'page-link'])
            ->currentItemClass('active')
            ->disabledItemClass('disabled')
            ->render();
    }
}
