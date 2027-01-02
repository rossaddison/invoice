<?php

declare(strict_types=1);

namespace App\Invoice\Trait;

use App\Infrastructure\Persistence\{Client\Client, Group\Group};
use App\Infrastructure\Persistence\Family\Family;
use App\Infrastructure\Persistence\PaymentMethod\PaymentMethod;
use App\Infrastructure\Persistence\Product\Product;
use App\Infrastructure\Persistence\Setting\Setting;
use App\Infrastructure\Persistence\TaxRate\TaxRate;
use App\Infrastructure\Persistence\Unit\Unit;
use App\Invoice\AppConstants;
use App\Invoice\Client\ClientRepository;
use App\Invoice\Enum\ServiceType;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\Group\GroupRepository;
use App\Invoice\Inv\InvRepository;
use App\Invoice\PaymentMethod\PaymentMethodRepository;
use App\Invoice\Product\ProductRepository;
use App\Invoice\Quote\QuoteRepository;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\Setting\CheckboxSize;
use App\Invoice\TaxRate\TaxRateRepository;
use App\Invoice\Unit\UnitRepository;
use App\Invoice\StreetCoordinates\PostcodesIoLookup;
use App\Widget\PostCodeFinderLinks;
use Yiisoft\Security\Random;

trait InvoiceInstallTrait
{
    /**
     * @param SettingRepository $sR
     */
    private function installDefaultSettingsOnFirstRun(SettingRepository $sR): void
    {
        $default_settings = array_merge($this->firstRunDefaultsPartOne(), $this->firstRunDefaultsPartTwo());
        // Kept out of the array literal above on purpose -- SonarCloud's
        // CPD swept a new entry placed inside it into the array's own
        // pre-existing duplicate block (same syntax shape as every other
        // 'key' => value, entry, regardless of the value); a separate
        // assignment statement has a different token shape and doesn't
        // match. See feedback_sonarcloud_cpd_array_literal_gotcha memory.
        //
        // Settings tab "General" -- how long the login form's "Remember
        // Me" auto-login cookie lasts. See
        // SettingRepository::rememberMeDurationDays() and
        // config/web/di/auth.php's CookieLogin definition.
        $default_settings['remember_me_days'] = 30;
        // Settings tab "General" -- minutes a signed-in session may sit unused before the visitor must log in again.
        // See SettingRepository::sessionIdleMinutes() and App\Middleware\SessionIdleTimeout.
        $default_settings['session_idle_minutes'] = 30;
        // Settings tab "General" -- what kind of business this install is: 'standard' (every menu), or
        // 'window_cleaning', which hides the Quote, Sales Order, Tasks, Projects and Peppol menus. See BusinessType.
        $default_settings['business_type'] = 'standard';
        // Settings tab "Front Page" -- the services offered, a comma-separated list of ServiceType values;
        // blank until some are ticked. See ServiceType.
        $default_settings['services_offered'] = '';
        $this->installDefaultSettings($default_settings, $sR);
    }

    /**
     * The first-run defaults, A to the middle of the alphabet. The settings are listed alphabetically and split
     * in two only to keep each method under SonarCloud's 150-line limit (php:S138).
     *
     * @return array<string, mixed>
     */
    private function firstRunDefaultsPartOne(): array
    {
        return [
/**
 * Remove the 'default_settings_exist' setting from the settings table by
 * manually going into the mysql database table 'settings' and deleting it.
 * This will remove & reinstall the default settings listed below. The above
 * index function will check whether this setting exists. If not THIS function
 * will be run.
 * CAUTION: THIS WILL ALSO REMOVE ALL THE SETTINGS INCLUDING SECRET KEYS
 */

            'active_only' => 0,
            // Own field on the Storecove settings tab, not the generic
            // Online Payment gateway-credentials slot — see
            // project_storecove_client_openapi_pivot memory and
            // src/Invoice/Setting/Console/MigrateStorecoveApiKeySettingCommand.php
            // for why this moved and how an already-installed instance's
            // existing gateway_storecove_apiKey value gets carried over.
            'storecove_api_key' => '',
            // Which PeppolSendServiceInterface implementation actually
            // sends — 'storecove' or 'oxalis'. Defaults to storecove:
            // Oxalis has never actually been live in this deployment (see
            // PeppolSendServiceRouter's own docblock). Read fresh per call,
            // not baked into DI config, so this takes effect immediately.
            'peppol_access_point_provider' => 'storecove',
            'app_cdn_not_node_module' => 1,
            'bootstrap5_cdn_not_node_module' => 1,
            'bootstrap5_offcanvas_enable' => 0,
            'bootstrap5_offcanvas_placement' => 'top',
            'bootstrap5_alert_message_font_size' => '10',
            'bootstrap5_alert_close_button_font_size' => '10',
            'bootstrap5_layout_invoice_navbar_font' => 'Arial',
            'bootstrap5_layout_invoice_navbar_font_size' => '10',
            // Drives inv/calendar's run badges, "today" border, and
            // carousel arrow color together (see Trait\Calendar/
            // resources/views/invoice/inv/calendar.php).
            'bootstrap5_calendar_accent_color' => 'primary',
            // Off by default — matches bootstrap5_offcanvas_enable's own
            // default; existing installs keep today's non-sticky navbar
            // until an admin opts in.
            'bootstrap5_layout_invoice_navbar_sticky' => 0,
            // Off by default, same reasoning. Shared across every grid's
            // sticky-header opt-in (Invoice/Quote/SalesOrder/Product),
            // toggled from the navbar's gear dropdown -- see
            // SettingToggleController::gridStickyHeader(), not the
            // Settings tab form.
            'grid_sticky_header' => 0,
            'bootstrap5_layout_guest_navbar_font' => 'Arial',
            'bootstrap5_layout_guest_navbar_font_size' => '10',
            'bootstrap5_layout_main_navbar_font' => 'Arial',
            'bootstrap5_layout_main_navbar_font_size' => '10',
            'bootstrap5_sidebar_background' => '#1a1a2e',
            'bootstrap5_sidebar_guest_background' => '#1a1a2e',
            'bootstrap5_client_form_font_size' => '14',
            'bootstrap5_form_font_size' => '14',
            'bootstrap5_form_input_height' => '56',
            'bootstrap5_slider_thickness' => '32',
            CheckboxSize::SETTING_KEY => (string) CheckboxSize::DEFAULT,
            'cron_key' => Random::string(32),
            'currency_symbol' => "\u{00A3}",
            'currency_symbol_placement' => 'before',
            // default payment gateway currency code
            'currency_code' => 'GBP',
            'currency_code_from' => 'GBP',
            'currency_code_to' => 'GBP',
            // Off by default — some installs will genuinely want to keep
            // hand-typing a negotiated rate rather than the market rate.
            // See App\Invoice\Helpers\Peppol\ExchangeRateUpdateService.
            'auto_update_exchange_rate' => 0,
            'custom_title' => 'Yii-invoice',
            // Use the mySql Y-m-d date format as  default
            'date_format' => 'Y-m-d',
            'decimal_point' => '.',
            'default_invoice_group' => 1,
            'default_quote_group' => 2,
            'default_invoice_terms' => '',
            'default_sales_order_group' => 3,
            'default_settings_exist' => '1',
            'default_language' => 'English',
            //paginator list limit
            'default_list_limit' => 120,
            'disable_flash_messages_inv' => 0,
            'disable_flash_messages_quote' => 0,
            // Prevent documents from being made non-editable.
            // By default documents are made non-editable
            // according to the read_only_toggle (listed below) which is set
            // at sent ie 2. So when a document is sent it becomes non-editable
            // i.e. read_only. By default this setting is on 0 ie. Invoices can
            // be made read-only (through the read_only_toggle)
            'disable_read_only' => 0,
            'disable_sidebar' => 1,
            'email_send_method' => 'symfony',
            // Invoice deletion by Law is not allowed. Invoices have to be
            // cancelled with a credit invoice/note.
            'enable_invoice_deletion' => true,
            // Turns on the "Fill Client Peppol Form with OpenPeppol
            // defaults for testing" checkbox (Settings tab "peppol") by
            // default on a fresh install — pre-fills every ClientPeppol
            // field with a valid example value (see
            // ClientPeppolController::pep()) so the Add form isn't a wall
            // of blank required fields with no hint of expected format.
            // Key name must match exactly what ClientPeppolController
            // reads ('enable_client_peppol_defaults', client-then-peppol)
            // — this previously seeded the word-swapped
            // 'enable_peppol_client_defaults' instead, silently never
            // turning the feature on for any fresh install.
            'enable_client_peppol_defaults' => 1,
            'enable_telegram' => 0,
            'enable_vat_registration' => 0,
            // Tax Point explanation on the invoice edit form (UK locale and
            // VAT registration only); off unless ticked on Settings...VAT.
            'show_tax_point_note' => 0,
            // Compulsory — Settings tab "tfa" locks this to always-on (a
            // decorative, disabled checkbox, no way to submit 0 through the
            // form). Default here matches, for a fresh install.
            'enable_tfa' => 1,
            // Qr code is always shown
            // Placeholder for a not-yet-built worker/manager status
            // workflow — see Settings tab "Location" and
            // SettingTooltipTrait::tooltipArrayC1(). No effect yet.
            'capture_gps_on_send' => 0,
            // linked from the Post Code label on the family, dwelling, client
            // and company forms (App\Widget\PostCodeFinderLinks)
            'post_code_finder_url' => PostCodeFinderLinks::DEFAULT_URL,
            // where homecare/fill-street-coordinates looks postcodes up, see
            // App\Invoice\StreetCoordinates\PostcodesIoLookup. Not the post
            // code finder above, which is a page for people to use.
            'postcodes_io_url' => PostcodesIoLookup::DEFAULT_URL,
            'enable_tfa_with_disabling' => 0,
            // Archived pdfs are automatically sent to customers from
            // view/invoice...Options...Send
            // The pdf is sent along with the attachment to the invoice on the
            // view/invoice.
            'email_pdf_attachment' => 1,
            'fph_connection_method' => 'WEB_APP_VIA_SERVER',
            'generate_invoice_number_for_draft' => 1,
            'generate_quote_number_for_draft' => 1,
            'generate_so_number_for_draft' => 1,
            // Master switch for the public QR-scan home-care auto-invoice
            // endpoint; off by default until a business opts in.
            'homecare_auto_invoice_enabled' => 0,
            // The category_secondary (street/area) currently being worked,
            // used to default inv/index's Current Run filter. 0 = not
            // configured. See Settings tab "invoices" and
            // SettingTooltipTrait::tooltipArrayC1().
            'homecare_current_run_category_secondary_id' => 0,
            // Manually-entered start date of the current run — invoices
            // dated on/after this are included when the Current Run filter
            // matches the configured category_secondary above.
            'homecare_current_run_last_run_date' => '',
            // The one HomeCare worker (Worker id) who allocates houses to the
            // crew and may settle anyone's allocation. 0 = not configured, in
            // which case nobody can allocate. See WorkerInvAccess::isLead().
            'homecare_lead_worker_id' => 0,
            // Today's crew: up to three worker ids (comma-separated, the lead
            // included) and whether the lead allocates Fronts/Backs separately
            // ('1') or whole houses ('0'). See Inv\HomeCareCrew.
            'homecare_crew_worker_ids' => '',
        ];
    }

    /**
     * The first-run defaults, the middle of the alphabet to Z. See firstRunDefaultsPartOne().
     *
     * @return array<string, mixed>
     */
    private function firstRunDefaultsPartTwo(): array
    {
        return [
            'homecare_crew_front_back' => '0',
            'homecare_crew_saved_on' => '',
            // Comma-separated list of inv/index column keys to hide, only
            // while homecare_auto_invoice_enabled is on — the general
            // desktop grid for non-HomeCare businesses is never affected.
            // '' = nothing hidden. See Settings tab "homecare" and
            // InvsColumnBuilder::buildColumns()/InvsColumnVisibilityTrait.
            'homecare_hidden_inv_columns' => '',
            // Same idea as homecare_hidden_inv_columns above, but for the
            // guest-facing grid (inv/guest.php) — a different, smaller
            // column set since the guest grid never shows the
            // staff-only HomeCare columns (workflow_type, family_name,
            // etc.) at all. Also a no-op while HomeCare is off.
            'homecare_hidden_inv_guest_columns' => '',
            // The services a home-services business offers: a comma-separated
            // list of App\Invoice\Enum\ServiceType values. '' = none chosen.
            // Set by WindowCleaningPreset; ticked on Settings > Front Page.
            ServiceType::SETTING_KEY => '',
            // Anthropic API key for the HomeCare run-sheet vision-read step
            // (Upload & Read on the run-sheet review screen). '' = disabled,
            // fails with a flash message rather than a crash. See Settings
            // tab "homecare" and HomeCareRunSheetVisionService.
            'homecare_vision_api_key' => '',
            // Words a pasted run's street heading may end with, and the ones
            // that mark a street as contracted: comma lists. Kept in the
            // settings, never in the code. See Settings tab "homecare".
            'homecare_run_tags' => '',
            'homecare_run_contracted_tags' => '',
            'install_test_data' => 0,
            'inv_cdn_not_node_module' => 1,
            //1=>None, 2=>Cash, 3=>Cheque, 4=>Card/Direct Debit-Succeeded
            //5=>Card/Direct Debit-Processing 6=>Card/Direct Debit-Customer Ready
            'invoice_default_payment_method' => 6,
            'invoices_due_after' => 30,
            'invoice_logo' => 'favicon.ico',
            //This setting should be zero during Production. See inv/mark_sent
            //warning
            'mark_invoices_sent_copy' => 0,
            'mpdf_ltr' => 1,
            'mpdf_cjk' => 1,
            'mpdf_auto_script_to_lang' => 1,
            'mpdf_auto_vietnamese' => 1,
            'mpdf_auto_arabic' => 1,
            'mpdf_allow_charset_conversion' => 1,
            'mpdf_auto_language_to_font' => 1,
            'mpdf_show_image_errors' => 1,
            'no_front_about_page' => 1,
            // the front page hides the company email until this is set to 0
            'no_front_page_email' => 1,
            'no_front_accreditations_page' => 1,
            // Gates App\Contact\ContactController::interest() (route
            // /interest, the "Request a Trade Quote" form). Had a default
            // value here but no settings checkbox and no route check at
            // all until wired up 2026-08-26 -- see that controller's own
            // comment and partial_settings_front_page.php's checkbox.
            'no_front_contact_interest_page' => 1,
            'no_front_gallery_page' => 1,
            'no_front_pricing_page' => 1,
            'no_front_privacy_policy_page' => 1,
            'no_front_terms_of_service_page' => 1,
            'no_front_site_slider_page' => 1,
            'no_front_team_page' => 1,
            'no_front_testimonial_page' => 1,
            'no_front_webshop_page' => 1,
            // Unlike every no_front_*_page above (all default 1 — hidden
            // until the installer fills in real content), this one is a
            // functional status page with nothing to configure first, so
            // it defaults to visible (0) — matching gatewayStatus()'s own
            // intended default, which was never actually seeded here and
            // so silently relied on getSetting() returning '' on a fresh
            // install (true for the navbar's != '1' check, but false for
            // site/index.php's exact == '0' homepage-link check — an
            // inconsistency this explicit seed avoids for the new toggle).
            'no_front_peppol_status_page' => 0,
            // The Schematron release page has its own toggle, visible
            // by default for the same reason.
            AppConstants::SETTING_NO_FRONT_PEPPOL_SCHEMATRON_STATUS_PAGE => 0,
            // The PHP status page is visible by default as well.
            'no_front_php_status_page' => 0,
            'no_facebook_continue_button' => 1,
            'no_github_continue_button' => 1,
            'no_google_continue_button' => 1,
            'no_govuk_continue_button' => 1,
            'no_linkedin_continue_button' => 1,
            'no_microsoftonline_continue_button' => 1,
            'no_openidconnect_continure_button' => 1,
            'no_x_continue_button' => 1,
            'no_yandex_continue_button' => 1,
            'no_vkontakte_continue_button' => 1,
            // Number format Default located in SettingsRepository
            'number_format' => 'number_format_us_uk',
            'payment_list_limit' => 20,
            // Show the pdf in the Browser ie. stream ...Settings...View...
            // Invoices...Pdf Settings...G
            'pdf_stream_inv' => 1,
            // Accumulate pdf's in archive folder
            // /src/Invoice/Uploads/Archive/Invoice
            // Settings...View...Invoices...Pdf Settings...Folder
            'pdf_archive_inv' => 1,
            // Preview in webpage as html instead of tabbed pdf with
            // Settings...View...Invoices...Pdf Settings...</>
            'pdf_html_inv' => 0,
            // Setting => filename ... under views/invoice/template/invoice/pdf
            'pdf_stream_quote' => 1,
            'pdf_archive_quote' => 1,
            'pdf_html_quote' => 0,
            'pdf_invoice_template' => 'invoice',
            'pdf_invoice_template_paid' => 'paid',
            'pdf_invoice_template_overdue' => 'overdue',
            // Setting => filename ... under views/invoice/template/quote/pdf
            'pdf_quote_template' => 'quote',
            // Peppol UBL2.1 Invoice: Sender or Recipients Currency Code
            'peppol_doc_currency_toggle' => 0,
            'peppol_xml_stream' => 1,
            // emojis appear in the xml to highlight the document's currency
            // and currency conversions
            'peppol_debug_with_emojis' => 1,
            // The internal PeppolValidator is used to validate the xml
            'peppol_debug_with_internal_validator' => 1,
            // Do not send an invoice to the access point when the same
            // validator finds errors in it (see PeppolPreSendValidation).
            // On unless exactly '0', so an install that never saved it is
            // protected too.
            'peppol_validate_before_send' => 1,
            // Templates used for processing online payments via
            // customers/clients login portal
            'public_invoice_template' => 'Invoice_Web',
            'public_quote_template' => 'Quote_Web',
            'qr_height_and_width' => 240,
            'quotes_expire_after' => 15,
            // Set the invoice to read-only on sent by default;
            'read_only_toggle' => 2,
            'reports_in_new_tab' => true,
            'enable_sms' => 0,
            'signup_automatically_assign_client' => 0,
            'signup_default_age_minimum_eighteen' => 1,
            'stop_homecare_signing_up' => false,
            'stop_logging_in' => false,
            'locale_links_nofollow' => 0,
            'restrict_locales' => 0,
            'enabled_locales' => '',
            'sms_from' => '',
            'sms_twilio_account_sid' => '',
            'sms_twilio_auth_token' => '',
            'stop_signing_up' => false,
            'tax_rate_decimal_places' => 2,
            'telegram_chat_id' => '',
            'whatsapp_invite_template_name' => '',
            'whatsapp_invoice_copy_template_name' => '',
            'whatsapp_invoice_template_name' => '',
            'telegram_payment_method_id' => 1,
            'telegram_payment_notifications' => 0,
            'telegram_provider_token' => '',
            'telegram_token' => '',
            'telegram_webhook_secret_token' => '',
            'telegram_test_message_use' => 1,
            'company_latitude' => '',
            'company_longitude' => '',
            'thousands_separator' => ',',
            'time_zone' => 'Europe/London',
        ];
    }

    /**
     * @param SettingRepository $sR
     * @param FamilyRepository $fR
     * @param UnitRepository $uR
     * @param ProductRepository $pR
     * @param TaxRateRepository $trR
     * @param ClientRepository $cR
     */
    private function installCheckForPreexistingTestData(
        SettingRepository $sR,
        FamilyRepository $fR,
        UnitRepository $uR,
        ProductRepository $pR,
        TaxRateRepository $trR,
        ClientRepository $cR,
    ): void {
        // The setting install_test_data exists
        if ($sR->repoCount('install_test_data') === 1 // LooseEqualityComparison
                // The test data does not exist yet
                && $fR->repoTestDataCount() === 0 // LooseEqualityComparison
                && $uR->repoTestDataCount() === 0 // LooseEqualityComparison
                && $pR->repoTestDataCount() === 0 // LooseEqualityComparison
                // The setting install_test_data has been set to Yes in
                // Settings...View
                // LooseEqualityComparison
                && $sR->getSetting('install_test_data') === '1') {
            // The user wants the test data to be installed
            $this->installTestData($trR, $uR, $fR, $pR, $cR);
        } else {
            // Test Data Already exists => Settings...View install_test_data
            // must be set back to No
            // Only show this message if we are in Non-production debug mode
            // LooseEqualityComparison
            $sR->getSetting('debug_mode') === '1' ? $this->flashMessage(
                'warning',
                $this->translator->translate(
                    'install.test.data.exists.already'
                )
            ) : '';
            $setting = $sR->withKey('install_test_data');
            if (null !== $setting) {
                $setting->setSettingValue('0');
                $sR->save($setting);
            }
        }
    }

    /**
     * @param array $default_settings
     * @param SettingRepository $sR
     */
    private function installDefaultSettings(
        array $default_settings,
        SettingRepository $sR
    ): void {
        $this->removeAllSettings($sR);
        /**
         * @var string $key
         * @var string $value
         */
        foreach ($default_settings as $key => $value) {
            $setting = new Setting();
            $setting->setSettingKey($key);
            /** @psalm-suppress RedundantCastGivenDocblockType */
            $setting->setSettingValue((string) $value);
            $sR->save($setting);
        }
    }

    /**
     * @param TaxRateRepository $trR
     * @param UnitRepository $uR
     * @param FamilyRepository $fR
     * @param ProductRepository $pR
     * @param ClientRepository $cR
     */
    private function installTestData(
        TaxRateRepository $trR,
        UnitRepository $uR,
        FamilyRepository $fR,
        ProductRepository $pR,
        ClientRepository $cR
    ): void {
        $this->install($trR, $uR, $fR, $pR, $cR);
    }

    /**
     * @param TaxRateRepository $trR
     * @param UnitRepository $uR
     * @param FamilyRepository $fR
     * @param ProductRepository $pR
     * @param ClientRepository $cR
     */
    private function install(
        TaxRateRepository $trR,
        UnitRepository $uR,
        FamilyRepository $fR,
        ProductRepository $pR,
        ClientRepository $cR
    ): void {
        // Tax
        $this->installZeroRate($trR);
        $this->installStandardRate($trR);
        // Unit
        $this->installProductUnit($uR);
        $this->installServiceUnit($uR);
        // Family
        $this->installProductFamily($fR);
        $this->installServiceFamily($fR);
        // Product
        $this->installProduct($pR);
        $this->installService($pR);
        // Client
        $this->installForeignClient($cR);
        $this->installNonForeignClient($cR);
    }

    /**
     * @param TaxRateRepository $trR
     */
    private function installZeroRate(TaxRateRepository $trR): void
    {
        // Only allow two tax rates initially
        // These tax rates will not be deleted when test data is reset because
        // they are defaults
        if ($trR->repoCountAll() < 2) {
            $tax_rate = new TaxRate();
            $tax_rate->setTaxRateName('Zero');
            $tax_rate->setTaxRatePercent(0);
            $tax_rate->setTaxRateDefault(false);
            $trR->save($tax_rate);
        }
    }

    /**
     * @param TaxRateRepository $trR
     */
    private function installStandardRate(TaxRateRepository $trR): void
    {
        // Only allow two tax rates initially
        // These tax rates will not be deleted when test data is reset because
        // they are defaults
        if ($trR->repoCountAll() < 2) {
            $tax_rate = new TaxRate();
            $tax_rate->setTaxRateName('Standard');
            $tax_rate->setTaxRatePercent(20);
            $tax_rate->setTaxRateDefault(true);
            $trR->save($tax_rate);
        }
    }

    /**
     * @param UnitRepository $uR
     */
    private function installProductUnit(UnitRepository $uR): void
    {
        $unit = new Unit();
        $unit->setUnitName('unit');
        $unit->setUnitNamePlrl('units');
        $uR->save($unit);
    }

    /**
     * @param UnitRepository $uR
     */
    private function installServiceUnit(UnitRepository $uR): void
    {
        $unit = new Unit();
        $unit->setUnitName('service');
        $unit->setUnitNamePlrl('services');
        $uR->save($unit);
    }

    /**
     * @param FamilyRepository $fR
     */
    private function installProductFamily(FamilyRepository $fR): void
    {
        $family = new Family();
        $family->setFamilyName('Product');
        $fR->save($family);
    }

    /**
     * @param FamilyRepository $fR
     */
    private function installServiceFamily(FamilyRepository $fR): void
    {
        $family = new Family();
        $family->setFamilyName('Service');
        $fR->save($family);
    }

    /**
     * @param ProductRepository $pR
     */
    private function installProduct(ProductRepository $pR): void
    {
        $product = new Product();
        $product->setProductSku('12345678rgfyr');
        $product->setProductName('Tuch Padd');
        $product->setProductDescription('Description of Touch Pad');
        $product->setProductPrice(100.00);
        $product->setPurchasePrice(30.00);
        $product->setProviderName('We Provide');
        $product->setTaxRateId(2);
        $product->setUnitId(1);
        $product->setFamilyId(1);
        $pR->save($product);
    }

    /**
     * @param ProductRepository $pR
     */
    private function installService(ProductRepository $pR): void
    {
        $service = new Product();
        $service->setProductSku('d234ds678rgfyr');
        $service->setProductName('Cleen Screans');
        $service->setProductDescription('Clean a screen');
        $service->setProductPrice(5.00);
        $service->setPurchasePrice(0.00);
        $service->setProviderName('Employee');
        // Zero => tax_rate_id => 1
        $service->setTaxRateId(1);
        // Service => unit_id = 2; Product => unit_id = 1
        $service->setUnitId(2);
        // Service => family_id 2; Product => family_id = 1
        $service->setFamilyId(2);
        $pR->save($service);
    }

    /**
     * @param ClientRepository $cR
     */
    private function installForeignClient(ClientRepository $cR): void
    {
        $client = new Client();
        $client->setClientActive(true);
        $client->setClientName('Foreign');
        $client->setClientSurname('Client');
        $client->setClientEmail('email@email.com');
        $client->setClientLanguage('Japanese');
        $client->setClientBirthdate(new \DateTimeImmutable());
        $client->setClientGender(2);
        $cR->save($client);
    }

    /**
     * @param ClientRepository $cR
     */
    private function installNonForeignClient(ClientRepository $cR): void
    {
        $client = new Client();
        $client->setClientActive(true);
        $client->setClientName('Non');
        $client->setClientSurname('Foreign');
        $client->setClientEmail('email@foreign.com');
        $client->setClientLanguage('English');
        $client->setClientBirthdate(new \DateTimeImmutable());
        $client->setClientGender(2);
        $cR->save($client);
    }

    /**
     * @param GroupRepository $gR
     */
    private function installDefaultInvoiceAndQuoteGroup(
        GroupRepository $gR
    ): void {
        foreach ([
            ['Invoice Group',    'INV{{{id}}}'],
            ['Quote Group',      'QUO{{{id}}}'],
            ['Sales Order Group','SO{{{id}}}'],
            ['Credit Note Group','CN{{{id}}}'],
        ] as [$name, $format]) {
            if ($gR->repoCountByName($name) === 0) {
                $group = new Group();
                $group->setName($name);
                $group->setIdentifierFormat($format);
                $group->setNextId(1);
                $group->setLeftPad(0);
                $gR->save($group);
            }
        }
    }

    /**
     * @param PaymentMethodRepository $pmR
     */
    private function installDefaultPaymentMethods(
        PaymentMethodRepository $pmR
    ): void {
        // 1
        $pm_cash = new PaymentMethod();
        $pm_cash->setName('Cash');
        $pm_cash->setActive(true);
        $pmR->save($pm_cash);
        // 2
        $pm_cheque = new PaymentMethod();
        $pm_cheque->setName('Cheque');
        $pm_cheque->setActive(true);
        $pmR->save($pm_cheque);
        // 3
        $pm_succeeded = new PaymentMethod();
        $pm_succeeded->setName('Card / Direct Debit - Payment Succeeded');
        $pm_succeeded->setActive(true);
        $pmR->save($pm_succeeded);
        // 4
        $pm_processing = new PaymentMethod();
        $pm_processing->setName('Card / Direct Debit - Payment Processing');
        $pm_processing->setActive(true);
        $pmR->save($pm_processing);
        // 5
        $pm_unsuccessful = new PaymentMethod();
        $pm_unsuccessful->setName('Card / Direct Debit - Payment Unsuccessful');
        $pm_unsuccessful->setActive(true);
        $pmR->save($pm_unsuccessful);
        // 6
        $customer_ready = new PaymentMethod();
        $customer_ready->setName(
            'Card / Direct Debit - Customer Ready for Payment'
        );
        $customer_ready->setActive(true);
        $pmR->save($customer_ready);
        // 7
        $peppol_access_point = new PaymentMethod();
        $peppol_access_point->setName('Peppol Access Point');
        $peppol_access_point->setActive(true);
        $pmR->save($peppol_access_point);
        // 8
        $open_banking = new PaymentMethod();
        $open_banking->setName('Open Banking Third Party Provider');
        $open_banking->setActive(true);
        $pmR->save($open_banking);
    }

    /**
     * @param SettingRepository $sR
     */
    private function removeAllSettings(SettingRepository $sR): void
    {
        // Completely remove any currently existing settings
        $settings = $sR->findAllPreloaded();
        /** @var Setting $setting */
        foreach ($settings as $setting) {
            $sR->delete($setting);
        }
    }

    /**
     * @param UnitRepository $uR
     * @param FamilyRepository $fR
     * @param ProductRepository $pR
     * @param ClientRepository $cR
     */
    private function testDataDelete(
        UnitRepository $uR,
        FamilyRepository $fR,
        ProductRepository $pR,
        ClientRepository $cR
    ): void {
        // Products
        $product = ($pR->withName('Tuch Padd') ?? null);
        null !== $product ? $pR->delete($product) : null;
        $service = ($pR->withName('Cleen Screans') ?? null);
        null !== $service ? $pR->delete($service) : null;
        // Family
        $family_product = ($fR->withName('Product') ?? null);
        null !== $family_product ? $fR->delete($family_product) : null;
        $family_service = ($fR->withName('Service') ?? null);
        null !== $family_service ? $fR->delete($family_service) : null;
        // Unit
        $unit = ($uR->withName('unit') ?? null);
        null !== $unit ? $uR->delete($unit) : null;
        $unit_service = ($uR->withName('service') ?? null);
        null !== $unit_service ? $uR->delete($unit_service) : null;
        // Client
        $client_non = ($cR->withName('Non') ?? null);
        null !== $client_non ? $cR->delete($client_non) : null;
        $client_foreign = ($cR->withName('Foreign') ?? null);
        null !== $client_foreign ? $cR->delete($client_foreign) : null;
        // Group data is not deleted because these are defaults
    }
}
