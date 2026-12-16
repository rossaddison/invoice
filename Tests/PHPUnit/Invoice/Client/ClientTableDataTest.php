<?php

declare(strict_types=1);

namespace Tests\PHPUnit\Invoice\Client;

use App\Invoice\Client\ClientTableData;
use App\Invoice\Inv\InvRepository;
use App\Invoice\Quote\QuoteRepository;
use App\Invoice\Setting\SettingRepository;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * What a table on a client's page is given: which rows, how many, and the
 * page its own query parameter names.
 */
final class ClientTableDataTest extends TestCase
{
    private const int CLIENT = 7;

    #[\Override]
    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }

    private function data(
        int $all,
        int $withStatus,
        string $limit = '10',
    ): ClientTableData {
        $rows = TypedMock::of(EntityReader::class);
        $invoices = TypedMock::of(InvRepository::class);
        $invoices->shouldReceive('repoCountByClient')
            ->with(self::CLIENT)->andReturn($all);
        $invoices->shouldReceive('byClientInvStatusCount')
            ->andReturn($withStatus);
        $invoices->shouldReceive('repoClient')
            ->with(self::CLIENT)->andReturn($rows);
        $invoices->shouldReceive('byClientInvStatus')->andReturn($rows);
        $invoices->shouldReceive('getStatuses')->andReturn(['paid']);
        $quotes = TypedMock::of(QuoteRepository::class);
        $quotes->shouldReceive('repoCountByClient')
            ->with(self::CLIENT)->andReturn($all);
        $quotes->shouldReceive('byClientQuoteStatusCount')
            ->andReturn($withStatus);
        $quotes->shouldReceive('repoClient')
            ->with(self::CLIENT)->andReturn($rows);
        $quotes->shouldReceive('byClientQuoteStatus')->andReturn($rows);
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')
            ->with('default_list_limit')->andReturn($limit);
        return new ClientTableData(
            $invoices,
            $quotes,
            $settings,
            TypedMock::of(TranslatorInterface::class),
        );
    }

    public function testTheAllInvoicesTableCountsAllTheInvoices(): void
    {
        $session = TypedMock::of(SessionInterface::class);
        $data = $this->data(63, 14)
            ->for('invoice_table', self::CLIENT, [], $session);
        $this->assertSame(63, $data['invoice_count']);
        $this->assertSame('invoice_table', $data['table_key']);
        $this->assertSame(1, $data['page']);
        $this->assertSame($session, $data['session']);
        $this->assertSame(['paid'], $data['inv_statuses']);
        $this->assertArrayHasKey('invoices', $data);
    }

    public function testAStatusTableCountsItsOwnInvoicesAndGetsNoSession(): void
    {
        $session = TypedMock::of(SessionInterface::class);
        $data = $this->data(63, 14)
            ->for('invoice_paid_table', self::CLIENT, [], $session);
        $this->assertSame(14, $data['invoice_count']);
        $this->assertArrayNotHasKey('session', $data);
    }

    public function testTheAllInvoicesTableWithoutASessionGetsNone(): void
    {
        $data = $this->data(63, 14)->for('invoice_table', self::CLIENT, []);
        $this->assertArrayNotHasKey('session', $data);
    }

    public function testQuoteTablesAreGivenQuotes(): void
    {
        $all = $this->data(30, 12)->for('quote_table', self::CLIENT, []);
        $this->assertSame(30, $all['quote_count']);
        $this->assertArrayHasKey('quotes', $all);
        $this->assertArrayNotHasKey('invoices', $all);
        $sent = $this->data(30, 12)
            ->for('quote_sent_table', self::CLIENT, []);
        $this->assertSame(12, $sent['quote_count']);
    }

    public function testEachTableTakesItsPageFromItsOwnParameter(): void
    {
        $query = [
            'invoice_paid_table_page' => '2',
            'invoice_draft_table_page' => '3',
        ];
        $paid = $this->data(63, 14)
            ->for('invoice_paid_table', self::CLIENT, $query);
        $draft = $this->data(63, 41)
            ->for('invoice_draft_table', self::CLIENT, $query);
        $sent = $this->data(63, 8)
            ->for('invoice_sent_table', self::CLIENT, $query);
        $this->assertSame(2, $paid['page']);
        $this->assertSame(3, $draft['page']);
        $this->assertSame(1, $sent['page']);
    }

    public function testAPageBeyondTheLastIsHeldAtTheLast(): void
    {
        $data = $this->data(63, 14, '4')->for(
            'invoice_paid_table',
            self::CLIENT,
            ['invoice_paid_table_page' => '99'],
        );
        $this->assertSame(4, $data['page']);
    }

    public function testAnUnsetListLimitDoesNotDivideByZero(): void
    {
        $data = $this->data(5, 5, '')->for(
            'quote_table',
            self::CLIENT,
            ['quote_table_page' => '9'],
        );
        $this->assertSame(5, $data['page']);
    }
}
