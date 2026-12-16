<?php

declare(strict_types=1);

namespace Tests\PHPUnit\Invoice\Client;

use App\Invoice\Client\ClientTables;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClientTablesTest extends TestCase
{
    private const string PAID = 'invoice_paid_table';

    public function testThereAreSevenQuoteAndFourteenInvoiceTables(): void
    {
        $kinds = array_map(ClientTables::kind(...), ClientTables::keys());
        $counts = array_count_values($kinds);
        $this->assertSame(7, $counts[ClientTables::QUOTE]);
        $this->assertSame(14, $counts[ClientTables::INVOICE]);
    }

    public function testEachTableHasItsOwnPageParameterAndElementId(): void
    {
        $keys = ClientTables::keys();
        $pages = array_map(ClientTables::pageParameter(...), $keys);
        $ids = array_map(ClientTables::containerId(...), $keys);
        $this->assertCount(count($keys), array_unique($pages));
        $this->assertCount(count($keys), array_unique($ids));
        $this->assertSame(
            'invoice_paid_table_page',
            ClientTables::pageParameter(self::PAID),
        );
        $this->assertSame(
            'client-invoice_paid_table',
            ClientTables::containerId(self::PAID),
        );
    }

    public function testTheAllTablesHaveNoStatusAndTheOthersHaveOne(): void
    {
        $this->assertNull(ClientTables::status('quote_table'));
        $this->assertNull(ClientTables::status('invoice_table'));
        $this->assertSame(1, ClientTables::status('quote_draft_table'));
        $this->assertSame(6, ClientTables::status('quote_cancelled_table'));
        $this->assertSame(4, ClientTables::status(self::PAID));
        $this->assertSame(
            13,
            ClientTables::status('invoice_written_off_table'),
        );
        $this->assertNull(ClientTables::status('nonsense'));
        $this->assertSame('', ClientTables::kind('nonsense'));
    }

    public function testTheViewFollowsTheKind(): void
    {
        $this->assertSame(
            '//invoice/quote/partial_quote_table',
            ClientTables::view('quote_sent_table'),
        );
        $this->assertSame(
            '//invoice/inv/partial_inv_table',
            ClientTables::view('invoice_sent_table'),
        );
    }

    public function testHasKnowsOnlyTheRegisteredTables(): void
    {
        $this->assertTrue(ClientTables::has('invoice_table'));
        $this->assertFalse(ClientTables::has('invoice'));
        $this->assertFalse(ClientTables::has(''));
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function targets(): array
    {
        return [
            'a table' => ['client-invoice_paid_table', self::PAID],
            'a quote table' => ['client-quote_table', 'quote_table'],
            'no prefix' => [self::PAID, null],
            'unknown table' => ['client-nonsense', null],
            'the body' => ['body', null],
            'empty' => ['', null],
        ];
    }

    #[DataProvider('targets')]
    public function testAnHtmxTargetNamesATableOrNothing(
        string $target,
        ?string $key,
    ): void {
        $this->assertSame($key, ClientTables::keyFromTarget($target));
    }

    public function testTheAddressBarsQueryAndPathAreRead(): void
    {
        $address = 'http://inv.myhost/en/invoice/client/view/7'
            . '?quote_table_page=2&x[]=1';
        $this->assertSame(
            ['quote_table_page' => '2', 'x' => ['1']],
            ClientTables::queryOf($address),
        );
        $this->assertSame([], ClientTables::queryOf(''));
        $this->assertSame(
            '/en/invoice/client/view/7',
            ClientTables::pathOf($address, '/fallback'),
        );
        $this->assertSame('/fallback', ClientTables::pathOf('', '/fallback'));
    }

    public function testPagesInReadsEveryTablesOwnParameter(): void
    {
        $pages = ClientTables::pagesIn([
            'invoice_paid_table_page' => '2',
            'quote_table_page' => 'x',
            'invoice_table_page' => ['3'],
            'other' => '5',
        ]);
        $this->assertCount(21, $pages);
        $this->assertSame('2', $pages['invoice_paid_table_page']);
        $this->assertNull($pages['quote_table_page']);
        $this->assertNull($pages['invoice_table_page']);
        $this->assertArrayNotHasKey('other', $pages);
    }

    public function testCarriedLeavesOutTheTableItself(): void
    {
        $carried = ClientTables::carried(
            ['invoice_paid_table_page' => '2', 'quote_table_page' => '4'],
            self::PAID,
        );
        $this->assertCount(20, $carried);
        $this->assertArrayNotHasKey('invoice_paid_table_page', $carried);
        $this->assertSame('4', $carried['quote_table_page']);
        $this->assertNull($carried['invoice_draft_table_page']);
    }

    public function testAClickTakesTheOthersFromTheAddressBar(): void
    {
        $pages = ClientTables::clickedPages(
            ['quote_sent_table_page' => '2', 'invoice_paid_table_page' => '3'],
            ['invoice_paid_table_page' => '1', 'quote_sent_table_page' => '9'],
            self::PAID,
        );
        $this->assertSame(
            ['quote_sent_table_page' => '2', 'invoice_paid_table_page' => '1'],
            $pages,
        );
    }

    public function testAClickOnPageOneDropsTheTablesOwnParameter(): void
    {
        $pages = ClientTables::clickedPages(
            ['quote_sent_table_page' => '2', 'invoice_paid_table_page' => '3'],
            [],
            self::PAID,
        );
        $this->assertSame(['quote_sent_table_page' => '2'], $pages);
    }

    /**
     * @return array<string, array{array<array-key, array|string>, int, int, int}>
     */
    public static function pages(): array
    {
        $key = 'invoice_paid_table_page';
        return [
            'no page' => [[], 25, 10, 1],
            'page 2' => [[$key => '2'], 25, 10, 2],
            'the last page' => [[$key => '3'], 25, 10, 3],
            'past the last page' => [[$key => '9'], 25, 10, 3],
            'page 0' => [[$key => '0'], 25, 10, 1],
            'not a number' => [[$key => 'x'], 25, 10, 1],
            'negative' => [[$key => '-2'], 25, 10, 1],
            'an array' => [[$key => ['2']], 25, 10, 1],
            'another table' => [['invoice_draft_table_page' => '2'], 25, 10, 1],
            'no rows' => [[$key => '4'], 0, 10, 1],
            'an exact multiple' => [[$key => '3'], 20, 10, 2],
            'a size of 0' => [[$key => '2'], 3, 0, 2],
            'a huge number' => [[$key => '99999999999999999999'], 25, 10, 3],
        ];
    }

    /**
     * @param array<array-key, mixed> $query
     */
    #[DataProvider('pages')]
    public function testThePageStaysBetweenTheFirstAndTheLast(
        array $query,
        int $total,
        int $size,
        int $expected,
    ): void {
        $this->assertSame(
            $expected,
            ClientTables::pageFrom($query, self::PAID, $total, $size),
        );
    }
}
