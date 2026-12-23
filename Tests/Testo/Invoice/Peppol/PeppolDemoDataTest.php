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
}
