<?php

declare(strict_types=1);

namespace App\Invoice\Peppol;

use App\Infrastructure\Persistence\ClientPeppol\ClientPeppol;

/**
 * Invented Peppol values for testing. Every value is virtual: the numbers
 * are well-formed (GS1 check digits, a ZZ postcode) but belong to nobody.
 */
final class PeppolDemoData
{
    public const string SCHEME = '0088';

    public const string GLN = '0000000000000';

    public const string POSTCODE = 'ZZ1 1ZZ';

    public const string PERSON = 'Virtual Person';

    public const string PO_NUMBER = 'VIRTUAL-PO-1';

    public const string NOTE = 'Virtual note';

    public const string ICC_LIST = 'SRV';

    public const string ICC_ID = '9999999';

    public const string UNIT_CODE = 'C62';

    /**
     * The client's Peppol fields, by property name.
     *
     * @return array<string, string>
     */
    public static function clientPeppolValues(): array
    {
        return [
            'endpointid' => '7300010000018',
            'endpointid_schemeid' => self::SCHEME,
            'identificationid' => '0000000000024',
            'identificationid_schemeid' => self::SCHEME,
            'taxschemecompanyid' => 'ZZ000000000',
            'taxschemeid' => 'VAT',
            'legal_entity_registration_name' => 'Virtual Client Ltd',
            'legal_entity_companyid' => '7300010000025',
            'legal_entity_companyid_schemeid' => self::SCHEME,
            'legal_entity_company_legal_form' => 'Private limited company',
            'financial_institution_branchid' => 'VIRTUALBRANCH1',
            'accounting_cost' => 'VIRTUAL-COST-1',
            'supplier_assigned_accountid' => 'VIRTUAL-ACC-1',
        ];
    }

    public static function clientPeppol(int $clientId): ClientPeppol
    {
        $v = self::clientPeppolValues();
        return new ClientPeppol(
            client_id: $clientId,
            endpointid: $v['endpointid'],
            endpointid_schemeid: $v['endpointid_schemeid'],
            identificationid: $v['identificationid'],
            identificationid_schemeid: $v['identificationid_schemeid'],
            taxschemecompanyid: $v['taxschemecompanyid'],
            taxschemeid: $v['taxschemeid'],
            legal_entity_registration_name:
                $v['legal_entity_registration_name'],
            legal_entity_companyid: $v['legal_entity_companyid'],
            legal_entity_companyid_schemeid:
                $v['legal_entity_companyid_schemeid'],
            legal_entity_company_legal_form:
                $v['legal_entity_company_legal_form'],
            financial_institution_branchid:
                $v['financial_institution_branchid'],
            accounting_cost: $v['accounting_cost'],
            supplier_assigned_accountid: $v['supplier_assigned_accountid'],
            buyer_reference: 'VIRTUAL-BUYER-1',
        );
    }

    /**
     * Each identifier and the field holding its scheme. The virtual values
     * are for scheme 0088 only, so an identifier is not filled under
     * another scheme, nor a scheme beside an identifier that is not ours.
     */
    private const array SCHEME_OF = [
        'endpointid' => 'endpointid_schemeid',
        'identificationid' => 'identificationid_schemeid',
        'legal_entity_companyid' => 'legal_entity_companyid_schemeid',
    ];

    /** The field holding the scheme of an identifier; null for any other. */
    public static function schemeOf(string $property): ?string
    {
        return self::SCHEME_OF[$property] ?? null;
    }

    /** What a field of a client's Peppol record holds now. */
    public static function current(ClientPeppol $peppol, string $property): string
    {
        return match ($property) {
            'endpointid' => $peppol->getEndpointid(),
            'endpointid_schemeid' => $peppol->getEndpointidSchemeid(),
            'identificationid' => $peppol->getIdentificationid(),
            'identificationid_schemeid'
                => $peppol->getIdentificationidSchemeid(),
            'legal_entity_companyid' => $peppol->getLegalEntityCompanyid(),
            'legal_entity_companyid_schemeid'
                => $peppol->getLegalEntityCompanyidSchemeid(),
            default => '',
        };
    }

    /**
     * Whether the virtual value suits the record. An identifier needs its
     * scheme blank or 0088; a scheme needs its identifier blank or ours.
     * Anything else is the client's own data, which is not overwritten with
     * a value the scheme would reject.
     */
    public static function canFill(ClientPeppol $peppol, string $property): bool
    {
        $values = self::clientPeppolValues();
        return array_key_exists($property, $values)
            && self::suitsRecord($peppol, $property, $values);
    }

    /**
     * @param array<string, string> $values
     */
    private static function suitsRecord(
        ClientPeppol $peppol,
        string $property,
        array $values,
    ): bool {
        $scheme = self::schemeOf($property);
        if ($scheme !== null) {
            return self::blankOr($peppol, $scheme, self::SCHEME);
        }
        $identifier = array_search($property, self::SCHEME_OF, true);
        return !is_string($identifier)
            || self::blankOr($peppol, $identifier, $values[$identifier]);
    }

    /**
     * Whether a field of the record is blank or already holds our value.
     */
    private static function blankOr(
        ClientPeppol $peppol,
        string $property,
        string $ours,
    ): bool {
        $held = trim(self::current($peppol, $property));
        return $held === '' || $held === $ours;
    }

    /**
     * Sets one field of a client's Peppol record to its virtual value.
     */
    public static function fill(ClientPeppol $peppol, string $property): void
    {
        $value = self::clientPeppolValues()[$property] ?? null;
        if ($value === null) {
            return;
        }
        match ($property) {
            'endpointid' => $peppol->setEndpointid($value),
            'endpointid_schemeid' => $peppol->setEndpointidSchemeid($value),
            'identificationid' => $peppol->setIdentificationid($value),
            'identificationid_schemeid'
                => $peppol->setIdentificationidSchemeid($value),
            'taxschemecompanyid' => $peppol->setTaxschemecompanyid($value),
            'taxschemeid' => $peppol->setTaxschemeid($value),
            'legal_entity_registration_name'
                => $peppol->setLegalEntityRegistrationName($value),
            'legal_entity_companyid'
                => $peppol->setLegalEntityCompanyid($value),
            'legal_entity_companyid_schemeid'
                => $peppol->setLegalEntityCompanyidSchemeid($value),
            'legal_entity_company_legal_form'
                => $peppol->setLegalEntityCompanyLegalForm($value),
            'financial_institution_branchid'
                => $peppol->setFinancialInstitutionBranchid($value),
            'accounting_cost' => $peppol->setAccountingCost($value),
            'supplier_assigned_accountid'
                => $peppol->setSupplierAssignedAccountId($value),
            default => null,
        };
    }
}
