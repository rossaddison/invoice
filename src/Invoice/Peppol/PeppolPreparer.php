<?php

declare(strict_types=1);

namespace App\Invoice\Peppol;

use App\Infrastructure\Persistence\DeliveryLocation\DeliveryLocation;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\PostalAddress\PostalAddress;
use App\Infrastructure\Persistence\Setting\Setting;
use App\Invoice\AppConstants;
use App\Invoice\Client\ClientRepository;
use App\Invoice\ClientPeppol\ClientPeppolRepository;
use App\Invoice\DeliveryLocation\DeliveryLocationRepository;
use App\Invoice\Inv\InvRepository;
use App\Invoice\PostalAddress\PostalAddressRepository;
use App\Invoice\Product\ProductRepository;
use App\Invoice\SalesOrder\SalesOrderRepository;
use App\Invoice\SalesOrderItem\SalesOrderItemRepository;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\TaxRate\TaxRateRepository;
use App\Invoice\UnitPeppol\UnitPeppolRepository;

/**
 * Fills what PeppolReadiness finds missing with invented values, so an
 * invoice can be sent through the Peppol flow for testing. It fills only
 * what is missing and never overwrites a value that is there. Without
 * $apply it changes nothing and says what it would do.
 */
final readonly class PeppolPreparer
{
    public function __construct(
        private PeppolReadiness $readiness,
        private SettingRepository $settings,
        private ClientRepository $clients,
        private ClientPeppolRepository $clientPeppols,
        private PostalAddressRepository $postalAddresses,
        private DeliveryLocationRepository $deliveryLocations,
        private InvRepository $invoices,
        private SalesOrderRepository $salesOrders,
        private SalesOrderItemRepository $salesOrderItems,
        private ProductRepository $products,
        private TaxRateRepository $taxRates,
        private UnitPeppolRepository $unitPeppols,
    ) {
    }

    /**
     * @return list<string> what was (or would be) done, and what cannot be
     */
    public function prepare(Inv $inv, bool $apply): array
    {
        $log = [];
        $done = [];
        foreach ($this->readiness->check($inv) as $item) {
            if ($item->ok) {
                continue;
            }
            $key = $item->labelKey . '|' . implode(',', $item->routeParams)
                . '|' . ($item->fragment ?? '');
            if (isset($done[$key])) {
                continue;
            }
            $done[$key] = true;
            $log[] = $this->fix($inv, $item, $apply);
        }
        return $log;
    }

    private function fix(
        Inv $inv,
        PeppolReadinessItem $item,
        bool $apply,
    ): string {
        $text = match ($item->labelKey) {
            'peppol.readiness.currency' => $this->currency($apply),
            'peppol.readiness.postal.address'
                => $this->postalAddress($inv, $apply),
            'peppol.readiness.client.peppol'
                => $this->clientPeppol($inv, $apply),
            'peppol.readiness.delivery.location'
                => $this->deliveryLocation($inv, $apply),
            'peppol.readiness.buyer.reference' => $this->invoiceField(
                $inv,
                $apply,
                'contact person',
                static fn () => $inv->setClientPoPerson(
                    PeppolDemoData::PERSON,
                ),
            ),
            'peppol.readiness.note' => $this->invoiceField(
                $inv,
                $apply,
                'note',
                static fn () => $inv->setNote(PeppolDemoData::NOTE),
            ),
            'peppol.readiness.po.number'
                => $this->purchaseOrder($inv, $item, $apply),
            'peppol.readiness.item.unit' => $this->unit($item, $apply),
            'peppol.readiness.item.classification'
                => $this->classification($item, $apply),
            'peppol.readiness.item.tax',
            'peppol.readiness.allowance.tax'
                => $this->taxRate($item, $apply),
            'peppol.readiness.item.po' => $this->orderItem($item, $apply),
            default => $item->route === 'clientpeppol/edit'
                ? $this->clientPeppolField($item, $apply)
                : null,
        };
        if ($text === null) {
            $detail = $item->detail === null ? '' : ' (' . $item->detail . ')';
            return 'CANNOT FIX ' . $item->labelKey . $detail
                . ($item->fragment === null ? '' : ' ' . $item->fragment)
                . ': enter it yourself';
        }
        return ($apply ? 'DONE ' : 'WOULD ') . $text;
    }

    private function currency(bool $apply): string
    {
        if ($apply) {
            $key = AppConstants::SETTING_PEPPOL_DOCUMENT_CURRENCY;
            $record = $this->settings->withKey($key) ?? new Setting();
            $record->setSettingKey($key);
            $record->setSettingValue('GBP');
            $this->settings->save($record);
            // The repository keeps its values for the request: refresh.
            $this->settings->setSetting($key, 'GBP');
        }
        return 'set the Peppol document currency to GBP';
    }

    /**
     * One empty field of a client's existing Peppol record; the others keep
     * what they hold.
     */
    private function clientPeppolField(
        PeppolReadinessItem $item,
        bool $apply,
    ): ?string {
        $property = $item->fragment ?? '';
        $peppol = $this->clientPeppols->repoClientPeppolLoadedquery(
            (int) ($item->routeParams['client_id'] ?? 0),
        );
        if ($peppol === null || !PeppolDemoData::canFill($peppol, $property)) {
            return null;
        }
        if ($apply) {
            PeppolDemoData::fill($peppol, $property);
            // A blank scheme beside the new identifier is filled too.
            $scheme = PeppolDemoData::schemeOf($property);
            if ($scheme !== null
                && trim(PeppolDemoData::current($peppol, $scheme)) === ''
            ) {
                PeppolDemoData::fill($peppol, $scheme);
            }
            $this->clientPeppols->save($peppol);
        }
        return 'give the client\'s Peppol record a virtual ' . $property;
    }
    private function postalAddress(Inv $inv, bool $apply): string
    {
        $client = $inv->getClient();
        if ($apply && $client !== null) {
            $address = new PostalAddress(
                client_id: $client->reqId(),
                street_name: 'Virtual Street',
                additional_street_name: '',
                building_number: '1',
                city_name: 'Virtual City',
                postalzone: PeppolDemoData::POSTCODE,
                countrysubentity: 'Virtual County',
                country: 'GB',
            );
            $this->postalAddresses->save($address);
            $client->setPostaladdressId($address->reqId());
            $this->clients->save($client);
        }
        return 'give the client a virtual postal address';
    }

    private function clientPeppol(Inv $inv, bool $apply): string
    {
        $client = $inv->getClient();
        if ($apply && $client !== null) {
            $this->clientPeppols->save(
                PeppolDemoData::clientPeppol($client->reqId()),
            );
        }
        return 'give the client virtual Peppol details';
    }

    private function deliveryLocation(Inv $inv, bool $apply): string
    {
        $id = (int) $inv->getDeliveryLocationId();
        $location = $id > 0
            ? $this->deliveryLocations->repoDeliveryLocationquery($id)
            : null;
        if (!$apply) {
            return $location === null
                ? 'add a virtual delivery location to the invoice'
                : 'give the delivery location a virtual global location number';
        }
        if ($location !== null) {
            // Only what is missing: the other value is kept.
            if ($this->blank($location->getGlobalLocationNumber())) {
                $location->setGlobalLocationNumber(PeppolDemoData::GLN);
            }
            if ($this->blank($location->getElectronicAddressScheme())) {
                $location->setElectronicAddressScheme(
                    PeppolDemoData::SCHEME,
                );
            }
            $this->deliveryLocations->save($location);
            return 'gave the delivery location a virtual global location '
                . 'number';
        }
        $location = new DeliveryLocation();
        $location->setClientId($inv->getClient()?->reqId() ?? 0);
        $location->setName('Virtual Delivery');
        $location->setAddress1('Virtual Street');
        $location->setAddress2('');
        $location->setBuildingNumber('1');
        $location->setCity('Virtual City');
        $location->setState('Virtual County');
        $location->setZip(PeppolDemoData::POSTCODE);
        $location->setCountry('GB');
        $location->setGlobalLocationNumber(PeppolDemoData::GLN);
        $location->setElectronicAddressScheme(PeppolDemoData::SCHEME);
        $this->deliveryLocations->save($location);
        $inv->setDeliveryLocationId($location->reqId());
        $this->invoices->save($inv);
        return 'added a virtual delivery location to the invoice';
    }

    private function invoiceField(
        Inv $inv,
        bool $apply,
        string $what,
        \Closure $set,
    ): string {
        if ($apply) {
            $set();
            $this->invoices->save($inv);
        }
        return 'set a virtual ' . $what . ' on the invoice';
    }

    private function purchaseOrder(
        Inv $inv,
        PeppolReadinessItem $item,
        bool $apply,
    ): string {
        $soId = (int) $inv->getSoId();
        if ($soId <= 0) {
            return $this->invoiceField(
                $inv,
                $apply,
                'purchase order number',
                static fn () => $inv->setClientPoNumber(
                    PeppolDemoData::PO_NUMBER,
                ),
            );
        }
        $order = $this->salesOrders->repoSalesOrderUnLoadedquery($soId);
        if ($apply && $order !== null) {
            $order->setClientPoNumber(PeppolDemoData::PO_NUMBER);
            $this->salesOrders->save($order);
        }
        return 'set a virtual purchase order number on the sales order';
    }

    private function unit(PeppolReadinessItem $item, bool $apply): ?string
    {
        $product = $this->products->repoProductquery(
            (int) ($item->routeParams['id'] ?? 0),
        );
        $unit = $this->unitPeppols->repoUnitPeppolByCodeQuery(
            PeppolDemoData::UNIT_CODE,
        );
        if ($product === null || $unit === null) {
            return null;
        }
        if ($apply) {
            $product->setUnitPeppolId($unit->reqId());
            $this->products->save($product);
        }
        return 'give product ' . $product->reqId() . ' the Peppol unit '
            . PeppolDemoData::UNIT_CODE;
    }

    private function classification(
        PeppolReadinessItem $item,
        bool $apply,
    ): ?string {
        $product = $this->products->repoProductquery(
            (int) ($item->routeParams['id'] ?? 0),
        );
        if ($product === null) {
            return null;
        }
        if ($apply) {
            // Only the part that is missing: never overwrite the other.
            if ($this->blank($product->getProductIccListid())) {
                $product->setProductIccListid(PeppolDemoData::ICC_LIST);
            }
            if ($this->blank($product->getProductIccId())) {
                $product->setProductIccId(PeppolDemoData::ICC_ID);
            }
            $this->products->save($product);
        }
        return 'give product ' . $product->reqId()
            . ' a virtual item classification';
    }

    private function taxRate(PeppolReadinessItem $item, bool $apply): ?string
    {
        $rate = $this->taxRates->repoTaxRatequery(
            (int) ($item->routeParams['tax_rate_id'] ?? 0),
        );
        if ($rate === null) {
            return null;
        }
        $percent = $rate->getTaxRatePercent() ?? 0.0;
        $code = $percent > 0.0 ? 'S' : 'Z';
        if ($apply) {
            $rate->setTaxRatePercent($percent);
            $rate->setPeppolTaxRateCode($code);
            $this->taxRates->save($rate);
        }
        return 'give tax rate ' . $rate->reqId() . ' the Peppol code '
            . $code . ' (' . $percent . '%)';
    }

    private function orderItem(PeppolReadinessItem $item, bool $apply): ?string
    {
        $orderItem = $this->salesOrderItems->repoSalesOrderItemquery(
            (int) ($item->routeParams['id'] ?? 0),
        );
        if ($orderItem === null) {
            return null;
        }
        if ($apply) {
            // Only what is missing: never overwrite the other number.
            if ($this->blank($orderItem->getPeppolPoItemid())) {
                $orderItem->setPeppolPoItemid('ITEM-' . $orderItem->reqId());
            }
            if ($this->blank($orderItem->getPeppolPoLineid())) {
                $orderItem->setPeppolPoLineid((string) $orderItem->reqId());
            }
            $this->salesOrderItems->save($orderItem);
        }
        return 'give sales order item ' . $orderItem->reqId()
            . ' virtual purchase order item and line numbers';
    }

    private function blank(?string $value): bool
    {
        return $value === null || $value === '';
    }
}
