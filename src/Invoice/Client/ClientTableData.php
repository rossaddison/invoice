<?php

declare(strict_types=1);

namespace App\Invoice\Client;

use App\Invoice\Inv\InvRepository;
use App\Invoice\Quote\QuoteRepository;
use App\Invoice\Setting\SettingRepository;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * What one of the tables on a client's page is given to render: its rows, how
 * many there are, and the page the query names for that table.
 *
 * @psalm-type Query = array<array-key, array|string>
 * @psalm-type Statuses = array<array-key, array<string, int|string>>
 * @psalm-type QuoteTable = array{
 *     quote_count: int,
 *     quotes: EntityReader<array-key, array|object>,
 *     table_key: string,
 *     carried: array<string, string|null>,
 *     page: positive-int
 * }
 * @psalm-type InvoiceTable = array{
 *     invoice_count: int,
 *     invoices: EntityReader<array-key, array|object>,
 *     inv_statuses: Statuses,
 *     table_key: string,
 *     carried: array<string, string|null>,
 *     page: positive-int,
 *     session?: SessionInterface
 * }
 */
final readonly class ClientTableData
{
    public function __construct(
        private InvRepository $invoices,
        private QuoteRepository $quotes,
        private SettingRepository $settings,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @psalm-param Query $query
     * @psalm-return QuoteTable|InvoiceTable
     */
    public function for(
        string $key,
        int $clientId,
        array $query,
        ?SessionInterface $session = null,
    ): array {
        return ClientTables::QUOTE === ClientTables::kind($key)
            ? $this->quoteTable($key, $clientId, $query)
            : $this->invoiceTable($key, $clientId, $query, $session);
    }

    /**
     * @psalm-param Query $query
     * @psalm-return QuoteTable
     */
    public function quoteTable(
        string $key,
        int $clientId,
        array $query,
    ): array {
        $status = $this->statusOf($key, ClientTables::QUOTE);
        $count = null === $status
            ? $this->quotes->repoCountByClient($clientId)
            : $this->quotes->byClientQuoteStatusCount($clientId, $status);
        return [
            'quote_count' => $count,
            'quotes' => null === $status
                ? $this->quotes->repoClient($clientId)
                : $this->quotes->byClientQuoteStatus($clientId, $status),
            'table_key' => $key,
            'carried' => ClientTables::carried($query, $key),
            'page' => $this->pageOf($query, $key, $count),
        ];
    }

    /**
     * @psalm-param Query $query
     * @psalm-return InvoiceTable
     */
    public function invoiceTable(
        string $key,
        int $clientId,
        array $query,
        ?SessionInterface $session = null,
    ): array {
        $status = $this->statusOf($key, ClientTables::INVOICE);
        $count = null === $status
            ? $this->invoices->repoCountByClient($clientId)
            : $this->invoices->byClientInvStatusCount($clientId, $status);
        /** @var Statuses $statuses */
        $statuses = $this->invoices->getStatuses($this->translator);
        $data = [
            'invoice_count' => $count,
            'invoices' => null === $status
                ? $this->invoices->repoClient($clientId)
                : $this->invoices->byClientInvStatus($clientId, $status),
            'inv_statuses' => $statuses,
            'table_key' => $key,
            'carried' => ClientTables::carried($query, $key),
            'page' => $this->pageOf($query, $key, $count),
        ];
        if (null === $status && null !== $session) {
            $data['session'] = $session;
        }
        return $data;
    }

    /**
     * The status the table lists (null: all), after checking the key names a
     * table of the kind.
     */
    private function statusOf(string $key, string $kind): ?int
    {
        if ($kind !== ClientTables::kind($key)) {
            throw new \InvalidArgumentException(
                'Not a ' . $kind . ' table on the client page: ' . $key,
            );
        }
        return ClientTables::status($key);
    }

    /**
     * @psalm-param Query $query
     * @psalm-return positive-int
     */
    private function pageOf(array $query, string $key, int $count): int
    {
        return ClientTables::pageFrom(
            $query,
            $key,
            $count,
            $this->settings->positiveListLimit(),
        );
    }
}
