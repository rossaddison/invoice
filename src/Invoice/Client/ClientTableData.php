<?php

declare(strict_types=1);

namespace App\Invoice\Client;

use App\Invoice\Inv\InvRepository;
use App\Invoice\Quote\QuoteRepository;
use App\Invoice\Setting\SettingRepository;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * What one of the tables on a client's page is given to render: its rows, how
 * many there are, and the page the query names for that table.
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
     * @param array<array-key, array|string> $query
     * @return array<string, mixed>
     */
    public function for(
        string $key,
        int $clientId,
        array $query,
        ?SessionInterface $session = null,
    ): array {
        if (!ClientTables::has($key)) {
            throw new \InvalidArgumentException(
                'Not a table on the client page: ' . $key,
            );
        }
        $status = ClientTables::status($key);
        $pageSize = max(1, (int) $this->settings->getSetting('default_list_limit'));
        if (ClientTables::QUOTE === ClientTables::kind($key)) {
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
                'page' => ClientTables::pageFrom(
                    $query,
                    $key,
                    $count,
                    $pageSize,
                ),
            ];
        }
        $count = null === $status
            ? $this->invoices->repoCountByClient($clientId)
            : $this->invoices->byClientInvStatusCount($clientId, $status);
        $data = [
            'invoice_count' => $count,
            'invoices' => null === $status
                ? $this->invoices->repoClient($clientId)
                : $this->invoices->byClientInvStatus($clientId, $status),
            'inv_statuses' => $this->invoices->getStatuses($this->translator),
            'table_key' => $key,
            'carried' => ClientTables::carried($query, $key),
            'page' => ClientTables::pageFrom(
                $query,
                $key,
                $count,
                $pageSize,
            ),
        ];
        if (null === $status && null !== $session) {
            $data['session'] = $session;
        }
        return $data;
    }
}
