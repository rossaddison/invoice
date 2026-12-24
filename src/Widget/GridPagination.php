<?php

declare(strict_types=1);

namespace App\Widget;

use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Paginator\PaginatorInterface;
use Yiisoft\Yii\DataView\Pagination\PaginationWidgetInterface;

/**
 * Yiisoft's OffsetPagination is declared as PaginationWidgetInterface<OffsetPaginator>, while
 * GridView::paginationWidget() asks for PaginationWidgetInterface<PaginatorInterface>. Psalm treats the
 * template as invariant and rejects the OffsetPagination, but a variable tag naming the wider type is
 * rejected by PHPStan, which knows the narrower native type. Taking the widget as the plain interface
 * gives the tag nothing narrower to disagree with.
 */
final class GridPagination
{
    /**
     * @param PaginationWidgetInterface<
     *     OffsetPaginator<array-key, array|object>
     * > $widget
     * @return PaginationWidgetInterface<PaginatorInterface>
     */
    public static function forGrid(PaginationWidgetInterface $widget): PaginationWidgetInterface
    {
        /** @var PaginationWidgetInterface<PaginatorInterface> $widget */
        return $widget;
    }
}
