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

    private const array STATUSES = [
        '4' => ['label' => 'paid', 'class' => 'success', 'href' => 4],
    ];

    /** @var EntityReader<array-key, array|object> */
    private EntityReader $allRows;

    /** @var EntityReader<array-key, array|object> */
    private EntityReader $statusRows;

    #[\Override]
    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }

    /**
     * The status the tables are asked for is 4 (paid invoices) and 2 (sent
     * quotes): a call with another status finds no expectation and fails.
     */
    private function data(
        int $all,
        int $withStatus,
        int $limit = 10,
    ): ClientTableData {
        $this->allRows = TypedMock::of(EntityReader::class);
        $this->statusRows = TypedMock::of(EntityReader::class);
        $invoices = TypedMock::of(InvRepository::class);
        $invoices->shouldReceive('repoCountByClient')
            ->with(self::CLIENT)->andReturn($all);
        $invoices->shouldReceive('byClientInvStatusCount')
            ->with(self::CLIENT, 4)->andReturn($withStatus);
        $invoices->shouldReceive('repoClient')
            ->with(self::CLIENT)->andReturn($this->allRows);
        $invoices->shouldReceive('byClientInvStatus')
            ->with(self::CLIENT, 4)->andReturn($this->statusRows);
        $invoices->shouldReceive('getStatuses')
            ->andReturn(self::STATUSES);
        $quotes = TypedMock::of(QuoteRepository::class);
        $quotes->shouldReceive('repoCountByClient')
            ->with(self::CLIENT)->andReturn($all);
        $quotes->shouldReceive('byClientQuoteStatusCount')
            ->with(self::CLIENT, 2)->andReturn($withStatus);
        $quotes->shouldReceive('repoClient')
            ->with(self::CLIENT)->andReturn($this->allRows);
        $quotes->shouldReceive('byClientQuoteStatus')
            ->with(self::CLIENT, 2)->andReturn($this->statusRows);
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('positiveListLimit')->andReturn($limit);
        return new ClientTableData(
            $invoices,
            $quotes,
            $settings,
            TypedMock::of(TranslatorInterface::class),
        );
    }

    public function testTheAllInvoicesTableHasAllTheInvoices(): void
    {
        $session = TypedMock::of(SessionInterface::class);
        $data = $this->data(63, 14)
            ->invoiceTable('invoice_table', self::CLIENT, [], $session);
        $this->assertSame(63, $data['invoice_count']);
        $this->assertSame($this->allRows, $data['invoices']);
        $this->assertSame('invoice_table', $data['table_key']);
        $this->assertSame(1, $data['page']);
        $this->assertSame($session, $data['session'] ?? null);
        $this->assertSame(self::STATUSES, $data['inv_statuses']);
    }

    public function testAStatusTableHasItsOwnInvoicesAndGetsNoSession(): void
    {
        $session = TypedMock::of(SessionInterface::class);
        $data = $this->data(63, 14)
            ->invoiceTable('invoice_paid_table', self::CLIENT, [], $session);
        $this->assertSame(14, $data['invoice_count']);
        $this->assertSame($this->statusRows, $data['invoices']);
        $this->assertArrayNotHasKey('session', $data);
    }

    public function testTheAllInvoicesTableWithoutASessionGetsNone(): void
    {
        $data = $this->data(63, 14)
            ->invoiceTable('invoice_table', self::CLIENT, []);
        $this->assertArrayNotHasKey('session', $data);
    }

    public function testQuoteTablesAreGivenQuotes(): void
    {
        $all = $this->data(30, 12)
            ->quoteTable('quote_table', self::CLIENT, []);
        $this->assertSame(30, $all['quote_count']);
        $this->assertSame($this->allRows, $all['quotes']);
        $this->assertArrayNotHasKey('invoices', $all);
        $sent = $this->data(30, 12)
            ->quoteTable('quote_sent_table', self::CLIENT, []);
        $this->assertSame(12, $sent['quote_count']);
        $this->assertSame($this->statusRows, $sent['quotes']);
    }

    public function testEachTableTakesItsPageFromItsOwnParameter(): void
    {
        $query = [
            'invoice_paid_table_page' => '2',
            'invoice_sent_table_page' => '3',
        ];
        $paid = $this->data(63, 14)
            ->invoiceTable('invoice_paid_table', self::CLIENT, $query);
        $all = $this->data(63, 14)
            ->invoiceTable('invoice_table', self::CLIENT, $query);
        $this->assertSame(2, $paid['page']);
        $this->assertSame(1, $all['page']);
    }

    public function testATableCarriesTheOtherTablesPages(): void
    {
        $query = [
            'invoice_paid_table_page' => '2',
            'invoice_sent_table_page' => '3',
        ];
        $paid = $this->data(63, 14)
            ->invoiceTable('invoice_paid_table', self::CLIENT, $query);
        $carried = $paid['carried'];
        $this->assertCount(20, $carried);
        $this->assertSame('3', $carried['invoice_sent_table_page']);
        $this->assertArrayNotHasKey('invoice_paid_table_page', $carried);
    }

    public function testAPageBeyondTheLastIsHeldAtTheLast(): void
    {
        $data = $this->data(63, 14, 4)->invoiceTable(
            'invoice_paid_table',
            self::CLIENT,
            ['invoice_paid_table_page' => '99'],
        );
        $this->assertSame(4, $data['page']);
    }

    public function testAListLimitOfOneHasAPagePerRow(): void
    {
        $data = $this->data(5, 5, 1)->quoteTable(
            'quote_table',
            self::CLIENT,
            ['quote_table_page' => '9'],
        );
        $this->assertSame(5, $data['page']);
    }

    public function testForGivesEachKindItsOwnShape(): void
    {
        $quotes = $this->data(30, 12)->for('quote_table', self::CLIENT, []);
        $this->assertArrayHasKey('quote_count', $quotes);
        $invoices = $this->data(63, 14)
            ->for('invoice_table', self::CLIENT, []);
        $this->assertArrayHasKey('invoice_count', $invoices);
    }

    public function testATableThatIsNotOnTheClientPageIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->data(1, 1)->for('invoice_tabel', self::CLIENT, []);
    }

    public function testAQuoteTableIsNotBuiltAsAnInvoiceTable(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->data(1, 1)->invoiceTable('quote_table', self::CLIENT, []);
    }
}