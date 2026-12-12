<?php

declare(strict_types=1);

namespace App\Invoice\Setting\Trait;

use App\Invoice\Helpers\CountryHelper;
use App\Invoice\Helpers\CurrencyHelper;
use App\Invoice\Helpers\Peppol\PeppolArrays;
use App\Invoice\Helpers\StoreCove\StoreCoveArrays;
use App\Invoice\Setting\LocalePolicy;
use App\Invoice\Setting\SettingTabIndexDeps;
use App\Invoice\System\PhpVersionCheckService;

/**
 * The second half of the settings tabs' rendered partials, taken out of SettingController::tabIndex() so that method
 * stays within SonarQube's php:S138 length limit (150 lines). The first half (front page to online payment) stays in
 * tabIndex().
 */
trait SettingTabPartialsTrait
{
    private const string GATEWAY_CURRENCY_CODES = 'gateway_currency_codes';
    private const string PAYMENT_METHODS = 'payment_methods';

    /**
     * @return array<string, string> tab key => its rendered partial, for mpdf to backup
     */
    private function laterTabPartials(
        string $p,
        SettingTabIndexDeps $deps,
        PhpVersionCheckService $phpVersionCheckService,
        LocalePolicy $localePolicy,
        CountryHelper $countries,
        PeppolArrays $peppol_arrays,
    ): array {
        return [
            'mpdf' => $this->webViewRenderer->renderPartialAsString($p . 'mpdf'),
            'mtd' => $this->webViewRenderer->renderPartialAsString($p . 'making_tax_digital'),
            'projects_tasks' => $this->webViewRenderer->renderPartialAsString($p . 'projects_tasks'),
            'vat_registered' => $this->webViewRenderer->renderPartialAsString($p . 'vat_registered'),
            'peppol_electronic_invoicing' => $this->webViewRenderer->renderPartialAsString($p . 'peppol', [
                'config_tax_currency' => $this->sR->getConfigPeppol()['TaxCurrencyCode'] ?: $this->sR->getConfigCompanyDetails()['tax_currency'],
                self::GATEWAY_CURRENCY_CODES => CurrencyHelper::all(),
                // if delivery/invoice periods are used, a tax point date cannot be determined
                // because goods have not been delivered ie. no date supplied, and no invoice has been issued ie. no date issued/created after the goods have been delivered
                // A stand-in-code or description code 'stands in' or substitutes for how the tax point will be determined/calculated
                // If a stand-in-code exists, it is because a tax point cannot be determined
                // Therefore they are mutually exclusive.
                // They cannot both exist at the same time.
                'stand_in_codes' => $peppol_arrays->getUncl2005subset(),
            ]),
            'peppol_access_point' => $this->webViewRenderer->renderPartialAsString($p . 'peppol_access_point', [
                'countries' => $countries->getCountryList((string) $this->session->get('_language')),
                'sender_identifier_array' => StoreCoveArrays::storeCoveSenderIdentifierArray(),
            ]),
            'invoiceplane' => $this->webViewRenderer->renderPartialAsString($p . 'invoiceplane', [
                'actionTestConnectionName' => 'import/testconnection',
                'actionTestConnectionArguments' => ['_language' => 'en'],
                'actionImportName' => 'import/invoiceplane',
                'actionImportArguments' => ['_language' => 'en'],
            ]),
            'qrcode' => $this->webViewRenderer->renderPartialAsString($p . 'qr_code', [
            ]),
            'telegram' => $this->webViewRenderer->renderPartialAsString($p . 'telegram', [
                self::PAYMENT_METHODS => $deps->pm->findAllPreloaded(),
            ]),
            'whatsapp' => $this->webViewRenderer->renderPartialAsString($p . 'whatsapp'),
            'location' => $this->webViewRenderer->renderPartialAsString($p . 'location'),
            'homecare' => $this->webViewRenderer->renderPartialAsString($p . 'homecare', [
                'hidden_inv_columns' => array_filter(
                    explode(',', $this->sR->getSetting('homecare_hidden_inv_columns'))
                ),
                'hidden_inv_guest_columns' => array_filter(
                    explode(',', $this->sR->getSetting('homecare_hidden_inv_guest_columns'))
                ),
                'category_secondaries' => $deps->csR->optionsDataCategorySecondaries(),
                'workers' => $this->optionsDataWorkers($deps->wR),
            ]),
            // two-factor-authentication
            'tfa' => $this->webViewRenderer->renderPartialAsString($p . 'two_factor_authentication'),
            'turnstile' => $this->webViewRenderer->renderPartialAsString($p . 'turnstile'),
            'security' => $this->webViewRenderer->renderPartialAsString($p . 'security', [
                'locale_keys' => $localePolicy->supported(),
                'enabled_locales' => $localePolicy->enabled(),
            ]),
            'system_updates' => $this->webViewRenderer->renderPartialAsString($p . 'system_updates', [
                'phpVersionCheckResult' => $phpVersionCheckService->getCached(),
            ]),
            'backup' => $this->webViewRenderer->renderPartialAsString($p . 'backup'),
            'bootstrap5' => $this->bootstrap5Partial(),
        ];
    }
}
