<?php

declare(strict_types=1);

namespace App\Invoice\Peppol;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\ClientPeppol\ClientPeppol;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\InvAllowanceCharge\InvAllowanceCharge;
use App\Infrastructure\Persistence\InvItem\InvItem;
use App\Invoice\AppConstants;
use App\Invoice\ClientPeppol\ClientPeppolRepository;
use App\Invoice\DeliveryLocation\DeliveryLocationRepository;
use App\Invoice\InvAllowanceCharge\InvAllowanceChargeRepository;
use App\Invoice\PostalAddress\PostalAddressRepository;
use App\Invoice\SalesOrder\SalesOrderRepository;
use App\Invoice\SalesOrderItem\SalesOrderItemRepository;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\UnitPeppol\UnitPeppolRepository;

/**
 * Everything the Peppol document of an invoice needs, checked in one pass.
 *
 * Generating the document stops at the first thing it lacks, and each
 * missing thing is its own exception: fix one, try again, meet the next.
 * This asks the same questions as the generator does, all at once, and
 * says where each answer is entered. Nothing here changes data.
 */
final readonly class PeppolReadiness
{
    private const string INV_EDIT = 'inv/edit';

    public function __construct(
        private SettingRepository $settings,
        private ClientPeppolRepository $clientPeppols,
        private PostalAddressRepository $postalAddresses,
        private DeliveryLocationRepository $deliveryLocations,
        private SalesOrderRepository $salesOrders,
        private SalesOrderItemRepository $salesOrderItems,
        private UnitPeppolRepository $unitPeppols,
        private InvAllowanceChargeRepository $invAllowanceCharges,
    ) {
    }

    /**
     * Every ClientPeppol field the document needs, with the message key of
     * its label. The property is also the field's id on the client's
     * Peppol form.
     *
     * @return array<string, string>
     */
    public static function clientPeppolFields(): array
    {
        return [
            'endpointid' => 'client.peppol.endpointid',
            'endpointid_schemeid' => 'client.peppol.endpointid.schemeid',
            'identificationid' => 'client.peppol.identificationid',
            'identificationid_schemeid'
                => 'client.peppol.identificationid.schemeid',
            'taxschemecompanyid' => 'client.peppol.taxschemecompanyid',
            'taxschemeid' => 'client.peppol.taxschemeid',
            'legal_entity_registration_name'
                => 'client.peppol.legal.entity.registration.name',
            'legal_entity_companyid'
                => 'client.peppol.legal.entity.companyid',
            'legal_entity_companyid_schemeid'
                => 'client.peppol.legal.entity.companyid.schemeid',
            'legal_entity_company_legal_form'
                => 'client.peppol.legal.entity.company.legal.form',
            'financial_institution_branchid'
                => 'client.peppol.financial.institution.branchid',
            'accounting_cost' => 'client.peppol.accounting.cost',
            'supplier_assigned_accountid'
                => 'client.peppol.supplier.assigned.account.id',
        ];
    }

    /**
     * @return list<PeppolReadinessItem>
     */
    public function check(Inv $inv): array
    {
        $items = [$this->documentCurrency()];
        $client = $inv->getClient();
        $items[] = new PeppolReadinessItem(
            'peppol.readiness.client',
            $client !== null,
        );
        if ($client !== null) {
            array_push($items, ...$this->clientItems($client));
        }
        array_push($items, ...$this->invoiceItems($inv, $client));
        array_push($items, ...$this->lineItems($inv));
        array_push($items, ...$this->allowanceChargeItems($inv));
        return $items;
    }

    /**
     * @param list<PeppolReadinessItem> $items
     */
    public static function problems(array $items): int
    {
        return count(array_filter(
            $items,
            static fn (PeppolReadinessItem $i): bool => !$i->ok,
        ));
    }

    private function documentCurrency(): PeppolReadinessItem
    {
        $currency = $this->settings->getSetting(
            AppConstants::SETTING_PEPPOL_DOCUMENT_CURRENCY,
        );
        return new PeppolReadinessItem(
            'peppol.readiness.currency',
            trim($currency) !== '',
            null,
            'setting/tabIndex',
            [],
            'settings[' . AppConstants::SETTING_PEPPOL_DOCUMENT_CURRENCY . ']',
        );
    }

    /**
     * @return list<PeppolReadinessItem>
     */
    private function clientItems(Client $client): array
    {
        $clientId = $client->reqId();
        $items = [];
        $addressId = $client->getPostaladdressId();
        $address = $addressId === null || $addressId <= 0
            ? null
            : $this->postalAddresses->repoPostalAddressLoadedquery($addressId);
        $items[] = new PeppolReadinessItem(
            'peppol.readiness.postal.address',
            $address !== null,
            null,
            'client/edit',
            ['id' => $clientId, 'origin' => 'edit'],
            'postaladdress_field',
        );
        $peppol = $this->clientPeppols->repoClientPeppolLoadedquery($clientId);
        $items[] = new PeppolReadinessItem(
            'peppol.readiness.client.peppol',
            $peppol !== null,
            null,
            'clientpeppol/add',
            ['client_id' => $clientId],
        );
        if ($peppol !== null) {
            array_push($items, ...$this->clientPeppolItems($peppol, $clientId));
        }
        return $items;
    }

    /**
     * One item per field the client's Peppol record leaves empty.
     *
     * @return list<PeppolReadinessItem>
     */
    private function clientPeppolItems(
        ClientPeppol $peppol,
        int $clientId,
    ): array {
        $values = [
            'endpointid' => $peppol->getEndpointid(),
            'endpointid_schemeid' => $peppol->getEndpointidSchemeid(),
            'identificationid' => $peppol->getIdentificationid(),
            'identificationid_schemeid'
                => $peppol->getIdentificationidSchemeid(),
            'taxschemecompanyid' => $peppol->getTaxschemecompanyid(),
            'taxschemeid' => $peppol->getTaxschemeid(),
            'legal_entity_registration_name'
                => $peppol->getLegalEntityRegistrationName(),
            'legal_entity_companyid' => $peppol->getLegalEntityCompanyid(),
            'legal_entity_companyid_schemeid'
                => $peppol->getLegalEntityCompanyidSchemeid(),
            'legal_entity_company_legal_form'
                => $peppol->getLegalEntityCompanyLegalForm(),
            'financial_institution_branchid'
                => $peppol->getFinancialInstitutionBranchid(),
            'accounting_cost' => $peppol->getAccountingCost(),
            'supplier_assigned_accountid'
                => $peppol->getSupplierAssignedAccountId(),
        ];
        $items = [];
        foreach (self::clientPeppolFields() as $property => $labelKey) {
            // Blank (spaces only) counts as missing, like an empty value.
            if (trim($values[$property]) !== '') {
                continue;
            }
            $items[] = new PeppolReadinessItem(
                $labelKey,
                false,
                null,
                'clientpeppol/edit',
                ['client_id' => $clientId],
                $property,
            );
        }
        return $items;
    }

    /**
     * @return list<PeppolReadinessItem>
     */
    private function invoiceItems(Inv $inv, ?Client $client): array
    {
        $id = $inv->reqId();
        $locationId = (int) $inv->getDeliveryLocationId();
        $location = $locationId > 0
            ? $this->deliveryLocations->repoDeliveryLocationquery($locationId)
            : null;
        $gln = $location?->getGlobalLocationNumber();
        $note = $inv->getNote();
        $person = $inv->getClientPoPerson();
        $buyer = $client === null
            ? null
            : $this->clientPeppols
                ->repoClientPeppolLoadedquery($client->reqId())
                ?->getBuyerReference();
        return [
            new PeppolReadinessItem(
                'peppol.readiness.delivery.location',
                $gln !== null && $gln !== '',
                null,
                self::INV_EDIT,
                ['id' => $id],
                'delivery_location_id',
            ),
            new PeppolReadinessItem(
                'peppol.readiness.buyer.reference',
                ($person !== null && $person !== '')
                    || ($buyer !== null && $buyer !== ''),
                null,
                self::INV_EDIT,
                ['id' => $id],
                'client_po_person',
            ),
            new PeppolReadinessItem(
                'peppol.readiness.note',
                $note !== null && $note !== '',
                null,
                self::INV_EDIT,
                ['id' => $id],
                'note',
            ),
            $this->purchaseOrder($inv),
        ];
    }

    private function purchaseOrder(Inv $inv): PeppolReadinessItem
    {
        $soId = (int) $inv->getSoId();
        $number = $soId > 0
            ? $this->salesOrders->repoSalesOrderUnLoadedquery($soId)
                ?->getClientPoNumber()
            : $inv->getClientPoNumber();
        return new PeppolReadinessItem(
            'peppol.readiness.po.number',
            $number !== null && $number !== '',
            null,
            $soId > 0 ? 'salesorder/edit' : self::INV_EDIT,
            ['id' => $soId > 0 ? $soId : $inv->reqId()],
            'client_po_number',
        );
    }

    /**
     * The document level allowances and charges are in the document with
     * their VAT category: each needs a tax rate with a Peppol category code
     * and a percent, or the generator stops. Only failures are listed.
     *
     * @return list<PeppolReadinessItem>
     */
    private function allowanceChargeItems(Inv $inv): array
    {
        $failed = [];
        /** @var InvAllowanceCharge $ac */
        foreach ($this->invAllowanceCharges->repoACIquery($inv->reqId()) as $ac) {
            $template = $ac->getAllowanceCharge();
            $rate = $template?->getTaxRate();
            $code = $rate?->getPeppolTaxRateCode();
            if ($rate !== null && $code !== null && $code !== ''
                && $rate->getTaxRatePercent() !== null
            ) {
                continue;
            }
            $reason = $template?->getReason() ?? '';
            if ($rate !== null) {
                $route = 'taxrate/edit';
                $params = ['tax_rate_id' => $rate->reqId()];
                $fragment = 'peppol_tax_rate_code';
            } elseif ($template !== null) {
                // The template's own form has the tax rate select.
                $route = $template->getIdentifier()
                    ? 'allowancecharge/editCharge'
                    : 'allowancecharge/editAllowance';
                $params = ['id' => $template->reqId()];
                $fragment = 'tax_rate_id';
            } else {
                $route = 'invallowancecharge/edit';
                $params = ['id' => $ac->reqId()];
                $fragment = null;
            }
            $failed[] = new PeppolReadinessItem(
                'peppol.readiness.allowance.tax',
                false,
                $reason === '' ? '#' . $ac->reqId() : $reason,
                $route,
                $params,
                $fragment,
            );
        }
        return $failed;
    }

    /**
     * @return list<PeppolReadinessItem>
     */
    private function lineItems(Inv $inv): array
    {
        $lines = [];
        /** @var InvItem $item */
        foreach ($inv->getItems() as $item) {
            array_push($lines, ...$this->lineItem($item, $inv->reqId()));
        }
        return array_merge(
            [new PeppolReadinessItem('peppol.readiness.items', $lines !== [])],
            $lines,
        );
    }

    /**
     * What one invoice item needs, only the failures plus one pass for an
     * item that has everything.
     *
     * @return list<PeppolReadinessItem>
     */
    private function lineItem(InvItem $item, int $invId): array
    {
        $name = $item->getName() ?? '#' . $item->reqId();
        $failed = [];
        $product = $item->getProduct();
        if ($product === null) {
            $failed[] = new PeppolReadinessItem(
                'peppol.readiness.item.product',
                false,
                $name,
                'inv/edit',
                ['id' => $invId],
            );
        } else {
            array_push($failed, ...$this->productItems($item, $name));
        }
        $rate = $item->getTaxRate();
        $code = $rate?->getPeppolTaxRateCode();
        if ($rate === null || $code === null || $code === ''
            || $rate->getTaxRatePercent() === null
        ) {
            $failed[] = new PeppolReadinessItem(
                'peppol.readiness.item.tax',
                false,
                $name,
                'taxrate/edit',
                ['tax_rate_id' => $rate?->reqId() ?? 0],
                'peppol_tax_rate_code',
            );
        }
        array_push($failed, ...$this->salesOrderItemItems($item, $name));
        return $failed === []
            ? [new PeppolReadinessItem('peppol.readiness.item', true, $name)]
            : $failed;
    }

    /**
     * @return list<PeppolReadinessItem>
     */
    private function productItems(InvItem $item, string $name): array
    {
        $product = $item->getProduct();
        if ($product === null) {
            return [];
        }
        $failed = [];
        $unitId = (int) $product->getUnitPeppolId();
        $unit = $unitId > 0
            ? $this->unitPeppols->repoUnitPeppolLoadedquery($unitId)
            : null;
        if ($unit === null) {
            $failed[] = new PeppolReadinessItem(
                'peppol.readiness.item.unit',
                false,
                $name,
                'product/edit',
                ['id' => $product->reqId()],
            );
        }
        $list = $product->getProductIccListid();
        $classification = $product->getProductIccId();
        if ($list === null || $list === ''
            || $classification === null || $classification === ''
        ) {
            $failed[] = new PeppolReadinessItem(
                'peppol.readiness.item.classification',
                false,
                $name,
                'product/edit',
                ['id' => $product->reqId()],
            );
        }
        return $failed;
    }

    /**
     * An item copied from a sales order must carry that order item's
     * purchase order item and line numbers.
     *
     * @return list<PeppolReadinessItem>
     */
    private function salesOrderItemItems(InvItem $item, string $name): array
    {
        $soItemId = (int) $item->getSoItemId();
        if ($soItemId <= 0) {
            return [];
        }
        $soItem = $this->salesOrderItems->repoSalesOrderItemquery($soItemId);
        $itemNo = $soItem?->getPeppolPoItemid();
        $lineNo = $soItem?->getPeppolPoLineid();
        if ($itemNo !== null && $itemNo !== ''
            && $lineNo !== null && $lineNo !== ''
        ) {
            return [];
        }
        return [new PeppolReadinessItem(
            'peppol.readiness.item.po',
            false,
            $name,
            'salesorderitem/edit',
            ['id' => $soItemId],
        )];
    }
}
