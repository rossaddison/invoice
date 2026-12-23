<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

use App\Infrastructure\Persistence\DeliveryLocation\DeliveryLocation;
use App\Infrastructure\Persistence\Family\Family;
use App\Infrastructure\Persistence\PostalAddress\PostalAddress;
use App\Infrastructure\Persistence\Product\Product;
use App\Infrastructure\Persistence\TaxRate\TaxRate;
use App\Infrastructure\Persistence\Unit\Unit;
use App\Infrastructure\Persistence\UnitPeppol\UnitPeppol;
use App\Invoice\ClientPeppol\ClientPeppolRepository;
use App\Invoice\Contract\ContractRepository;
use App\Invoice\Delivery\DeliveryRepository;
use App\Invoice\DeliveryLocation\DeliveryLocationRepository;
use App\Invoice\DeliveryParty\DeliveryPartyRepository;
use App\Invoice\Group\GroupRepository;
use App\Invoice\Helpers\Peppol\PeppolHelper;
use App\Invoice\Helpers\Peppol\PeppolHelperChargeDeps;
use App\Invoice\Helpers\Peppol\PeppolHelperInvDeps;
use App\Invoice\Helpers\Peppol\PeppolHelperNetDeps;
use App\Invoice\Helpers\Peppol\PeppolValidator;
use App\Invoice\Inv\InvRepository;
use App\Invoice\InvAllowanceCharge\InvAllowanceChargeRepository;
use App\Invoice\InvAmount\InvAmountRepository;
use App\Invoice\InvItem\InvItemRepository;
use App\Invoice\InvItemAllowanceCharge\InvItemAllowanceChargeRepository;
use App\Invoice\InvItemAmount\InvItemAmountRepository;
use App\Invoice\PostalAddress\PostalAddressRepository;
use App\Invoice\SalesOrder\SalesOrderRepository;
use App\Invoice\SalesOrderItem\SalesOrderItemRepository;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\TaxRate\TaxRateRepository;
use App\Invoice\UnitPeppol\UnitPeppolRepository;
use App\Invoice\Upload\UploadRepository;
use Yiisoft\Translator\TranslatorInterface;

/**
 * Builds the Peppol UBL 2.4 document of an invoice or credit note a chain
 * run made, with the real PeppolHelper, and runs the real PeppolValidator
 * (the EN16931 and Peppol Schematron rules, offline) over it.
 *
 * A chain run has no postal address, delivery location, product with a
 * Peppol unit, purchase order references or supplier details: prepare()
 * adds them, all virtual, as the app asks for them before it will send an
 * invoice.
 */
final class ChainPeppol
{
    /** One preparation per run is enough. */
    private static ?ChainRun $prepared = null;

    /**
     * Gives everything a run has made what the Peppol document needs.
     */
    public static function prepare(ChainRun $run): void
    {
        $w = $run->world();
        $w->useSetting('peppol_document_currency', 'GBP');
        $w->useSetting('currency_code_from', 'GBP');
        $w->useSetting('currency_code_to', 'GBP');
        $address = new PostalAddress(
            client_id: $run->clientId(),
            street_name: 'Virtual Street',
            additional_street_name: '',
            building_number: '1',
            city_name: 'Virtual City',
            postalzone: 'ZZ1 1ZZ',
            countrysubentity: 'Virtual County',
            country: 'GB',
        );
        $location = new DeliveryLocation();
        $location->setClientId($run->clientId());
        $location->setName('Virtual Delivery');
        $location->setAddress1('Virtual Street');
        $location->setAddress2('');
        $location->setBuildingNumber('1');
        $location->setCity('Virtual City');
        $location->setState('Virtual County');
        $location->setZip('ZZ1 1ZZ');
        $location->setCountry('GB');
        $location->setGlobalLocationNumber('0000000000000');
        $location->setElectronicAddressScheme('0088');
        $family = new Family(family_name: 'Virtual Family');
        $unit = new Unit('one', 'ones');
        $w->save($address, $location, $family, $unit);
        $peppolUnit = new UnitPeppol(
            unit_id: $unit->reqId(),
            code: 'C62',
            name: 'one',
            description: 'one',
        );
        $w->save($peppolUnit);
        $product = new Product(
            product_name: 'Virtual Product',
            product_description: 'Virtual Product',
        );
        $product->setUnitPeppolId($peppolUnit->reqId());
        $product->setProductIccListid('SRV');
        $product->setProductIccId('9999999');
        $product->setFamily($family);
        $product->setUnit($unit);
        $product->setTaxRate($w->load(TaxRate::class, 1));
        $w->save($product);
        $w->execute(
            'UPDATE client SET postaladdress_id = ' . $address->reqId()
            . ' WHERE id = ' . $run->clientId(),
        );
        $w->execute(
            'UPDATE inv SET postal_address_id = ' . $address->reqId()
            . ', delivery_location_id = ' . $location->reqId()
            . ", note = 'Virtual note', client_po_number = 'VIRTUAL-PO-1'"
            . ", client_po_person = 'Virtual Person'",
        );
        $w->execute(
            "UPDATE sales_order SET client_po_number = 'VIRTUAL-PO-1', "
            . "client_po_person = 'Virtual Person'",
        );
        $w->execute(
            "UPDATE sales_order_item SET peppol_po_itemid = 'ITEM-' || id, "
            . "peppol_po_lineid = '' || id",
        );
        $w->execute(
            'UPDATE inv_item SET product_id = ' . $product->reqId()
            . ", name = 'Virtual item ' || id"
            . ", peppol_po_itemid = 'ITEM-' || id, peppol_po_lineid = '' || id",
        );
        $w->reset();
        self::$prepared = $run;
    }

    /**
     * The UBL XML of one document of the run, and the validator's findings.
     *
     * @return array{xml: string, errors: list<string>, warnings: list<string>}
     */
    public static function document(ChainRun $run, int $invId): array
    {
        $w = $run->world();
        if (self::$prepared !== $run) {
            self::prepare($run);
        }
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(
            static fn (string $id): string => $id,
        );
        $inv = $w->get(InvRepository::class)
            ->repoInvLoadInvAmountquery($invId);
        if ($inv === null) {
            throw new \LogicException('No invoice ' . $invId);
        }
        $location = $w->get(DeliveryLocationRepository::class)
            ->repoDeliveryLocationquery((int) $inv->getDeliveryLocationId());
        if ($location === null) {
            throw new \LogicException('No delivery location');
        }
        // The app's configuration reads this when it is built.
        $cookie = $_ENV['SESSION_COOKIE_SECURE'] ?? null;
        $_ENV['SESSION_COOKIE_SECURE'] = 'false';
        try {
            $helper = new PeppolHelper(
                $w->get(SettingRepository::class),
                $w->get(DeliveryRepository::class),
                $inv->getInvAmount(),
                $location,
                $translator,
                $w->get(GroupRepository::class),
            );
            $path = $helper->generateInvoicePeppolUblXmlTempFile(
                $inv,
                new PeppolHelperInvDeps(
                    $w->get(SalesOrderRepository::class),
                    $w->get(InvAmountRepository::class),
                    $w->get(InvItemAmountRepository::class),
                    $w->get(InvItemRepository::class),
                    $w->get(PostalAddressRepository::class),
                    $w->get(ClientPeppolRepository::class),
                ),
                new PeppolHelperNetDeps(
                    $w->get(ContractRepository::class),
                    $w->get(DeliveryRepository::class),
                    $w->get(DeliveryPartyRepository::class),
                    $w->get(UnitPeppolRepository::class),
                    $w->get(UploadRepository::class),
                ),
                new PeppolHelperChargeDeps(
                    $w->get(InvAllowanceChargeRepository::class),
                    $w->get(InvItemAllowanceChargeRepository::class),
                    $w->get(SalesOrderItemRepository::class),
                    $w->get(TaxRateRepository::class),
                ),
            );
        } finally {
            if ($cookie === null) {
                unset($_ENV['SESSION_COOKIE_SECURE']);
            } else {
                $_ENV['SESSION_COOKIE_SECURE'] = $cookie;
            }
        }
        $xml = (string) file_get_contents($path);
        unlink($path);
        $validator = new PeppolValidator($translator);
        $validator->loadXML($xml);
        $validator->validate();
        $errors = [];
        foreach ($validator->getErrors() as $error) {
            $errors[] = trim($error['rule']) . ' ' . $error['text'];
        }
        $warnings = [];
        foreach ($validator->getWarnings() as $warning) {
            $warnings[] = $warning['message'];
        }
        return ['xml' => $xml, 'errors' => $errors, 'warnings' => $warnings];
    }
}
