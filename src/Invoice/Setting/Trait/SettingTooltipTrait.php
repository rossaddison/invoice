<?php

declare(strict_types=1);

namespace App\Invoice\Setting\Trait;

use Yiisoft\Html\Html as H;

trait SettingTooltipTrait
{
    public function tooltipArray(): array
    {
        return array_merge(
            $this->tooltipArrayA(),
            $this->tooltipArrayB(),
            $this->tooltipArrayC(),
            $this->tooltipArrayD(),
            $this->tooltipArrayE(),
        );
    }

    private function tooltipArrayA(): array
    {
        return array_merge($this->tooltipArrayA1(), $this->tooltipArrayA2());
    }

    private function tooltipArrayA1(): array
    {
        return [
            'active_only' => [
                'why' => 'Old fully paid up clients, that have cancelled i.e.'
                . ' flagged inactive, are excluded from the Invoice index',
                'where' => './resources/views/invoice/settings/views/'
                . 'partial_settings_invoices.php and src/Invoice/'
                . 'InvoiceController.php',
            ],
            'auto_update_exchange_rate' => [
                'why' => 'When on, currency_from_to/currency_to_from below'
                . ' are refreshed automatically from a live rate (European'
                . ' Central Bank daily reference rates, via'
                . ' api.frankfurter.app — free, no API key) instead of'
                . ' requiring a manual xe.com lookup, at most once per'
                . ' calendar day, on the first authenticated /invoice page'
                . ' load that day. Off by default: leave off to keep'
                . ' typing in a negotiated rate rather than the market'
                . ' rate. A failed fetch (network error, API down) is'
                . ' logged and silently skipped — it never blocks a page'
                . ' load or a login.',
                'where' => 'App\Invoice\Helpers\Peppol\\'
                . 'ExchangeRateUpdateService::updateIfDue(), called from'
                . ' App\Middleware\ExchangeRateAutoUpdateMiddleware, wired'
                . ' into every /invoice/* request via'
                . ' RoutePermission::invoiceGroup() (not'
                . ' App\Invoice\BaseController — that class is extended by'
                . ' ~80 controllers, each hand-forwarding its own'
                . ' constructor params, so a shared middleware avoids'
                . ' touching every one of them).',
            ],
            'bcc_mails_to_admin' => [
                'why' => 'A blind carbon copy email, unseen to the recipient'
                . ' of the email, is sent to the administrator.',
                'where' => ' Helpers/MailerHelper yii_mailer_send function.',
            ],
            'bootstrap5_offcanvas_enable' => [
                'why' => 'An offcanvas is useful on smaller devices such as'
                . ' mobile phones with the menu typically coming in from the'
                . ' top, bottom, left (start), or right (end).',
                'where' => './resources/views/layout/invoice.php and'
                . ' src/ViewInjection/LayoutViewInjection and src/'
                . 'Invoice/InvoiceController.php',
            ],
            'bootstrap5_offcanvas_placement' => [
                'why' => 'The placement of the offcanvas defaults to coming'
                . ' in from the top.',
                'where' => './resources/views/layout/invoice.php and'
                . ' src/ViewInjection/LayoutViewInjection and'
                . ' src/Invoice/InvoiceController.php ',
            ],
            'bootstrap5_alert_message_font' => [
                'why' => 'Adjust the font of the alert message',
                'where' => './resources/views/invoice/settings/views/'
                . 'partial_settings_general.php and'
                . ' src/Invoice/InvoiceController.php',
            ],
            'bootstrap5_alert_message_font_size' => [
                'why' => 'Adjust the font size of the alert message',
                'where' => './resources/views/invoice/settings/views/'
                . 'partial_settings_general.php and'
                . ' src/Invoice/InvoiceController.php',
            ],
            'bootstrap5_alert_close_button_font_size' => [
                'why' => 'Adjust the font size of the close button i.e ❌',
                'where' => './resources/views/invoice/settings/views/'
                . 'partial_settings_general.php and'
                . ' src/Invoice/InvoiceController.php',
            ],
            'cron_key' => [
                'why' => 'A cron job is used on the server to automatically'
                . ' email recurring invoices to clients.',
                'where' => 'Sent by the cron job as an HTTP Bearer token'
                . ' (Authorization: Bearer <this value>), not a URL query'
                . ' parameter — see the invrecurring/process console'
                . ' command for a setup that avoids HTTP entirely.',
            ],
            'currency_code_from_to' => [
                'why' => 'Necessary if Peppol Document Currency different to'
                . ' sender\'s currency.',
                'where' => 'src/Invoice/Helpers/Peppol/PeppolHelper/'
                . 'generate_invoice_peppol_ubl_xml_temp_file function',
            ],
            'currency_symbol' => [
                'why' => 'Used in NumberHelper/format_amount.',
                'where' => 'views/invoice/inv/partial_item_table,'
                . ' views/invoice/quote/partial_item_table, views/invoice/'
                . 'invitem/_item_edit_task and _item_edit_product',
            ],
            'currency_symbol_placement' => [
                'why' => 'NumberHelper/format_amount. ',
                'where' => 'views/invoice/inv/partial_item_table,'
                . ' views/invoice/quote/partial_item_table,'
                . ' views/invoice/invitem/_item_edit_task and _item_edit_product',
            ],
            'currency_code' => [
                'why' => 'Used in PaymentInformationController and the dropdown'
                . ' array is constructed in src/Invoice/Helpers/CurrencyHelper',
                'where' => 'PaymentInformationController and CurrencyHelper',
            ],
            'custom_title' => [
                'why' => 'This custom designed title appears in the top left'
                . ' corner of the current browser tab.',
                'where' => 'layout/invoice',
            ],
        ];
    }

    private function tooltipArrayA2(): array
    {
        return [
            'date_tax_point' => [
                'why' => 'Necessary for calculating VAT submissions to Receivers'
                . ' of Revenue',
                'where' => 'Refer to src\Invoice\Inv\InvService function'
                . ' set_tax_point. Variables used: 14 days, Date Supplied'
                . ' (Date Delivered), Date Created',
            ],
            'default_email_template' => [
                'why' => 'Build your first template using Settings'
                . '...Email Template. Your first email to the customer will use'
                . ' this template. '
                . 'Typically you will include various fields from the'
                . ' database in this template by dragging and dropping them'
                . ' when you build this template. '
                . 'Normally you will create three templates ie. Normal,'
                . ' Overdue, and Paid. '
                . 'The Normal Invoice Template that you create will be linked to'
                . ' the setting email_invoice_template. '
                . 'The Paid Invoice Template that you create will be linked to'
                . ' the setting email_invoice_template_paid. '
                . 'The Overdue Invoice Template that you create will be linked'
                . ' to the setting email_invoice_template_overdue. '
                . 'Depending on the status of the invoice, the TemplateHelper'
                . ' matches the appropriate email template to the status of the'
                . ' invoice. ',
                'where' => 'src/Invoice/Helpers/TemplateHelper/'
                . 'select_email_invoice_template',
            ],
            'date_format' => [
                'why' => 'This is used exclusively in DateHelper functions.',
                'where' => 'App/Invoice/Helpers/DateHelper.php',
            ],
            'default_country' => [
                'why' => 'If a user, or client, do not have a country linked to'
                . ' them, this is the default country used',
                'where' => 'ClientController/Edit and UserInvController',
            ],
            'default_include_item_tax' => [
                'why' => 'If true: Add item tax to item subtotal to work out'
                . ' e.g Quote Tax. Not applicable to VAT',
                'where' => 'InvController function defaultTaxInv and'
                . ' QuoteController function defaultTaxQuote and NumberHelper'
                . ' calculate_quote_taxes calculate_inv_taxes',
            ],
            'default_language' => [
                'why' => 'This is the default language assigned to new clients,'
                . ' and is used for printing documents.',
                'where' => 'client/_form and pdfHelper/get_print_language.'
                . ' To override this setting: The client will receive their'
                . ' documents in their language provided their language is set'
                . ' in the client form.',
            ],
            'turnstile_site_key' => [
                'why' => 'The public site key embeds the Cloudflare Turnstile'
                . ' challenge widget on the signup form. The widget runs a'
                . ' browser-side challenge and issues a cf-turnstile-response'
                . ' token that is submitted with the form. Prevents bot'
                . ' mass-registration by requiring proof-of-human before the'
                . ' server processes any new account. Leave blank to disable'
                . ' the widget entirely (localhost / development bypass).',
                'where' => 'resources/views/signup/signup.php — widget div and'
                . ' Turnstile JS registration.'
                . ' src/Auth/Controller/SignupController.php signup() — site'
                . ' key fetched from sR and passed to the view.'
                . ' Configured in resources/views/invoice/setting/views/'
                . 'partial_settings_turnstile.php via Settings > Cloudflare'
                . ' Turnstile tab.',
            ],
            'turnstile_secret_key' => [
                'why' => 'The private secret key is used server-side to verify'
                . ' the cf-turnstile-response token submitted with the signup'
                . ' form. A POST is made to'
                . ' challenges.cloudflare.com/turnstile/v0/siteverify with the'
                . ' token and visitor IP before any user account is created.'
                . ' A failed or missing token redirects to site/signupfailed.'
                . ' If blank or set to 0, the /signup and /homecare-signup'
                . ' forms refuse every submission (fail closed); login and'
                . ' password forms skip the check. For development use'
                . ' Cloudflare\'s test keys (secret 1x0000000000000000000000000000000AA).',
                'where' => 'src/Auth/Trait/TurnstileVerification.php'
                . ' verifyTurnstileRequired() (signup forms, fail closed) and'
                . ' verifyTurnstile() (other forms) — perform the HTTP POST'
                . ' to Cloudflare and return bool.'
                . ' signup() calls verifyTurnstileRequired before signupForm->signup().'
                . ' Configured in resources/views/invoice/setting/views/'
                . 'partial_settings_turnstile.php via Settings > Cloudflare'
                . ' Turnstile tab.',
            ],
        ];
    }

    private function tooltipArrayB(): array
    {
        return array_merge($this->tooltipArrayB1(), $this->tooltipArrayB2());
    }

    private function tooltipArrayB1(): array
    {
        return [
            'default_list_limit' => [
                'why' => 'This value is used with the Paginator to limit the'
                . ' number of records viewed',
                'where' => 'ClientController/Edit',
            ],
            'remember_me_days' => [
                'why' => 'How many days the login form\'s "Remember Me" cookie'
                . ' keeps a user signed in after they close their browser.'
                . ' Applies whether or not Two Factor Authentication is'
                . ' required to log in.',
                'where' => 'AuthController/login, config/web/di/auth.php',
            ],
            'session_idle_minutes' => [
                'why' => 'How many minutes a signed-in session may sit unused before the user has to log in again.'
                . ' Any page request counts as use. A user who ticked "Remember Me" is signed straight back in.',
                'where' => 'App\Middleware\SessionIdleTimeout',
            ],
            'default_invoice_group' => [
                'why' => 'When a new invoice or quote is created, the package'
                . ' uses invoice groups to determine the next invoice or quote'
                . ' number,'
                . 'and how it should be structured. The package comes with two'
                . ' default invoice groups namely Invoice Default and'
                . ' Quote Default. '
                . 'Both groups will generate simple incremental IDs starting at'
                . ' the number 1, but the Quote Default will be prefixed with QUO. '
                . 'An example of an identifier tag might be eg.'
                . ' {{{year}}}-{{{month}}}-{{{day}}}-{{{ID}}}'
                . 'The ID tab must be included in all identifiers, preferably'
                . ' towards the end of the identifier.',
                'where' => 'views\invoice\group\_form.',
            ],
            'default_terms' => [
                'why' => 'You can enter the default terms here for any invoice.',
                'where' => ' views\invoice\inv\_form',
            ],
            // Note: Appears as 'public_invoice_template' under settings table
            // but as
            //  'default_invoice_template' for language purposes =>ip_lang.php
            'default_public_template' => [
                'why' => 'This is the HTML template that the client will see'
                . ' online prior to payment. The template has a pay-now button.'
                . ' The client must log in having been assigned observer'
                . ' role status in order to see this html invoice template.'
                . ' Different HTML Templates can be created in this folder and'
                . ' chosen in this dropdown.',
                'where' => 'views/invoice/template/invoice/public/'
                . 'Invoice_Web.php (subsequent to client gateway selection'
                . ' from inv/view) and also InvController/url_key function that'
                . ' receives the url_key and gateway query parameters in the Url'
                . ' from inv/view. This HTML template holds the pay-now button'
                . ' with the chosen gateway (passed from inv/view) which at this'
                . ' point cannot be changed. If the payment is successful the'
                . ' template and therefore the pay-now button will reflect'
                . ' as paid.',
            ],
            'disable_quickactions' => [
                'why' => 'This setting is used in the dashboard.',
                'where' => 'views/invoice/dashboard/index.php and also in'
                . ' InvoiceController/dashboard function',
            ],
            'disable_sidebar' => [
                'why' => 'Enable or disable sidebar.',
                'where' => 'views/layout/invoice and also in'
                . ' InvoiceController/install_default_settings_on_first_run',
            ],
        ];
    }

    private function tooltipArrayB2(): array
    {
        return [
            'email_send_method' => [
                'why' => 'Symfony mailer is now the default mailer. '
                . 'What is ESMTP? In response to the rampant spam problem on'
                . ' the internet, '
                . 'an extension of SMTP was released in 1995:'
                . ' extended SMTP (ESMTP for short). '
                . 'It adds additional commands to the protocol in 8-bit ASCII'
                . ' code, enabling many '
                . 'new functions to save bandwidth and protect servers.'
                . ' These include, for example: '
                . 'Authentication of the sender, SSL encryption of e-mails,'
                . ' Possibility of attaching multimedia files to e-mails '
                . 'Restrictions on the size of e-mails according to server'
                . ' specifications, '
                . 'Simultaneous transmission to several recipients, '
                . 'Standardised error messages in case of undeliverability',
                'where' => 'src/Invoice/Helpers/MailerHelper/mailer_configured'
                . ' function.',
            ],
            'email_pdf_attachment' => [
                'why' => 'When an email is sent to a customer/client, the'
                . ' relevant invoice is automatically archived at'
                . ' src/Invoice/Uploads/Archive/Invoice. '
                . 'Send this archived pdf to the customer along with any'
                . ' attachments when using the button '
                . 'Options...Send on the view/invoice.'
                . 'This setting is enabled by default under the InvoiceController',
                'where' => 'src/Invoice/Helpers/MailerHelper/yii_mailer_send'
                . ' function variable email_attachment_with_pdf_template. '
                . 'Run with view/invoice Options...Send  using MailerInvForm',
            ],
            'enable_tfa' => [
                'why' => 'Two Factor Authentication is necessary to provide an'
                . ' additional layer of security i.e. User logs in and then'
                . ' verifies  e.g. fraud prevention headers require'
                . ' Timed One Time Password (TOTP)',
                'where' => 'src/Auth/Controller/AuthController function login'
                . ' augmenting src/Invoice/Setting/SettingRepository/function'
                . ' fphGeneratorMultiFactor',
            ],
            'enable_vat_registration' => [
                'why' => 'VAT uses line item tax and applying Invoice Taxes'
                . ' (whether before line item or after line tax) are disabled.'
                . ' Hence the tax_total field in the InvAmount Entity will'
                . ' always equal zero if VAT is used. '
                . 'A new nullable field ... belongs_to_vat_invoice...has been'
                . ' introduced in the InvItem entity to allow for companies'
                . ' making this transition. ',
                'where' => 'This setting is used in resources/views/invoice/'
                . 'inv/view.php',
            ],
            'show_tax_point_note' => [
                'why' => 'Shows the Tax Point explanation on the invoice edit'
                . ' form (inv/edit). Only for the UK locale (en with the gb'
                . ' flag) and only while VAT registration is enabled. Off by'
                . ' default, so an install that never saved it shows nothing.',
                'where' => 'src/Invoice/Inv/TaxPointNoteVisibility.php, used in'
                . ' src/Invoice/Inv/Trait/Edit.php and resources/views/'
                . 'invoice/inv/_form_edit.php',
            ],
            'front_page_file_locations_tooltip' => [
                'why' => 'Check to remove page from menu. These checkbox\'s'
                . ' affect the src\ViewInjection\LayoutViewInjection.php file,',
                'where' =>
        'resources\views\invoice\setting\views\partial_settings_front_page.php'
                . ' and'
                . '  src\Invoice\InvoiceController.php function'
                . ' install_default_settings_on_first_run',
            ],
            'first_day_of_week' => [
                'why' => 'This is used in the javascript function on'
                . ' views/layout/invoice.php along with the datehelper'
                . ' datepicker function.',
                'where' => 'views/layout/invoice.php',
            ],
            'generate_invoice_number_for_draft' => [
                'why' => 'Automatically generate an Invoice Number by means of'
                . ' the Group Identifier. '
                . 'When an invoice is first created, it is placed in Draft'
                . ' status by default. Sending an invoice by email will'
                . ' automatically change the status from Draft to Sent.'
                . ' Clients cannot view any invoices when they are in Draft'
                . ' status. ',
                'where' => 'InvController/generate_inv_get_number and'
                . ' InvRepository/get_inv_number',
            ],
        ];
    }

    private function tooltipArrayC(): array
    {
        return array_merge(
            $this->tooltipArrayC1(),
            $this->tooltipArrayC1b(),
            $this->tooltipArrayC1c(),
            $this->tooltipArrayC2(),
        );
    }

    private function tooltipArrayC1(): array
    {
        return [
            'generate_quote_number_for_draft' => [
                'why' => 'Automatically generate a Quote Number by means of the'
                . ' Group Identifier.',
                'where' => 'QuoteController/generate_quote_number_if_applicable'
                . ' and QuoteRepository/get_quote_number and'
                . ' GroupRepository/generate_number.',
            ],
            'google_translate_json_filename' => [
                'why' => 'GeneratorController includes a function'
                . ' google_translate_lang. '
                . 'This function takes the English app_lang array in'
                . ' src/Invoice/Language/English and translates it into the'
                . ' chosen locale (Settings...View...Google Translate)'
                . ' outputting it to'
                . ' resources/views/generator/output_overwrite' . "\r\n"
                . '---Step--1: Download https://curl.haxx.se/ca/cacert.pem'
                . ' into active c:\wamp64\bin\php\php8.5.0 folder' . "\r\n"
                . '---Step--2: Select your project that you created under'
                . ' https://console.cloud.google.com/projectselector2/iam-admin/'
                . 'serviceaccounts?supportedpurview=project' . "\r\n"
                . '---Step--3: Click on Actions icon and select Manage Keys'
                . "\r\n"
                . '---Step--4: Add Key' . "\r\n"
                . '---Step--5: Choose the Json File option and Download the'
                . ' file to src/Invoice/Google_translate_unique_folder' . "\r\n"
                . '---Step--6: You will have to enable the Cloud Translation API'
                . ' and provide your billing details. You will be charged 0'
                . ' currency. ' . "\r\n"
                . '---Step--7: Adjust the php.ini [apache_module] by means of'
                . ' the wampserver icon or by clicking on the symlink in the'
                . ' directory.' . "\r\n"
                . '---Step--8: Edit this symlink file manually at [curl] with'
                . ' eg. "c:/wamp64/bin/php/php8.5.0/cacert.pem'
                . '   Note the forward slashes.' . "\r\n"
                . '---Step--9: Reboot your server' . "\r\n"
                . '---Step--10: After generating the file, move the file from'
                . ' views/generator/output_overwrite to eg.'
                . ' resources/messages/{de}/app.php.',
                'where' => 'GeneratorController/google_translate_lang',
            ],
            'google_translate_diff' => [
                'why' => 'Translates src/Invoice/Language/English/diff_lang.php,'
                . ' which holds translation keys that are present in the English'
                . ' source but missing from resources/messages/en/app.php.'
                . ' Run this after adding new keys to the English source to find'
                . ' and fill translation gaps in other locales.',
                'where' => 'GeneratorController/googleTranslateLang (type=diff)',
            ],
            'google_translate_en_app_php' => [
                'why' => 'To translate resources/messages/en/app.php, make sure'
                . ' you have loaded a copy in the ../Language/English folder.'
                . "\r\n"
                . 'Note: gateway_lang and ip_lang arrays have been combined'
                . ' into app.php',
                'where' => 'GeneratorController/google_translate_lang',
            ],
            'google_translate_locale' => [
                'why' => 'To save time manually translating an ip_lang file'
                . ' using Google Translate Online, the Google Translate API'
                . ' https://github.com/googleapis/google-cloud-php-translate'
                . ' can be used to translate to your chosen locale. eg.'
                . ' es / Spanish',
                'where' => 'GeneratorController/google_translate_lang and this'
                . ' dropdown box is built with SettingRepository locales'
                . ' function',
            ],
            'homecare_auto_invoice_enabled' => [
                'why' => 'The Home Care master switch. Turn it on for a business'
                . ' that does recurring home-care jobs (window cleaning and the'
                . ' like); leave it off for one that does not. While on: (1)'
                . ' scanning a client\'s QR code auto-generates their next'
                . ' invoice, but only when their last paid invoice contained at'
                . ' least one Service-type product and no invoice has been'
                . ' raised since that payment; (2) the Generate drop-down on'
                . ' the family list gains Generate Dwellings, and its link'
                . ' dwellings to clients page works; (3) the staff client page'
                . ' and the guest page show a Print QR code button; (4) the'
                . ' invoice list and the guest grid use the Home Care run'
                . ' filters and the hidden-column settings below. QR'
                . ' auto-invoicing can also be paused for one client on that'
                . ' client\'s record. It does NOT open or close the'
                . ' public sign-up form: that is No home care signup needed on'
                . ' the General tab.',
                'where' => 'src/Invoice/Inv/HomeCareCleaningEligibilityService.php,'
                . ' src/Invoice/Inv/Trait/HomeCareScan.php,'
                . ' src/Invoice/Family/GenerateDwellingsAction.php,'
                . ' src/Invoice/Dwelling/DwellingController.php (linkClients),'
                . ' resources/views/invoice/client/view.php,'
                . ' resources/views/invoice/inv/guest.php and'
                . ' src/Invoice/Inv/Widget/InvsColumnBuilder.php.',
            ],
            'post_code_finder_url' => [
                'why' => 'The web address of a site for looking up a postcode.'
                . ' It is linked from the Post Code label on the family,'
                . ' dwelling, client and company forms. Left empty, the Royal'
                . ' Mail Find a postcode page is used.',
                'where' => 'src/Widget/PostCodeFinderLinks.php, used by the family,'
                . ' dwelling, client and company forms.',
            ],
            'postcodes_io_url' => [
                'why' => 'The web address of the postcodes.io bulk lookup, used'
                . ' by the homecare/fill-street-coordinates command to give each'
                . ' street the coordinates of its postcode, for the Street View'
                . ' links. Only postcodes are sent to it. Separate from the Post'
                . ' Code Finder, which is a page for people to use. Left empty,'
                . ' https://api.postcodes.io/postcodes is used.',
                'where' => 'src/Invoice/StreetCoordinates/PostcodesIoLookup.php,'
                . ' used by the homecare/fill-street-coordinates command.',
            ],
            'capture_gps_on_send' => [
                'why' => 'Placeholder for a not-yet-built feature: capturing the'
                . ' releasing manager\'s GPS location (and the allocated'
                . ' worker\'s name) at the moment an invoice is manually'
                . ' transitioned to sent, as proof-of-completion for a'
                . ' field-service job. No started/completed statuses or'
                . ' capture logic exist yet — turning this on currently has'
                . ' no effect.',
                'where' => 'Not yet wired to anything — reserved for a future'
                . ' worker/manager status workflow.',
            ],
        ];
    }

    private function tooltipArrayC1b(): array
    {
        return [
            'homecare_current_run_category_secondary_id' => [
                'why' => 'The category_secondary (street/area) currently being'
                . ' worked. Defaults the inv/index "Current Run" dropdown'
                . ' filter to this value on a plain visit — invoices belonging'
                . ' to a different category_secondary are hidden until the'
                . ' filter is changed or cleared. Set to "Not set" to disable'
                . ' the default filtering without affecting the dropdown'
                . ' itself.',
                'where' => 'src/Invoice/Inv/Trait/InvCombinedFilterTrait.php and'
                . ' src/Invoice/Inv/Trait/Index.php'
                . ' (indexHomeCareRunContext/homeCareRunFlash).',
            ],
            'homecare_lead_worker_id' => [
                'why' => 'The one worker who allocates houses to the crew from'
                . ' inv/guest, and who may also settle (complete, postpone or'
                . ' cancel) any worker\'s allocation. Exactly one person by'
                . ' design. Set to "Not set" and nobody can allocate.',
                'where' => 'src/Invoice/Inv/WorkerInvAccess.php (isLead) and'
                . ' src/Invoice/Inv/Trait/HomeCareAllocation.php.',
            ],
            'homecare_current_run_last_run_date' => [
                'why' => 'Manually entered start date of the current run. Only'
                . ' applies when the inv/index Current Run filter matches this'
                . ' setting\'s configured category_secondary — invoices dated'
                . ' before this are excluded; browsing a different'
                . ' category_secondary via the same dropdown ignores this date.',
                'where' => 'src/Invoice/Inv/Trait/InvCombinedFilterTrait.php'
                . ' (applyRunDateCondition).',
            ],
            'homecare_hidden_inv_columns' => [
                'why' => 'Which inv/index columns to hide, for managers using the'
                . ' grid on a phone during HomeCare rounds — most of the ~27'
                . ' columns are desktop-office-oriented and unusable at mobile'
                . ' width. Only takes effect while homecare_auto_invoice_enabled'
                . ' is on; the general/desktop grid for non-HomeCare businesses'
                . ' always shows every column regardless of this setting.',
                'where' => 'src/Invoice/Inv/Widget/InvsColumnBuilder.php'
                . ' (buildColumns) and'
                . ' src/Invoice/Inv/Widget/Trait/InvsColumnVisibilityTrait.php.',
            ],
            'homecare_hidden_inv_guest_columns' => [
                'why' => 'Same idea as homecare_hidden_inv_columns above, but for'
                . ' the guest-facing invoice grid (inv/guest) — a smaller,'
                . ' different column set since the guest grid never shows'
                . ' the staff-only HomeCare columns at all. Only takes'
                . ' effect while homecare_auto_invoice_enabled is on.',
                'where' => 'resources/views/invoice/inv/guest.php.',
            ],
            'business_type' => [
                'why' => 'What kind of business this install is. Standard shows every menu.'
                . ' Window cleaning (home services) shows the window-cleaning front page and hides the'
                . ' Quote, Sales Order, Tasks, Projects and Peppol menus for staff. Choose Standard to'
                . ' undo it. The Front Page button that sets the install up as a home-services business'
                . ' sets this too, along with the services, products and runs.',
                'where' => 'src/Invoice/Enum/BusinessType.php, src/ViewInjection/LayoutViewInjection.php,'
                . ' src/Invoice/WindowCleaning/WindowCleaningPreset.php and resources/views/layout/invoice.php.',
            ],
        ];
    }

    private function tooltipArrayC1c(): array
    {
        return [
            'whatsapp_invite_template_name' => [
                'why' => 'The Meta-approved WhatsApp message template that carries a HomeCare'
                . ' invitation link. Its body takes {{1}} the customer\'s first name and {{2}} the'
                . ' link. Leave blank to hide the Send on WhatsApp button on the invitation screen.',
                'where' => 'src/Invoice/HomeCareInvitation/HomeCareInvitationWhatsApp.php and'
                . ' src/Invoice/Helpers/WhatsApp/WhatsAppService.php.',
            ],
            'whatsapp_invoice_template_name' => [
                'why' => 'The Meta-approved WhatsApp template that sends a HomeCare customer\'s first invoice'
                . ' link. Its body takes {{1}} the customer\'s first name and {{2}} the invoice link. Leave'
                . ' blank to hide the Send the invoice on WhatsApp button on the invitation screen.',
                'where' => 'src/Invoice/HomeCareInvitation/HomeCareInvoiceNotice.php.',
            ],
            'whatsapp_invoice_copy_template_name' => [
                'why' => 'The Meta-approved WhatsApp template that sends a copy of that invoice link to the'
                . ' customer\'s relative, only when the customer agreed on the confirm page. Its body takes'
                . ' {{1}} the relative\'s name, {{2}} the customer\'s first name and {{3}} the invoice link.'
                . ' Leave blank and no copies are sent.',
                'where' => 'src/Invoice/HomeCareInvitation/HomeCareInvoiceNotice.php.',
            ],
            'enable_sms' => [
                'why' => 'Switches on sending a HomeCare invitation link as a text message (Twilio),'
                . ' the fallback for a customer without WhatsApp. It also needs the Twilio Account SID,'
                . ' Auth Token and a Send from number or sender name.',
                'where' => 'src/Invoice/Helpers/Sms/SmsService.php and'
                . ' src/Invoice/HomeCareInvitation/HomeCareInvitationSms.php.',
            ],
            'sms_twilio_account_sid' => [
                'why' => 'The Twilio Account SID (starts AC) used to send HomeCare invitation text messages.',
                'where' => 'src/Invoice/Helpers/Sms/SmsService.php.',
            ],
            'sms_twilio_auth_token' => [
                'why' => 'The Twilio Auth Token for that account. Stored encoded.',
                'where' => 'src/Invoice/Helpers/Sms/SmsService.php.',
            ],
            'sms_from' => [
                'why' => 'Who the text message is sent from: a Twilio number in international form, or an'
                . ' alphanumeric sender name where the destination country allows one.',
                'where' => 'src/Invoice/Helpers/Sms/SmsService.php.',
            ],
            'services_offered' => [
                'why' => 'The services the business offers (window cleaning, bin'
                . ' cleaning, hedge cutting ...), as a comma-separated list of'
                . ' ServiceType values. The setup button gives each ticked'
                . ' service its own product, the front page lists them, and the'
                . ' HomeCare sign up asks which one the customer wants.',
                'where' => 'src/Invoice/Enum/ServiceType.php,'
                . ' src/Invoice/WindowCleaning/WindowCleaningPreset.php and'
                . ' resources/views/site/index_windowcleaning.php.',
            ],
            'homecare_vision_api_key' => [
                'why' => 'Anthropic API key used to read a scanned/photographed'
                . ' HomeCare run sheet\'s hand-written annotations (worker,'
                . ' completion, do-not-send reason) via Claude Haiku 4.5'
                . ' structured-output vision. Leave blank to disable Upload &'
                . ' Read on the run-sheet review screen — it fails with a flash'
                . ' message rather than a crash when unset.',
                'where' => 'src/Invoice/HomeCareRunSheet/HomeCareRunSheetVisionService.php.',
            ],
            'homecare_run_tags' => [
                'why' => 'Words a street heading in a pasted run may end with,'
                . ' as a comma list. They are taken off the street name when'
                . ' the run is read. Leave blank when headings carry none.',
                'where' => 'src/Invoice/HomeCareRunImport/RunHouseListParser.php.',
            ],
            'homecare_run_contracted_tags' => [
                'why' => 'The words, as a comma list, that mark a street in a'
                . ' pasted run as contracted out. Each is also a heading tag.',
                'where' => 'src/Invoice/HomeCareRunImport/RunHouseListParser.php.',
            ],
            'stop_homecare_signing_up' => [
                'why' => 'Labelled No home care signup needed. Yes closes the'
                . ' public HomeCare signup form (/homecare-signup): it redirects'
                . ' away instead of accepting new signups, and the front page'
                . ' hides its link. No (the default) leaves signup open. Use Yes'
                . ' for a business that has stopped taking new home-care'
                . ' customers through self-signup, or that adds customers by invitation (/homecare-invite) instead, without switching off Home'
                . ' Care for existing clients. This is NOT the Home Care master'
                . ' switch (the HomeCare tab\'s auto-invoice setting) and has no'
                . ' effect on QR scans or the Generate Dwellings button. For'
                . ' signup to work you also need: a Turnstile Secret Key on the'
                . ' Turnstile tab; at least one tax rate and one unit; a default'
                . ' invoice group; a payment method named exactly Cash for the'
                . ' I have already paid cash choice; and working email settings'
                . ' (SYMFONY_MAILER_* and SENDER_EMAIL in .env, a Gmail app'
                . ' password if Gmail is used) so the confirmation email is sent.',
                'where' => 'src/Auth/Controller/HomeCareSignupController.php,'
                . ' src/ViewInjection/LayoutViewInjection.php and'
                . ' resources/views/site/index_windowcleaning.php.',
            ],
            'include_delivery_period' => [
                'why' => 'A group of business terms providing information on the'
                . ' invoice period. Also called delivery period. If the group'
                . ' is used, the invoicing period start date and/or end date'
                . ' must be used. ',
                'where' => 'src/Invoice/Delivery/DeliveryController',
            ],
            'include_zugferd' => [
                'why' => 'ZUGFeRD stands for Zentraler User Guide des Forums'
                . ' elektronische Rechnung Deutschland '
                . 'It is a uniform standard for the electronic transmission of'
                . ' invoice data in Germany. '
                . 'The aim of the standard is to harmonise the exchange of'
                . ' information between companies and with public authorities. '
                . 'With the standard, the information contained in invoices'
                . ' can be read and processed automatically. '
                . 'This enables both you and the recipients of your documents'
                . ' to automatically transfer the invoice data to third-party'
                . ' systems with little effort. '
                . 'With the help of the standard, the entire content of the'
                . ' invoice can be transferred to an ERP system. ',
                'where' => 'src/Invoice/Libraries and src/Invoice/Helpers/ZugFerdHelper',
            ],
            'locale_links_nofollow' => [
                'why' => 'Yes adds rel="nofollow" to every language link in the navbar\'s language dropdown. A crawler'
                . ' that follows each of those links reaches every page once per language, and each visit is logged,'
                . ' so a bot wave multiplies. Well-behaved crawlers stop following them; a badly-behaved bot ignores'
                . ' the hint, which is what the restriction below is for. No (the default) leaves the links as they'
                . ' were.',
                'where' => 'src/ViewInjection/LayoutViewInjection.php and src/Invoice/Setting/LocalePolicy.php.',
            ],
            'restrict_locales' => [
                'why' => 'Yes serves only the languages ticked below, plus English which is always served: a URL in'
                . ' any other language, such as /de/inv/guest, answers 404, and its link is taken out of the'
                . ' dropdown. Nothing ticked serves every language, so switching this on cannot lock the site out.'
                . ' No (the default) serves every language.',
                'where' => 'src/Middleware/EnabledLocaleMiddleware.php, src/ViewInjection/LayoutViewInjection.php'
                . ' and src/Invoice/Setting/LocalePolicy.php.',
            ],
            'enabled_locales' => [
                'why' => 'The languages served when the restriction above is on. Saved as a comma-separated list of'
                . ' the codes used in the URL, for example ru,pt-BR. English is always served whatever is ticked.',
                'where' => 'src/Invoice/Setting/LocalePolicy.php and partial_settings_security.php.',
            ],
        ];
    }

    private function tooltipArrayC2(): array
    {
        return [
            'install_test_data' => [
                'why' => 'This is used by Generator..Reset Data and Generator'
                . '..Remove Data during the testing of data',
                'where' => 'invoice/test_data_reset and invoice/test_data_remove',
            ],
            'invoice_default_payment_method' => [
                'why' => 'Default: 1  None, 2 Cash, 3 Cheque,'
                . ' 4 Card/Direct Debit - Succeeded '
                . '5 Card/Direct Debit - Processing'
                . ' 6 Card/Direct Debit - Customer Ready.',
                'where' =>
                'InvoiceController/install_default_settings_on_first_run and '
                . 'InvController/create_confirm function which assigns the'
                . ' default of 1 to all invoices when created. '
                . 'See src/Invoice/Asset/rebuild-1.13/js/inv.js'
                . ' #inv_create_confirm function and '
                . 'resources/views/invoice/inv/modal_create_inv.php as well.',
            ],
            'invoices_due_after' => [
                'why' => 'The number of days after the original invoice date'
                . ' when invoices become due for payment.',
                'where' => 'InvRepository/get_date_due and'
                . ' Entity/Inv/setDate_due().',
            ],
            'invoice_overview_period' => [
                'why' => 'This setting is used on the dashboard so that the'
                . ' invoices that are shown will either be this-month,'
                . ' last-month, this-quarter, last-quarter, this-year,'
                . ' or last-year',
                'where' => 'views/invoice/dashboard/index.php and also in'
                . ' InvoiceController/dashboard function',
            ],
            'login_logo' => [
                'why' => '',
                'where' => '',
            ],
            'mark_invoices_sent_pdf' => [
                'why' => 'If the invoice is downloaded it will be marked as sent.',
                'where' => 'InvController/pdf and InvController/email_stage_2'
                . ' when viewing the invoice.',
            ],
            'mark_invoices_sent_copy' => [
                'why' => 'Clients do not have access to draft invoices.'
                . ' Mark a copied invoice as sent so that the client can view it.'
                . ' Caution: Used for testing purposes only. '
                . 'By default copied invoices are marked as draft and'
                . ' therefore can not be viewed by the client online. '
                . 'They can only be viewed by the client once they have been'
                . ' sent by email or marked as sent manually in the Invoice'
                . ' Edit section under Inv/View/Options Dropdown Button. ',
                'where' => 'InvController/inv_to_inv',
            ],
        ];
    }

    private function tooltipArrayD(): array
    {
        return array_merge($this->tooltipArrayD1(), $this->tooltipArrayD2());
    }

    private function tooltipArrayD1(): array
    {
        return [
            'monospace_amounts' => [
                'why' => 'Evenly spaced characters for better presentation.',
                'where' => 'views/layout/invoice.php and views/layout/guest.php',
            ],
            'mpdf_ltr' => [
                'why' => 'Settings for https://mpdf.github.io/',
                'where' =>
                'src/Invoice/Helpers/MpdfHelper.php function initializePdf',
            ],
            'number_format' => [
                'why' => 'When the number format is chosen, the decimal point, '
                . "\r\n"
                . 'and thousands_separator settings have to be derived from'
                . "\r\n"
                . 'the number_format array located in SettingsRepository using '
                . "\r\n"
                . 'the tab_index_number_format function in the'
                . ' SettingController.' . "\r\n"
                . 'Note: This setting does not effect the number of'
                . ' decimal places: ' . "\r\n"
                . 'Only the type of decimal point used i.e comma or dot, and'
                . ' the space' . "\r\n"
                . 'between the numbers for display.',
                'where' => 'SettingController/tab_index_number_format',
            ],
            'oauth2' => [
                'why' => 'Check to remove continue button from both login and'
                . ' signup forms. These checkbox\'s affect the'
                . ' src\Auth\Controller\AuthController.php, and'
                . ' ..resources\views\invoice\setting\tab_index.php file,',
                'where' =>
             'resources\views\invoice\setting\views\partial_settings_oauth2.php'
                . ' and src\Invoice\InvoiceController.php function'
                . ' install_default_settings_on_first_run',
            ],
            'open_reports_in_new_tab' => [
                'why' => 'Open reports up in a new tab. Featured in eg.'
                . ' Reports...invoice_aging_index.php',
                'where' => ' eg. views/invoice/invoice_aging_index.php',
            ],
            'pdf_archive_inv' => [
                'why' => 'Pdf\'s that are generated can be archived under a'
                . ' folder called Archive situated in the Uploads folder.',
                'where' => 'pdfHelper pdfCreate function',
            ],
            'pdf_watermark' => [
                'why' => 'eg. If an invoice is paid, a watermark with the word'
                . ' paid will appear across it. The same applies to overdue'
                . ' invoices.',
                'where' =>
    'src/Invoice/Helpers/MpdfHelper/initialize_pdf function.',
            ],
            'pdf_invoice_template' => [
                'why' => 'Clients can download pdfs online if logged in and'
                . ' given observer status. This represents the normal template.'
                . ' ie. if an invoice is neither paid or overdue and is used'
                . ' alongside the paid and overdue template.',
                'where' =>
    'src/Invoice/Helpers/TemplateHelper/select_pdf_invoice_template function.',
            ],
            'pdf_invoice_template_paid' => [
                'why' => 'Clients can download pdfs online if logged in and'
                . ' given observer status. This represents the paid template.'
                . ' ie. if an invoice is paid and is used alongside the normal'
                . ' and overdue template.',
                'where' =>
    'src/Invoice/Helpers/TemplateHelper/select_pdf_invoice_template function.',
            ],
            'pdf_invoice_template_overdue' => [
                'why' => 'Clients can download pdfs online if logged in and'
                . ' given observer status. This represents the overdue template.'
                . ' ie. if an invoice is overdue and is used alongside the'
                . ' normal and paid template.',
                'where' =>
    'src/Invoice/Helpers/TemplateHelper/select_pdf_invoice_template function.',
            ],
            'pdf_stream_inv' => [
                'why' => 'To stream is to present in the browser normally as'
                . ' xml, html, or a pdf. Not to stream is to print to a file.'
                . ' Hence the use of the The Google sign located under'
                . ' settings ... Views ... Invoices... ',
                'where' =>
    'resources/views/invoice/setting/views/partial_settings_invoices'
                . ' with InvController/email_stage_1 variable $stream'
                . ' ... pdfHelper..generate_inv_pdf ... mpdfHelper..pdfCreate',
            ],
        ];
    }

    private function tooltipArrayD2(): array
    {
        return [
            'peppol_access_point_provider' => [
                'why' => 'Which Access Point actually transmits Peppol'
                . ' documents — Storecove\'s managed API, or a self-hosted'
                . ' Oxalis AS4 gateway. Read fresh on every send, so'
                . ' switching here takes effect immediately, without a'
                . ' restart or redeploy. Defaults to Storecove: Oxalis has'
                . ' never actually been live in this deployment.',
                'where' => 'App\\Invoice\\Peppol\\PeppolSendServiceRouter',
            ],
            'peppol_document_currency' => [
                'why' => 'UBL Invoice can be in either the Supplier\'s currency'
                . ' or the Buyer\'s currency',
                'where' => 'inv/view peppol_doc_currency_toggle and '
                . 'inv/peppol_doc_currency_toggle',
            ],
            'peppol_debug_with_emojis' => [
                'why' => 'To temporarily highlight the toggling '
                . 'DocumentCurrencyCode with a left arrow in the e-invoice and'
                . ' amounts that change with currency conversion with a'
                . ' left-right arrow in the e-invoice as well.',
                'where' => 'settingRepository function currencyConverter'
            ],
            'no_front_page_email' => [
                'why' => 'Hides the company\'s email address from the contact'
                . ' list on the front page when set to Yes. The web address'
                . ' stays, as a link that opens in a new tab. Hidden unless'
                . ' saved as No. The link beside it opens the Email field of'
                . ' the current company, where the address is changed.',
                'where' => 'src/Controller/SiteController.php,'
                . ' src/Invoice/WindowCleaning/FrontPageContact.php and'
                . ' resources/views/site/index_windowcleaning.php.',
            ],
            'no_front_php_status_page' => [
                'why' => 'Hides the public PHP Status page, its menu entry'
                . ' and its home page button when set to Yes. The page shows'
                . ' the installed PHP, whether it still receives fixes and the'
                . ' extensions the application needs. Shown unless saved as'
                . ' Yes.',
                'where' => 'src/Controller/PhpStatusController.php,'
                . ' resources/views/site/php-status.php',
            ],
            'peppol_validate_before_send' => [
                'why' => 'Runs the Peppol validator on an invoice before it is'
                . ' sent to the access point, and does not send it if the'
                . ' validator rejects it, so the send fails here with the'
                . ' reasons instead of at the access point. On unless saved'
                . ' as No.',
                'where' => 'src/Invoice/Peppol/PeppolPreSendValidation.php,'
                . ' used in src/Invoice/Inv/Trait/Peppol.php'
                . ' (blockedByValidation)',
            ],
            'peppol_xml_stream' => [
                'why' => 'To show on screen or to save under Uploads/Temp/Peppol'
                . ' folder.',
                'where' => 'inv/peppol',
            ],
            'quote_overview_period' => [
                'why' => 'This setting is used on the dashboard so that the'
                . ' quotes that are shown will either be this-month,'
                . ' last-month, this-quarter, last-quarter, this-year,'
                . ' or last-year',
                'where' => 'views/invoice/dashboard/index.php and also in'
                . ' InvoiceController/dashboard function',
            ],
            'read_only_toggle' => [
                'why' => 'Controls when an invoice becomes read-only (non-editable). '
                . 'SENT: locks the invoice the moment it is emailed. '
                . 'This creates an immutable audit trail from first dispatch and is '
                . 'required for Peppol / EN16931 / UBL 2.4 e-invoicing compliance '
                . '(a transmitted invoice must not be altered; use a Credit Note to correct it). '
                . 'The Credit Invoice button appears immediately on sent invoices. '
                . 'PAID: keeps the invoice editable after sending, so minor corrections '
                . '(wrong amount, typo, wrong client) can be made before payment arrives. '
                . 'The Credit Invoice button only appears once the invoice is fully paid. '
                . 'Recommended for general use where strict immutability is not yet required. '
                . 'NOTE: whichever option is chosen, the invoice group used for credit notes '
                . 'must exist in Settings otherwise a fatal error will occur. ',
                'where' => 'Sent:'
                . ' src/Invoice/Setting/Trait/SettingInvoiceMarkTrait/invoiceMarkSent '
                . 'Viewed:'
                . ' src/Invoice/Setting/Trait/SettingInvoiceMarkTrait/invoiceMarkViewed '
                . '(triggered when client views invoice online via url_key) '
                . 'Paid:'
                . ' src/Invoice/Helpers/NumberHelper/inv_balance_zero_set_to_read_only_if_fully_paid. ',
            ],
            'stand_in_code' => [
                'why' => 'If a tax point date cannot be determined because a'
                . ' Delivery Period has been setup and there is no Date'
                . ' Supplied (ie. Actual Delivery Date) and no subsequent Date'
                . ' Issued, this code mutually excludes the tax point date'
                . ' value on an e-invoice. If you are using Accrual Based Vat'
                . ' Accouning use 3 Issue date or most likely 35 Supply date,'
                . ' if you are using Cash Based Vat Accounting use 432. The'
                . ' tax point date must be excluded from an e-invoice if'
                . ' Delivery Periods are used. ',
                'where' => 'src/Invoice/Inv/InvService/BothInv function and'
                . ' set_tax_point function. It is not included in AddInv and'
                . ' SaveInv since these two functions are deprecated.',
                'href' => 'https://docs.peppol.eu/poacc/billing/3.0/syntax/'
                . 'ubl-invoice/cac-InvoicePeriod/cbc-DescriptionCode/',
            ],
        ];
    }

    private function tooltipArrayE(): array
    {
        return [
            'storecove_api_key' => [
                'why' => 'Your Storecove account\'s API key — created from'
                . ' the "Create New API Key" button after logging in at'
                . ' app.storecove.com. A sandbox account\'s key only talks'
                . ' to Storecove\'s test networks (OpenPeppol test network,'
                . ' DBNAlliance, and simulated rails for several'
                . ' non-Peppol jurisdictions); a production account\'s key'
                . ' talks to the real network. Storecove uses the same API'
                . ' host for both — which one this key is for depends only'
                . ' on which account it was created under.',
                'where' => 'RossAddison\\StorecoveClient\\StorecoveClient'
                . ' (rossaddison/storecove-client)',
            ],
            'storecove_country' => [
                'why' => 'The first step in sending an invoice is to create'
                . ' a sender. This sender is called'
                . ' a \'LegalEntity\'. LegalEntities can both send and receive,'
                . ' but for now we will focus on their sending role. Although'
                . ' the LegalEntity we are creating now can contain dummy data,'
                . ' you should carefully choose the LegalEntity’s country,'
                . ' because this will be important for the contents of the'
                . ' invoice.',
                'where' => 'src/Invoice/Helpers/StoreCove/StoreCoveHelper',
            ],
            'storecove_sender_identifier' => [
                'why' => 'Legal Identifiers - A legal identifier identifies the'
                . ' legal entity from a legal perspective. It can be a local'
                . ' chambre of commerce number, or a DUNS, GLN, etc. However,'
                . ' in many countries the tax identifier is also the legal'
                . ' identifiers. In that case you don’t need to set this up'
                . ' separately. '
                . 'Tax Identifiers - A tax identifier identifies the legal'
                . ' entity from a tax perspective. In the EU, all tax'
                . ' identifiers are VAT numbers and are prefixed with the'
                . ' ISO3166-2 country code, e.g. "IT12345678901". In India,'
                . ' the tax identifier is issued by the state in which the'
                . ' LegalEntity resides. '
                . 'It’s first two digits are always the numercial code of the'
                . ' state that issued it.',
                'where' => 'src/Invoice/Helpers/StoreCove/StoreCoveHelper'
                . ' A)',
            ],
            'storecove_sender_identifier_basis' => [
                'why' => 'Before selecting here, check that it is available'
                . ' in the sender identifier list. If not available, the'
                . ' available identifier will be chosen.',
                'where' => 'src/Invoice/Helpers/StoreCove/StoreCoveHelper'
                . ' A)',
            ],
            'tax_rate_decimal_places' => [
                'why' => 'TODO: Currency decimal places vary per country.'
                . ' The decimal column of the TaxRate table, tax_rate_percent'
                . ' column has to be adjusted during runtime using the'
                . ' ALTER COMMAND sql statement preferably in a FRAGMENT',
                'where' => 'SettingController/tab_index_change_decimal_column',
            ],
            'time_zone' => [
                'why' => 'This is used in the DateHelper function'
                . ' datetime_zone_style which is used in TaskForm to get'
                . ' an accurate Finish Date for a Task.',
                'where' => '',
            ],
            'webshop_currency_preference' => [
                'why' => 'The /shop storefront navbar\'s "Change currency"'
                . ' toggle — a session-only display preference (native vs.'
                . ' this shop\'s Peppol document currency, no DB row of its'
                . ' own, unlike the mutual exchange rates it converts'
                . ' between — those are real settings, currency_from_to/'
                . ' currency_to_from below). Only rendered at all when the'
                . ' current Peppol dual-currency setup actually has two'
                . ' distinct currencies to choose between'
                . ' (CurrencyInfo::hasDualCurrency()). Purely cosmetic:'
                . ' every price shown through it is a converted copy for'
                . ' display only — the customer is always billed in the'
                . ' native currency at checkout regardless of which option'
                . ' is selected here. The conversion rate behind it is'
                . ' either a manual xe.com-style admin-typed value, or —'
                . ' when the auto_update_exchange_rate setting is on — a'
                . ' live European Central Bank rate refreshed at most once'
                . ' a day (see that setting\'s own tooltip entry), either'
                . ' way shown with an honest "as of {date}" caveat'
                . ' (CurrencyInfo::$rateUpdatedAt), never presented as'
                . ' this exact instant\'s rate. When auto-update is on, a'
                . ' second, "Refresh exchange rate now" button also'
                . ' appears in this same dropdown, letting anyone trigger'
                . ' that day\'s refresh early rather than waiting for the'
                . ' first admin login of the day.',
                'where' => 'App\Webshop\Currency\CurrencyContext (info()/'
                . 'format() — the lazily-resolved service every storefront'
                . ' view renders a price through; see that class\'s own'
                . ' docblock for why resolution must stay lazy), App\\'
                . 'Webshop\Currency\CurrencyPreferenceService (get()/set()'
                . ' — session-only NATIVE/DOCUMENT choice, no DB row),'
                . ' App\Webshop\Currency\CurrencyController::update() (the'
                . ' POST handler the currency-preference form submits to)'
                . ' and ::refreshRate() (the "Refresh exchange rate now"'
                . ' button\'s own handler, POST /shop/currency/refresh-'
                . 'rate). The actual rate refresh:'
                . ' App\Invoice\Helpers\Peppol\ExchangeRateUpdateService::'
                . 'updateIfDue(), called automatically from'
                . ' App\Middleware\ExchangeRateAutoUpdateMiddleware on'
                . ' every /invoice/* staff request (see'
                . ' auto_update_exchange_rate\'s own tooltip entry for why'
                . ' there, not a login controller). Widget markup itself:'
                . ' resources/views/layout/templates/storefront/main.php'
                . ' ($currencyWidget).',
            ],
        ];
    }

    /**
      * @param string $setting
      * @param bool $debug_mode
      * @return string
      */
    public function where(string $setting, bool $debug_mode = true): string
    {
        $tooltip = $this->tooltipArray();
        $why = '';
        $where = '';
        /**
         * @var array $value
         * @var string $key
         */
        foreach ($tooltip as $key => $value) {
            if ($key === $setting) {
                /**
                 * @var string $_value
                 * @var string $_key
                 */
                foreach ($value as $_key => $_value) {
                    if ($_key === 'why') {
                        $why = $_value;
                    }
                    if ($_key === 'where') {
                        $where = $_value;
                    }
                }
            }
        }
        $information = 'data-bs-toggle = "tooltip" data-bs-placement= "bottom" '
                . ' ' . 'title = "' . $why . ' and is used in ' . $where . '"';
        return $debug_mode ? $information : '';
    }

    /**
     * Returns only the plain-text tooltip content (why + where) suitable for
     * use as a PHP array 'title' attribute value, e.g. in DropdownItem itemAttributes.
     * Unlike where(), this does NOT return HTML attribute markup.
     */
    public function tooltipTitle(string $setting): string
    {
        return $this->tooltipWhy($setting) . ' | ' . $this->tooltipWhere($setting);
    }

    /**
     * Returns a complete Bootstrap tooltip info-icon HTML fragment for use
     * directly after a label's text content in any partial view:
     *
     *   echo H::openTag('label', ['for' => 'settings[some_key]']);
     *    echo 'Label text';
     *    echo $s->infoIcon('some_key');
     *   echo H::closeTag('label');
     *
     * Returns an empty string when the setting has no entry in tooltipArray(),
     * so it is safe to call on any key without a guard.
     *
     * Hidden outside debug mode by default (checked directly against
     * $_ENV['YII_DEBUG'], same expression App\ViewInjection\
     * LayoutViewInjection::resolveUserState() and the storefront layout
     * both use) — every existing partial_settings_*.php call site passes
     * nothing here, so this is what actually makes all ~40 of them
     * respect debug mode, with zero edits to any of those files.
     * Confirmed live: the user's own report that turning YII_DEBUG off
     * hid the storefront currency tooltip but *not* these was exactly
     * the bug this fixes.
     *
     * @param bool|null $debug_mode Override for a caller that's already
     *     resolved its own debug-mode value and doesn't want a second,
     *     possibly-inconsistent computation of it (the storefront
     *     currency tooltip does this, though it doesn't call infoIcon()
     *     itself — see that view's own $debugMode). Leave null to use
     *     the real, live YII_DEBUG value.
     */
    public function infoIcon(string $setting, ?bool $debug_mode = null): string
    {
        // LooseEqualityComparison
        $debugMode = $debug_mode ?? ($_ENV['YII_DEBUG'] === 'true');
        if (!$debugMode) {
            return '';
        }
        $title = $this->tooltipTitle($setting);
        if ($title === ' | ') {
            return '';
        }
        return H::openTag('i', [
            'class'             => 'bi bi-info-circle ms-1',
            'data-bs-toggle'    => 'tooltip',
            'data-bs-placement' => 'bottom',
            'title'             => $title,
        ])
        . H::closeTag('i');
    }

    /**
     * Returns only the 'why' text for a tooltip key — use as data-bs-content
     * on a popover so the body can be formatted independently of the header.
     */
    public function tooltipWhy(string $setting): string
    {
        $tooltip = $this->tooltipArray();
        /** @var array $value */
        foreach ($tooltip as $key => $value) {
            if ($key === $setting) {
                return (string) ($value['why'] ?? '');
            }
        }
        return '';
    }

    /**
     * Returns only the 'where' text for a tooltip key — use as data-bs-title
     * on a popover so the header shows the file/controller location.
     */
    public function tooltipWhere(string $setting): string
    {
        $tooltip = $this->tooltipArray();
        /** @var array $value */
        foreach ($tooltip as $key => $value) {
            if ($key === $setting) {
                return (string) ($value['where'] ?? '');
            }
        }
        return '';
    }

    /**
     * @param string $setting
     * @param bool $debug_mode
     * @return string
     */
    public function href(string $setting, bool $debug_mode = true): string
    {
        $tooltip = $this->tooltipArray();
        $href = '';
        /**
         * @var array $value
         * @var string $key
         */
        foreach ($tooltip as $key => $value) {
            if ($key === $setting) {
                /**
                 * @var string $_value
                 * @var string $_key
                 */
                foreach ($value as $_key => $_value) {
                    if ($_key === 'href') {
                        $href = $_value;
                    }
                }
            }
        }
        return $debug_mode ? $href : '';
    }
}
