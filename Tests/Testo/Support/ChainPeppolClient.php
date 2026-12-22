<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

use App\Infrastructure\Persistence\ClientPeppol\ClientPeppol;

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
        return new ClientPeppol(
            client_id: $clientId,
            endpointid: self::ENDPOINT_ID,
            endpointid_schemeid: self::ENDPOINT_SCHEME,
            identificationid: '0000000000024',
            identificationid_schemeid: self::ENDPOINT_SCHEME,
            taxschemecompanyid: 'ZZ000000000',
            taxschemeid: 'VAT',
            legal_entity_registration_name: 'Virtual Client Ltd',
            legal_entity_companyid: '7300010000025',
            legal_entity_companyid_schemeid: '0088',
            legal_entity_company_legal_form: 'Private limited company',
            financial_institution_branchid: 'VIRTUALBRANCH1',
            accounting_cost: 'VIRTUAL-COST-1',
            supplier_assigned_accountid: 'VIRTUAL-ACC-1',
            buyer_reference: 'VIRTUAL-BUYER-1',
        );
    }
}
