<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

use App\Infrastructure\Persistence\ClientPeppol\ClientPeppol;
use App\Invoice\Peppol\PeppolDemoData;

/**
 * The Peppol details of the chain's client: a ClientPeppol with every field
 * the application requires before it will build an electronic invoice
 * (Inv\Trait\Peppol::clientPeppolRequiredFields), so the same client takes
 * the quote -> sales order -> invoice -> credit note chain and then the
 * Peppol tests.
 *
 * Virtual identifiers only: the endpoint, identification and company ids are GLNs
 * (scheme 0088) of 13 digits with a valid check digit, not any real party.
 */
final class ChainPeppolClient
{
    public const string ENDPOINT_ID = '7300010000018';

    public const string ENDPOINT_SCHEME = '0088';

    public static function forClient(int $clientId): ClientPeppol
    {
        return PeppolDemoData::clientPeppol($clientId);
    }
}
