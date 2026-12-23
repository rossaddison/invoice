<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Peppol;

use App\Infrastructure\Persistence\ClientPeppol\ClientPeppol;
use App\Invoice\Peppol\PeppolDemoData;
use Testo\Assert;
use Testo\Test;

/**
 * The invented Peppol values are complete, and filling one field sets that
 * field alone.
 */
#[Test]
final class PeppolDemoDataTest
{
    public function everyClientPeppolFieldHasAValue(): void
    {
        $values = PeppolDemoData::clientPeppolValues();
        Assert::same(count($values), 13);
        foreach ($values as $value) {
            Assert::true($value !== '');
        }
    }

    public function aNewRecordCarriesTheValues(): void
    {
        $peppol = PeppolDemoData::clientPeppol(7);
        Assert::same($peppol->getEndpointid(), '7300010000018');
        Assert::same($peppol->getEndpointidSchemeid(), '0088');
        Assert::same($peppol->getTaxschemeid(), 'VAT');
    }

    /**
     * @return array<string, string>
     */
    private function read(ClientPeppol $p): array
    {
        return [
            'endpointid' => $p->getEndpointid(),
            'endpointid_schemeid' => $p->getEndpointidSchemeid(),
            'identificationid' => $p->getIdentificationid(),
            'identificationid_schemeid' => $p->getIdentificationidSchemeid(),
            'taxschemecompanyid' => $p->getTaxschemecompanyid(),
            'taxschemeid' => $p->getTaxschemeid(),
            'legal_entity_registration_name'
                => $p->getLegalEntityRegistrationName(),
            'legal_entity_companyid' => $p->getLegalEntityCompanyid(),
            'legal_entity_companyid_schemeid'
                => $p->getLegalEntityCompanyidSchemeid(),
            'legal_entity_company_legal_form'
                => $p->getLegalEntityCompanyLegalForm(),
            'financial_institution_branchid'
                => $p->getFinancialInstitutionBranchid(),
            'accounting_cost' => $p->getAccountingCost(),
            'supplier_assigned_accountid'
                => $p->getSupplierAssignedAccountId(),
        ];
    }

    public function fillingAFieldSetsOnlyThatField(): void
    {
        $values = PeppolDemoData::clientPeppolValues();
        foreach ($values as $name => $value) {
            $peppol = new ClientPeppol(client_id: 7);
            $before = $this->read($peppol);
            PeppolDemoData::fill($peppol, $name);
            $after = $this->read($peppol);
            Assert::same($after[$name], $value);
            unset($before[$name], $after[$name]);
            Assert::same($after, $before);
        }
    }
    public function anUnknownFieldChangesNothing(): void
    {
        $peppol = PeppolDemoData::clientPeppol(7);
        $peppol->setEndpointid('');
        PeppolDemoData::fill($peppol, 'no_such_field');
        Assert::same($peppol->getEndpointid(), '');
    }

    public function anIdentifierIsNotFilledUnderAnotherScheme(): void
    {
        $peppol = new ClientPeppol(client_id: 7);
        // A retained scheme other than 0088 (for example 0208).
        $peppol->setEndpointidSchemeid('0208');

        Assert::false(PeppolDemoData::canFill($peppol, 'endpointid'));
        // The same pair, blank or ours, is fine.
        $peppol->setEndpointidSchemeid('');
        Assert::true(PeppolDemoData::canFill($peppol, 'endpointid'));
        $peppol->setEndpointidSchemeid(PeppolDemoData::SCHEME);
        Assert::true(PeppolDemoData::canFill($peppol, 'endpointid'));
    }

    public function aSchemeIsNotFilledBesideSomeoneElsesIdentifier(): void
    {
        $peppol = new ClientPeppol(client_id: 7);
        $peppol->setLegalEntityCompanyid('VIRTUAL-OTHER-ID');

        Assert::false(
            PeppolDemoData::canFill($peppol, 'legal_entity_companyid_schemeid'),
        );
        $peppol->setLegalEntityCompanyid('');
        Assert::true(
            PeppolDemoData::canFill($peppol, 'legal_entity_companyid_schemeid'),
        );
        $peppol->setLegalEntityCompanyid(
            PeppolDemoData::clientPeppolValues()['legal_entity_companyid'],
        );
        Assert::true(
            PeppolDemoData::canFill($peppol, 'legal_entity_companyid_schemeid'),
        );
    }

    public function everyPairIsCheckedAndOtherFieldsAlwaysFill(): void
    {
        $peppol = new ClientPeppol(client_id: 7);
        foreach (['identificationid', 'taxschemeid', 'accounting_cost'] as $p) {
            Assert::true(PeppolDemoData::canFill($peppol, $p));
        }
        $peppol->setIdentificationidSchemeid('0060');
        Assert::false(PeppolDemoData::canFill($peppol, 'identificationid'));
        Assert::true(PeppolDemoData::canFill($peppol, 'taxschemeid'));
        Assert::false(PeppolDemoData::canFill($peppol, 'no_such_field'));
        Assert::same(
            'identificationid_schemeid',
            PeppolDemoData::schemeOf('identificationid'),
        );
        Assert::null(PeppolDemoData::schemeOf('taxschemeid'));
    }
}
