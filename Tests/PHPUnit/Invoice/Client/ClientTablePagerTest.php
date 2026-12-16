<?php

declare(strict_types=1);

namespace Tests\PHPUnit\Invoice\Client;

use App\Widget\GridComponents;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Reader\Iterable\IterableDataReader;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;

/**
 * The pager of one table among several: its links swap that table in place.
 */
final class ClientTablePagerTest extends TestCase
{
    #[\Override]
    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }

    private function render(): string
    {
        $rows = array_map(
            static fn (int $id): array => ['id' => $id],
            range(1, 25),
        );
        /**
         * @var OffsetPaginator<array-key, array|object> $paginator
         */
        $paginator = (new OffsetPaginator(new IterableDataReader($rows)))
            ->withPageSize(10)
            ->withCurrentPage(2);
        $components = new GridComponents(
            TypedMock::of(CurrentRoute::class),
            TypedMock::of(TranslatorInterface::class),
        );
        return GridView::widget()
            ->columns(new DataColumn('id'))
            ->dataReader($paginator)
            ->id('w-table')
            ->pageParameterName('invoice_paid_table_page')
            ->urlCreator(
                static fn (array $_arguments, array $query): string =>
                    '/client/view/1?' . http_build_query($query),
            )
            ->paginationWidget($components->tablePaginationWidget(
                $paginator,
                'client-invoice_paid_table',
            ))
            ->render();
    }

    public function testEveryLinkTargetsThatTablesContainer(): void
    {
        $html = $this->render();
        $this->assertSame(7, substr_count($html, 'hx-boost="true"'));
        $this->assertSame(
            7,
            substr_count(
                $html,
                'data-hx-target="#client-invoice_paid_table"',
            ),
        );
        $this->assertSame(7, substr_count($html, 'data-hx-swap="outerHTML"'));
        $this->assertSame(
            7,
            substr_count(
                $html,
                'data-hx-sync="#client-invoice_paid_table:replace"',
            ),
        );
    }

    public function testTheLinksCarryThisTablesOwnPageParameter(): void
    {
        $html = $this->render();
        $this->assertStringContainsString('invoice_paid_table_page=3', $html);
        $this->assertStringNotContainsString('?page=', $html);
    }
}
