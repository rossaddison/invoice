<?php

declare(strict_types=1);

namespace Tests\PHPUnit\Invoice\Messages;

use App\Widget\ListPaging;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Reader\Iterable\IterableDataReader;
use Yiisoft\Router\UrlGeneratorInterface;

/**
 * The pager of a hand-written table: it keeps the list's search filters, and
 * is empty when everything fits on one page. Virtual data only.
 */
final class ListPagingTest extends TestCase
{
    private const string ROUTE = 'peppol/messages/index';

    #[\Override]
    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }

    private function generator(): UrlGeneratorInterface
    {
        $generator = TypedMock::of(UrlGeneratorInterface::class);
        $generator->shouldReceive('generate')->andReturnUsing(
            /**
             * @param array<array-key, array|string> $arguments
             * @param array<array-key, array|string> $query
             */
            static fn (
                string $route,
                array $arguments = [],
                array $query = [],
            ): string => '/' . $route
                . ([] === $query ? '' : '?' . http_build_query($query)),
        );
        return $generator;
    }

    /** @return IterableDataReader<array-key, array|object> */
    private function reader(int $rows): IterableDataReader
    {
        return new IterableDataReader(array_map(
            static fn (int $id): array => ['id' => $id],
            $rows > 0 ? range(1, $rows) : [],
        ));
    }

    /**
     * @param positive-int $page
     * @return OffsetPaginator<array-key, array<array-key, mixed>|object>
     */
    private function paginator(int $rows, int $page): OffsetPaginator
    {
        return (new OffsetPaginator($this->reader($rows)))
            ->withPageSize(10)
            ->withCurrentPage($page);
    }

    public function testThePagerKeepsTheSearchFiltersInEveryLink(): void
    {
        $html = ListPaging::pager(
            $this->paginator(25, 2),
            $this->generator(),
            self::ROUTE,
            ['status' => 'SENT', 'page' => '2'],
        );
        $this->assertStringContainsString(
            'href="/peppol/messages/index?status=SENT&amp;page=3"',
            $html,
        );
        $this->assertStringContainsString(
            'href="/peppol/messages/index?status=SENT"',
            $html,
        );
        $this->assertStringNotContainsString('YII-DATAVIEW', $html);
        $this->assertStringContainsString('class="page-link"', $html);
        $links = preg_match_all('/href="([^"]*)"/', $html, $found);
        $this->assertGreaterThan(1, $links);
        foreach ($found[1] as $href) {
            $this->assertStringContainsString('status=SENT', $href);
        }
    }

    public function testThePagerIsEmptyWhenEverythingFitsOnOnePage(): void
    {
        $this->assertSame('', ListPaging::pager(
            $this->paginator(8, 1),
            $this->generator(),
            self::ROUTE,
            [],
        ));
        $this->assertSame('', ListPaging::pager(
            $this->paginator(0, 1),
            $this->generator(),
            self::ROUTE,
            [],
        ));
    }

    public function testThePaginatorReadsTheQueryPageAndHoldsItInRange(): void
    {
        $reader = $this->reader(25);
        $this->assertSame(
            2,
            ListPaging::paginator($reader, 10, ['page' => '2'])
                ->getCurrentPage(),
        );
        $this->assertSame(
            3,
            ListPaging::paginator($reader, 10, ['page' => '99'])
                ->getCurrentPage(),
        );
        $this->assertSame(
            1,
            ListPaging::paginator($reader, 10, ['page' => ['2']])
                ->getCurrentPage(),
        );
    }

    public function testNoRowsStillHasAFirstPage(): void
    {
        $reader = $this->reader(0);
        $this->assertSame(
            1,
            ListPaging::paginator($reader, 10, ['page' => '5'])
                ->getCurrentPage(),
        );
    }
}
