<?php

declare(strict_types=1);

namespace App\Invoice\Import;

use App\Infrastructure\Persistence\Client\Client;
use App\Invoice\BaseController;
use App\Service\WebControllerService;
use App\User\UserService;
// Exceptions
use App\Invoice\Helpers\InvoicePlane\Exception\NoConnectionException;
//Entities
use App\Infrastructure\Persistence\TaxRate\TaxRate;
// Repositories
use App\Invoice\Client\ClientRepository;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\Product\ProductRepository;
use App\Invoice\Setting\SettingRepository as sR;
use App\Invoice\TaxRate\TaxRateRepository;
use App\Invoice\Unit\UnitRepository;
// Psr
use Psr\Http\Message\ResponseInterface as Response;
/**
 * @link https://github.com/yiisoft/db-mysql
 */
use Yiisoft\Cache\ArrayCache;
use Yiisoft\Db\Cache\SchemaCache;
use Yiisoft\Db\Mysql\Connection;
use Yiisoft\Db\Mysql\Driver;
use Yiisoft\Db\Mysql\Dsn;
use Yiisoft\Db\Query\Query;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final class ImportController extends BaseController
{
    protected string $controllerName = 'invoice/import';

    public function __construct(
        private ClientRepository $cR,
        private UnitRepository $uR,
        private FamilyRepository $fR,
        private ProductRepository $pR,
        private TaxRateRepository $trR,
        SessionInterface $session,
        sR $sR,
        TranslatorInterface $translator,
        UserService $userService,
        WebViewRenderer $webViewRenderer,
        WebControllerService $webService,
        Flash $flash,
    ) {
        parent::__construct($webService, $userService, $translator, $webViewRenderer, $session, $sR, $flash);
        $this->cR = $cR;
        $this->uR = $uR;
        $this->fR = $fR;
        $this->pR = $pR;
        $this->trR = $trR;
    }

    private function invoiceplaneConnected(): ?Connection
    {
        $settingInvoiceplaneName = $this->sR->getSetting('invoiceplane_database_name');
        $settingInvoiceplaneUsername = $this->sR->getSetting('invoiceplane_database_username');
        $settingInvoiceplanePassword = $this->sR->getSetting('invoiceplane_database_password') ?: '';
        if (strlen($settingInvoiceplaneName) > 0 && strlen($settingInvoiceplaneUsername) > 0) {
            $dsn = (string) (new Dsn(
                'mysql',
                '127.0.0.1',
                $settingInvoiceplaneName,
                '3306',
                [
                    'charset' => 'utf8mb4',
                ],
            ));
            $arrayCache = new ArrayCache();
            $schemaCache = new SchemaCache($arrayCache);
            $pdoDriver = new Driver($dsn, $settingInvoiceplaneUsername, $settingInvoiceplanePassword);
            return new Connection($pdoDriver, $schemaCache);
        }
        $this->flashMessage('warning', $this->translator->translate('invoiceplane.no.username.or.password'));

        return null;
    }

    public function index(): Response
    {
        $parameters = [
            'action' => ['import/index'],
            'alert' => $this->alert(),
        ];
        return $this->webViewRenderer->render('index', $parameters);
    }

    public function invoiceplane(): Response
    {
        if (strlen($this->sR->getSetting('invoiceplane_database_name')) > 0
            && strlen($this->sR->getSetting('invoiceplane_database_username')) > 0) {
            $db = $this->invoiceplaneConnected();
            if (count($this->uR->findAllPreloaded()) === 0 // LooseEqualityComparison
             && count($this->fR->findAllPreloaded()) === 0 // LooseEqualityComparison
             && count($this->pR->findAllPreloaded()) === 0 // LooseEqualityComparison
             && count($this->cR->findAllPreloaded()) === 0 // LooseEqualityComparison
             // LooseEqualityComparison
             && count($this->trR->findAllPreloaded()) === 0) {
                if (null !== $db) {
                    $units = $this->inputUnit($db);
                    $this->InsertUnits($units);
                    $families = $this->inputFamily($db);
                    $this->InsertFamilies($families);
                    $taxRates = $this->inputTaxRate($db);
                    $this->InsertTaxRates($taxRates);
                    $products = $this->inputProduct($db);
                    $this->InsertProducts($products);
                    $clients = $this->inputClient($db);
                    $this->InsertClients($clients);
                    $db->close();
                    $this->flashMessage(
                        'success',
                        $this->translator->translate('invoiceplane.import.complete.connection.closed'),
                    );
                } else {
                    $this->flashMessage('info', $this->translator->translate('invoiceplane.no.connection'));
                }
            } else {
                $this->flashMessage('warning', $this->translator->translate('invoiceplane.tables.not.empty'));
            }
        } else {
            $this->flashMessage('warning', $this->translator->translate('invoiceplane.no.username.or.password'));
        }
        return $this->webService->getRedirectResponse('import/index');
    }

    public function testConnection(): Response
    {
        $db = $this->invoiceplaneConnected();
        if (null !== $db) {
            // Test to the Query Level on any Table to ensure a username and password validated connection
            $this->inputProduct($db);
            $this->flashMessage('info', $this->translator->translate('invoiceplane.yes.connection'));
        } else {
            $this->flashMessage('info', $this->translator->translate('invoiceplane.no.connection'));
        }
        return $this->webService->getRedirectResponse('setting/tabIndex');
    }

    private function inputUnit(Connection $db): array
    {
        try {
            return (new Query($db))
            ->select(['unit_name', 'unit_name_plrl'])
            ->from('{{%ip_units}}')
            ->all();
        } catch (\Yiisoft\Db\Exception\Exception $e) {
            throw new NoConnectionException($this->translator, $e);
        }
    }

    private function inputFamily(Connection $db): array
    {
        try {
            return (new Query($db))
            ->select(['family_name'])
            ->from('{{%ip_families}}')
            ->all();
        } catch (\Yiisoft\Db\Exception\Exception $e) {
            throw new NoConnectionException($this->translator, $e);
        }
    }

    private function ensureMandatoryTaxRatesInstalled(): void
    {
        $taxRateService = new TaxRate();
        $taxRateService->setTaxRateName('Zero');
        $taxRateService->setTaxRatePercent(0);
        $taxRateService->setTaxRateDefault(false);
        $this->trR->save($taxRateService);
        $taxRateStandard = new TaxRate();
        $taxRateStandard->setTaxRateName('Standard');
        $taxRateStandard->setTaxRatePercent(20);
        $taxRateStandard->setTaxRateDefault(true);
        $this->trR->save($taxRateStandard);
    }

    private function inputTaxRate(Connection $db): array
    {
        $this->ensureMandatoryTaxRatesInstalled();
        try {
            return (new Query($db))
            ->select(['tax_rate_name', 'tax_rate_percent'])
            ->from('{{%ip_tax_rates}}')
            ->all();
        } catch (\Yiisoft\Db\Exception\Exception $e) {
            throw new NoConnectionException($this->translator, $e);
        }
    }

    private function inputClient(Connection $db): array
    {
        try {
            return (new Query($db))
            ->select([
                'client_date_created',
                'client_date_modified',
                'client_name',
                'client_surname',
                'client_address_1',
                'client_address_2',
                'client_city',
                'client_state',
                'client_zip',
                'client_country',
                'client_phone',
                'client_fax',
                'client_mobile',
                'client_email',
                'client_web',
                'client_vat_id',
                'client_tax_code',
                'client_language',
                'client_active',
                'client_birthdate',
                'client_gender',
            ])
            ->from('{{%ip_clients}}')
            ->all();
        } catch (\Yiisoft\Db\Exception\Exception $e) {
            throw new NoConnectionException($this->translator, $e);
        }
    }

    private function inputProduct(Connection $db): array
    {
        try {
            return (new Query($db))
            ->select([
                'family_id',
                'product_sku',
                'product_name',
                'product_description',
                'product_price',
                'purchase_price',
                'provider_name',
                'tax_rate_id',
                'unit_id',
                'product_tariff'])
            ->from('{{%ip_products}}')
            ->all();
        } catch (\Yiisoft\Db\Exception\Exception $e) {
            throw new NoConnectionException($this->translator, $e);
        }
    }

    private function insertUnits(array $units): void
    {
        /**
         * @var array $unit
         */
        foreach ($units as $unit) {
            $newUnit = new \App\Infrastructure\Persistence\Unit\Unit();
            $newUnit->setUnitName((string) $unit['unit_name']);
            $newUnit->setUnitNamePlrl((string) $unit['unit_name_plrl']);
            $this->uR->save($newUnit);
        }
        $this->flashMessage('info', $this->translator->translate('invoiceplane.units'));
    }

    private function insertFamilies(array $families): void
    {
        /**
         * @var array $family
         */
        foreach ($families as $family) {
            $newFamily = new \App\Infrastructure\Persistence\Family\Family();
            $newFamily->setFamilyName((string) $family['family_name']);
            $this->fR->save($newFamily);
        }
        $this->flashMessage('info', $this->translator->translate('invoiceplane.families'));
    }

    private function insertTaxRates(array $taxRates): void
    {
        /**
         * @var array $taxRate
         */
        foreach ($taxRates as $taxRate) {
            $newTaxRate = new TaxRate();
            $newTaxRate->setTaxRateName((string) $taxRate['tax_rate_name']);
            $newTaxRate->setTaxRateDefault(false);
            $this->trR->save($newTaxRate);
        }
        $this->flashMessage('info', $this->translator->translate('invoiceplane.taxrates'));
    }

    private function insertClients(array $clients): void
    {
        /**
         * @var array $client
         */
        foreach ($clients as $client) {
            $newClient = new Client();
            $newClient->setClientDateCreated((string) $client['client_date_created']);
            $newClient->setClientDateModified((string) $client['client_date_modified']);
            $newClient->setClientName((string) $client['client_name']);
            $newClient->setClientSurname((string) $client['client_surname']);
            $newClient->setClientAddress1((string) $client['client_address_1']);
            $newClient->setClientAddress2((string) $client['client_address_2']);
            $newClient->setClientCity((string) $client['client_city']);
            $newClient->setClientState((string) $client['client_state']);
            $newClient->setClientZip((string) $client['client_zip']);
            $newClient->setClientCountry((string) $client['client_country']);
            $newClient->setClientPhone((string) $client['client_phone']);
            $newClient->setClientFax((string) $client['client_fax']);
            $newClient->setClientMobile((string) $client['client_mobile']);
            $newClient->setClientEmail((string) $client['client_email']);
            $newClient->setClientWeb((string) $client['client_web']);
            $newClient->setClientVatId((string) $client['client_vat_id']);
            $newClient->setClientTaxCode((string) $client['client_tax_code']);
            $newClient->setClientLanguage((string) $client['client_language']);
            $newClient->setClientActive($client['client_active'] === '1' ? true : false);
            $newClient->setClientBirthdate(new \DateTimeImmutable((string) $client['client_birthdate']));
            $newClient->setClientGender((int) $client['client_gender']);
            $this->cR->save($newClient);
        }
        $this->flashMessage('info', $this->translator->translate('invoiceplane.clients'));
    }

    private function insertProducts(array $products): void
    {
        /**
         * @var array $product
         */
        foreach ($products as $product) {
            $newProduct = new \App\Infrastructure\Persistence\Product\Product();
            $newProduct->setFamilyId((int) $product['family_id']);
            $newProduct->setProductSku((string) $product['product_sku']);
            $newProduct->setProductName((string) $product['product_name']);
            $newProduct->setProductDescription((string) $product['product_description']);
            $newProduct->setProductPrice((float) $product['product_price']);
            $newProduct->setPurchasePrice((float) $product['purchase_price']);
            $newProduct->setProviderName((string) $product['provider_name']);
            $newProduct->setTaxRateId((int) $product['tax_rate_id']);
            $newProduct->setUnitId((int) $product['unit_id']);
            $this->pR->save($newProduct);
        }
        $this->flashMessage('info', $this->translator->translate('invoiceplane.products'));
    }
}
