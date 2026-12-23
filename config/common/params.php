<?php

declare(strict_types=1);

use App\ViewInjection\CommonViewInjection;
use App\ViewInjection\LayoutViewInjection;
use App\ViewInjection\PhpBannerViewInjection;
use App\ViewInjection\LinkTagsViewInjection;
use App\ViewInjection\MetaTagsViewInjection;
use Psr\Log\LogLevel;
use Yiisoft\Assets\AssetManager;
use Yiisoft\Definitions\Reference;
use Yiisoft\Form\Field\SubmitButton;
use Yiisoft\Form\Field\Checkbox;
use Yiisoft\Form\Field\RadioList;
use Yiisoft\Form\Field\CheckboxLabelPlacement;
use Yiisoft\Form\Field\ErrorSummary;
use Yiisoft\FormModel\ValidationRulesEnricher;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\Cycle\Schema\Conveyor\MetadataSchemaConveyor;
use Yiisoft\Yii\Cycle\Schema\Provider\FromConveyorSchemaProvider;
use Cycle\Schema\Provider\PhpFileSchemaProvider;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\Pagination\OffsetPagination;
use Yiisoft\Yii\View\Renderer\CsrfViewInjection;
use Yiisoft\Yii\View\Renderer\LayoutSpecificInjections;
// yii3-i
use App\Invoice\Helpers\ClientHelper;
use App\Invoice\Helpers\CountryHelper;
use App\Invoice\Helpers\CustomValuesHelper;
use App\Invoice\Helpers\DateHelper;
use App\Invoice\Helpers\NumberHelper;
use App\Invoice\Helpers\Peppol\PeppolUneceRec2011e;
use App\Invoice\Client\ClientRepository;
use App\Invoice\Inv\InvRepository;
use App\Invoice\InvAmount\InvAmountRepository;
use App\Invoice\InvRecurring\InvRecurringRepository;
use App\Invoice\Quote\QuoteRepository;
use App\Invoice\QuoteAmount\QuoteAmountRepository;
use App\Invoice\Setting\SettingRepository;
use App\Widget\Button;
use App\Widget\GridComponents;
use App\Widget\SubMenu;

$env = $_ENV['APP_ENV'] ?? 'local';
/**
 * Avoid undefined array key errors in
 * EventListenerConfigurationTest.php:testConsoleListenerConfiguration
 * by surrounding in brackets
 */
$dbUser = ($_ENV['DB_USERNAME'] ?? '') ?: 'root';
$dbName = ($_ENV['DB_NAME'] ?? '') ?: 'yii3_i';
$dbPassword = ($_ENV['DB_PASSWORD'] ?? '') ?: null;

switch ($env) {
    case 'docker':
        $dbHost = $_ENV['DB_HOST_IP_ADDRESS'] ?? '192.168.0.24';
        break;
        // alpine will fall into this default
    default:
        $dbHost = $_ENV['DB_HOST_IP_ADDRESS'] ?? 'localhost';
}

// Second, separate Cycle connection for FrontAccounting's own database (the
// Bookkeeping module's data source, alongside QuickBooks) -- deliberately
// its own set of env vars, defaulting to this dev box's FA checkout
// (config_db.php's own 'fa_spike'/root/no-password/127.0.0.1), not reusing
// $dbHost/$dbName/etc above, since this is genuinely a different database
// on a different schema, not an alternate environment for the same one.
$faDbHost = ($_ENV['FA_DB_HOST'] ?? '') ?: '127.0.0.1';
$faDbName = ($_ENV['FA_DB_NAME'] ?? '') ?: 'fa_spike';
$faDbUser = ($_ENV['FA_DB_USERNAME'] ?? '') ?: 'root';
$faDbPassword = ($_ENV['FA_DB_PASSWORD'] ?? '') ?: null;
$buttonClass = 'buttonClass()';
$containerClass = 'containerClass()';
$submitButtonConfigs = [
    'default' => [
        $buttonClass => ['btn btn-primary btn-sm mt-3'],
        $containerClass => ['d-grid gap-2'],
    ],
    'bootstrap5-vertical' => [
        $buttonClass => ['btn btn-primary'],
    ],
    'bootstrap5-horizontal' => [
        $buttonClass => ['btn btn-primary'],
    ],
];

return [
    'yiisoft/log-target-file' => [
        'fileTarget' => [
            'file' => '@runtime/logs/app.log',
            /**
             * INFO and DEBUG only while YII_DEBUG is 'true': the framework writes debug lines on every request
             * (e.g. the Locale middleware's "Locale 'ru' found in URL."), so a bot wave floods the log and
             * makes the rotator rename its files over and over. Warnings and above are always kept.
             */
            'levels' => ($_ENV['YII_DEBUG'] ?? '') === 'true'
                ? [
                    LogLevel::EMERGENCY,
                    LogLevel::ERROR,
                    LogLevel::WARNING,
                    LogLevel::INFO,
                    LogLevel::DEBUG,
                ]
                : [
                    LogLevel::EMERGENCY,
                    LogLevel::ERROR,
                    LogLevel::WARNING,
                ],
            'dirMode' => 0o755,
            'fileMode' => null,
        ],
        'fileRotator' => [
            'maxFileSize' => 500,
            'maxFiles' => 100,
            'fileMode' => null,
            'compressRotatedFiles' => false,
        ],
    ],

    /**
     * Proxies whose forwarding headers (CF-Connecting-IP, X-Forwarded-For) may be believed when
     * working out a visitor's IP for rate limiting and Turnstile; see App\Service\ClientIpResolver.
     * A request whose TCP peer is not in this list is identified by that peer address alone, so a
     * visitor reaching the server directly cannot choose their own IP by sending a header.
     *
     * These are Cloudflare's published ranges (https://www.cloudflare.com/ips-v4 and /ips-v6),
     * last checked 2026-11-15. Cloudflare occasionally adds ranges: re-check them, or a
     * Cloudflare-proxied hostname will see every visitor as one of the proxy addresses it has
     * not yet been told about. Set this to [] if the app is not behind any proxy.
     *
     * @var list<string>
     */
    'app.trustedProxies' => [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ],

    /**
     * The public address of the site (APP_URL in .env), without a trailing slash, e.g.
     * `https://invoice.example.test`. Only code that runs without a request needs it, because it has no
     * host to take one from: the recurring-invoice job builds the "View invoice" button of a Telegram
     * reminder with it. Empty when APP_URL is not set; the reminder then goes out without the button.
     */
    'app.baseUrl' => rtrim(trim($_ENV['APP_URL'] ?? ''), '/'),

    // DeveloperSandboxHmrc
    'env' => $_ENV['YII_ENV'] ?? 'dev',

    'server' => [
        'remote_port' => $_SERVER['REMOTE_PORT'] ?? null,
        'http_x_forwarded_for' => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null,
        'http_client_ip' => $_SERVER['HTTP_CLIENT_IP'] ?? null,
        // Live-testing fix 2026-09-10: SettingGovMtdTrait::getGovClientPublicIp()
        // has always fallen back to $server['remote_addr'] when neither
        // header above is set (the normal case for a direct connection
        // with no reverse proxy), but that key was never actually added
        // here -- the fallback was dead code, so Gov-Client-Public-Ip
        // (and, downstream, Gov-Client-Public-IP-Timestamp and
        // Gov-Vendor-Forwarded's 'for' field) came back empty on every
        // request. Confirmed live against HMRC's real Test Fraud
        // Prevention Headers API.
        'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? null,
    ],
    'license' => [
        'id' => 'invoice_BSD-3-Clause_20250511',
    ],
    'product' => [
        'name'    => 'RossAddison Invoice',
        'version' => 'pre-release',
        'client'  => 'pre-release',
        'server'  => PHP_VERSION,
    ],
    'mailer' => [
        'adminEmail' => ($_ENV['ADMIN_EMAIL'] ?? '') ?: 'info@yourhost.com',
    /**
     * Note: This setting is critical to the sending of emails since it is used
     * in SettingsRepository getConfigSenderEmail()
     * Used in critical function e.g src/Auth/Controller/SignUpController
     * function signup and src/Auth/Controller/ForgotController function forgot
     */
        'senderEmail' => ($_ENV['SENDER_EMAIL'] ?? '') ?: 'info@yourhost.com',
    ],

    /**
   * Related logic: src/Invoice/Setting/SettingRepository
   *  function getOauth2IdentityProviderConfigParamsClientsArray()
   * Related logic: App\Widgets\Button function facebook, github, google
   * Related logic: App\Auth\Controller\AuthController function login
   * Related logic: resources\views\auth\login.php
   */
    'yiisoft/yii-auth-client' => [
        'enabled' => true,
        'clients' => [
            'developersandboxhmrc' => [
                'class' =>
                    'Yiisoft\Yii\AuthClient\Client\DeveloperSandboxHmrc::class',
                'clientId' =>
                    $_ENV['DEVELOPER_GOV_SANDBOX_HMRC_API_CLIENT_ID'] ?? '',
                'clientSecret' =>
                    $_ENV['DEVELOPER_GOV_SANDBOX_HMRC_API_CLIENT_SECRET'] ?? '',
                'returnUrl' =>
                    $_ENV['DEVELOPER_GOV_SANDBOX_HMRC_API_CLIENT_RETURN_URL'] ?? '',
            ],
            'facebook' => [
                'class' => 'Yiisoft\Yii\AuthClient\Client\Facebook::class',
                'clientId' => $_ENV['FACEBOOK_API_CLIENT_ID'] ?? '',
                'clientSecret' => $_ENV['FACEBOOK_API_CLIENT_SECRET'] ?? '',
                'returnUrl' => $_ENV['FACEBOOK_API_CLIENT_RETURN_URL'] ?? '',
            ],
            'github' => [
                'class' => 'Yiisoft\Yii\AuthClient\Client\Github::class',
                'clientId' => $_ENV['GITHUB_API_CLIENT_ID'] ?? '',
                'clientSecret' => $_ENV['GITHUB_API_CLIENT_SECRET'] ?? '',
                'returnUrl' => $_ENV['GITHUB_API_CLIENT_RETURN_URL'] ?? '',
            ],
            'google' => [
                'class' => 'Yiisoft\Yii\AuthClient\Client\Google::class',
                'clientId' => $_ENV['GOOGLE_API_CLIENT_ID'] ?? '',
                'clientSecret' => $_ENV['GOOGLE_API_CLIENT_SECRET'] ?? '',
                'returnUrl' => $_ENV['GOOGLE_API_CLIENT_RETURN_URL'] ?? '',
            ],
            'govuk' => [
                'class' => 'Yiisoft\Yii\AuthClient\Client\GovUk::class',
                'clientId' => $_ENV['GOVUK_API_CLIENT_ID'] ?? '',
                'clientSecret' => $_ENV['GOVUK_API_CLIENT_SECRET'] ?? '',
                'returnUrl' => $_ENV['GOVUK_API_CLIENT_RETURN_URL'] ?? '',
            ],
            'linkedin' => [
                'class' => 'Yiisoft\Yii\AuthClient\Client\LinkedIn::class',
                'clientId' => $_ENV['LINKEDIN_API_CLIENT_ID'] ?? '',
                'clientSecret' => $_ENV['LINKEDIN_API_CLIENT_SECRET'] ?? '',
                'returnUrl' => $_ENV['LINKEDIN_API_CLIENT_RETURN_URL'] ?? '',
            ],
            'microsoftonline' => [
                'class' => 'Yiisoft\Yii\AuthClient\Client\MicrosoftOnline::class',
                'clientId' => $_ENV['MICROSOFTONLINE_API_CLIENT_ID'] ?? '',
                'clientSecret' => $_ENV['MICROSOFTONLINE_API_CLIENT_SECRET'] ?? '',
                'returnUrl' => $_ENV['MICROSOFTONLINE_API_CLIENT_RETURN_URL'] ?? '',
              /**
               * tenant can be one of 'common', 'organisations',
               * 'consumers', or a tenant ID
               * Related logic: https://learn.microsoft.com/en-us/entra/
               * identity-platform/
               * v2-oauth2-auth-code-flow#request-an-authorization-code
               */
                'tenant' => $_ENV['MICROSOFTONLINE_API_CLIENT_TENANT'] ?? 'common',
            ],
            'oidc' => [
                'class' => 'Yiisoft\Yii\AuthClient\Client\Google::class',
                //'issuerUrl' => 'dev-0yhorhwwkgkdmu1g.uk.auth0.com',
                'issuerUrl' =>
                'https://accounts.google.com/.well-known/openid-configuration',
                'clientId' => $_ENV['OIDC_API_CLIENT_ID'] ?? '',
                'clientSecret' => $_ENV['OIDC_API_CLIENT_SECRET'] ?? '',
                'returnUrl' => $_ENV['OIDC_API_CLIENT_RETURN_URL'] ?? '',
            ],
            'openbanking' => [
                'class' => 'RossAddison\OpenBankingClient\OpenBanking::class',
                'clientId' => $_ENV['OPENBANKING_API_CLIENT_ID'] ?? '',
                'clientSecret' => $_ENV['OPENBANKING_API_CLIENT_SECRET'] ?? '',
                'returnUrl' => $_ENV['OPENBANKING_API_CLIENT_RETURN_URL'] ?? '',
            ],
            'vkontakte' => [
                'class' => 'Yiisoft\Yii\AuthClient\Client\VKontakte::class',
                'clientId' => $_ENV['VKONTAKTE_API_CLIENT_ID'] ?? '',
                'clientSecret' => $_ENV['VKONTAKTE_API_CLIENT_SECRET'] ?? '',
                'returnUrl' => $_ENV['VKONTAKTE_API_CLIENT_RETURN_URL'] ?? '',
            ],
            'x' => [
                'class' => 'Yiisoft\Yii\AuthClient\Client\X::class',
                'clientId' => $_ENV['X_API_CLIENT_ID'] ?? '',
                'clientSecret' => $_ENV['X_API_CLIENT_SECRET'] ?? '',
                'returnUrl' => $_ENV['X_API_CLIENT_RETURN_URL'] ?? '',
            ],
            'yandex' => [
                'class' => 'Yiisoft\Yii\AuthClient\Client\Yandex::class',
                'clientId' => $_ENV['YANDEX_API_CLIENT_ID'] ?? '',
                'clientSecret' => $_ENV['YANDEX_API_CLIENT_SECRET'] ?? '',
                'returnUrl' => $_ENV['YANDEX_API_CLIENT_RETURN_URL'] ?? '',
            ],
        ],
    ],
    'yiisoft/aliases' => [
        'aliases' => [
            '@root' => dirname(__DIR__, 2),
            '@views' => dirname(__DIR__, 2) . '/resources/views',
            '@assets' => '@root/public/assets',
            '@assetsUrl' => '@baseUrl/assets',
            '@baseUrl' => '',
            '@hmrc' => '@resources/backend/views/hmrc',
            '@messages' => '@resources/messages',
            '@English' => '@src/Invoice/Language/English',
            '@generated' => '@views/invoice/generator/output_overwrite',
            '@npm' => '@root/node_modules',
            '@public' => '@root/public',
            '@resources' => '@root/resources',
            '@runtime' => '@root/runtime',
            '@src' => '@root/src',
            '@validatorMessages' => '@vendor/yiisoft/validator/messages',
            '@dataviewMessages' => '@vendor/yiisoft/yii-dataview/messages',
            '@vendor' => '@root/vendor',
            '@layout' => '@views/layout',
        ],
    ],
    'yiisoft/form' => [
        'themes' => [
            'defaultTheme' => 'bootstrap5-vertical',
            'validationRulesEnricher' => new ValidationRulesEnricher(),
            // currently being used
            // Note src/Widget/FormFields settings will override
            // some of these settings
            'default' => [
                'containerClass' => 'form-floating mb-3',
                'inputClass' => 'form-control',
                'invalidClass' => 'is-invalid',
                'validClass' => 'is-valid',
                'template' => '{input}{label}{hint}{error}',
                'labelClass' => 'floatingInput h6',
                'errorClass' => 'invalid-feedback',
                'hintClass' => 'form-text text-muted',
                'fieldConfigs' => [
                    $submitButtonConfigs['default'],
                    // if this Checkbox class is not used then the checkbox ends
                    // up floating because of the default containerClass above;
                    // refer to client form with active client checkbox
                    Checkbox::class => [
                        $containerClass => ['form-check mb-3'],
                        'inputClass()' => ['form-check-input'],
                        'inputLabelClass()' => ['form-check-label'],
                        'labelPlacement()' => [CheckboxLabelPlacement::SIDE],
                    ],
                    // The default floating-label template/container makes no
                    // sense for a group of radio buttons (there's no single
                    // input to float the label over) — same class of problem
                    // the Checkbox override above fixes; without this the
                    // group label renders after all the radio options and
                    // overlaps them.
                    RadioList::class => [
                        $containerClass => ['mb-3'],
                        'template()' => ["{label}\n{input}\n{hint}\n{error}"],
                        'labelClass()' => ['form-label'],
                    ],
                    DataColumn::class => [
                        $containerClass => ['mb-3'],
                    ],
                    OffsetPagination::class => [
                        'listTag()' => ['ul'],
                        'listAttributes()' => [['class' => 'pagination']],
                        'itemTag()' => ['li'],
                        'itemAttributes()' => [['class' => 'page-item']],
                        'linkAttributes()' => [['class' => 'page-link']],
                        'currentItemClass()' => ['active'],
                        'disabledItemClass()' => ['disabled'],
                    ],
                ],
            ],
            'bootstrap5-vertical' => [
                'template' => "{label}\n{input}\n{hint}\n{error}",
                'containerClass' => 'mb-3',
                'labelClass' => 'form-label',
                'inputClass' => 'form-control',
                'hintClass' => 'form-text',
                'errorClass' => 'invalid-feedback',
                'inputValidClass' => 'is-valid',
                'inputInvalidClass' => 'is-invalid',
                'fieldConfigs' => [
                    ErrorSummary::class => [
                        $containerClass => ['alert alert-danger'],
                        'listAttributes()' => [['class' => 'mb-0']],
                        'header()' => [''],
                    ],
                    SubmitButton::class =>
                                    $submitButtonConfigs['bootstrap5-vertical'],
                ],
                'enrichFromValidationRules' => true,
            ],
            'bootstrap5-horizontal' => [
                'template' =>
             "{label}\n<div class=\"col-sm-10\">{input}\n{hint}\n{error}</div>",
                'containerClass' => 'row mb-3',
                'labelClass' => 'col-sm-2 col-form-label',
                'inputClass' => 'form-control',
                'hintClass' => 'form-text',
                'errorClass' => 'invalid-feedback',
                'inputValidClass' => 'is-valid',
                'inputInvalidClass' => 'is-invalid',
                'fieldConfigs' => [
                    SubmitButton::class =>
                                    $submitButtonConfigs['bootstrap5-horizontal'],
                    ErrorSummary::class => [
                        $containerClass => ['alert alert-danger'],
                        'listClass()' => ['mb-0'],
                        'header()' => [''],
                    ],
                ],
                'enrichFromValidationRules' => true,
            ],
        ],
    ],
    'yiisoft/rbac-rules-container' => [
        'rules' => require_once __DIR__ . '/rbac-rules.php',
    ],
    'yiisoft/router-fastroute' => [
        'enableCache' => false,
        'encodeRaw' => true,
    ],
    'yiisoft/translator' => [
        'locale' => 'en',
        'fallbackLocale' => 'en',
        'defaultCategory' => 'app',
        'validatorCategory' => 'yii-validator',
    ],
    'yiisoft/view' => [
        'basePath' => '@views',
        'parameters' => [
            'assetManager' => Reference::to(AssetManager::class),
            'urlGenerator' => Reference::to(UrlGeneratorInterface::class),
            'currentRoute' => Reference::to(CurrentRoute::class),
            'translator' => Reference::to(TranslatorInterface::class),
// yii-invoice - Below parameters are specifically used in views/layout/invoice
            's' => Reference::to(SettingRepository::class),
            'button' => Reference::to(Button::class),
            'session' => Reference::to(SessionInterface::class),
            'clientHelper' => Reference::to(ClientHelper::class),
            'countryHelper' => Reference::to(CountryHelper::class),
            'cvH' => Reference::to(CustomValuesHelper::class),
            'datehelper' => Reference::to(DateHelper::class),
            'dateHelper' => Reference::to(DateHelper::class),
            'numberHelper' => Reference::to(NumberHelper::class),
            'peppolUNECERec2011e' => Reference::to(PeppolUneceRec2011e::class),
            'gridComponents' => Reference::to(GridComponents::class),
            'subMenu' => Reference::to(SubMenu::class),
// Appear in client/view.php and duplication taken out of ClientController
//  function view
            'cR' => Reference::to(ClientRepository::class),
            'iR' => Reference::to(InvRepository::class),
            'iaR' => Reference::to(InvAmountRepository::class),
            'irR' => Reference::to(InvRecurringRepository::class),
            'qR' => Reference::to(QuoteRepository::class),
            'qaR' => Reference::to(QuoteAmountRepository::class),
        ],
    ],
    'yiisoft/cookies' => [
        // Must be set per deployment via COOKIE_SECRET_KEY — this key signs
        // and encrypts cookies, including the "remember me" cookie-login
        // flow. Falling back to '' rather than a shared literal so a missing
        // env var fails safe (weak, but not identical-across-forks) instead
        // of reintroducing a hardcoded secret.
        'secretKey' => $_ENV['COOKIE_SECRET_KEY'] ?? '',
    ],
    'yiisoft/yii-view-renderer' => [
        'viewPath' => '@views',
        'layout' => '@views/layout/templates/public.php',
        'injections' => [
            Reference::to(CommonViewInjection::class),
            Reference::to(CsrfViewInjection::class),
            Reference::to(LayoutViewInjection::class),
            Reference::to(LinkTagsViewInjection::class),
            Reference::to(MetaTagsViewInjection::class),
            Reference::to(PhpBannerViewInjection::class),
            Reference::to(SettingRepository::class),
            // Scoped to the storefront layout only (LayoutSpecificInjections
            // — see WebViewRenderer::getInjections(); the actual definition
            // lives in config/common/di/webshop.php, since a
            // LayoutSpecificInjections instance needs constructor arguments
            // Reference::to() alone can't express here) — cart badge/
            // currency/delivery-widget/login-state data the public `/shop`
            // routes' layout needs, that LayoutViewInjection above (the
            // staff-facing soletrader/guest/invoice layouts' own data) has
            // no reason to carry. See StorefrontViewParameters's own
            // docblock for why this registration exists at all: the layout
            // is rendered as a separate pass from the view, so nothing a
            // storefront controller passes to its own
            // render($view, $parameters) call ever reaches the layout on
            // its own.
            Reference::to(LayoutSpecificInjections::class),
            // Scoped to the guest layout only, same mechanism as the
            // storefront entry directly above — its own definition lives
            // in config/common/di/guest-layout.php, registered under a
            // separate string container id ('guestLayoutSpecificInjections')
            // since LayoutSpecificInjections::class itself is already
            // bound to the storefront one. Whether to show the Quote/
            // SalesOrder nav dropdowns at all — see
            // App\ViewInjection\GuestLayoutViewParameters's own docblock.
            Reference::to('guestLayoutSpecificInjections'),
        ],
    ],
    'yiisoft/yii-cycle' => [
        // DBAL config
        'dbal' => [
            // SQL query logger. Definition of Psr\Log\LoggerInterface
            // For example, \Yiisoft\Yii\Cycle\Logger\StdoutQueryLogger::class
            'query-logger' => null,
            // Default database
            'default' => 'default',
            'aliases' => [],
            'databases' => [
                //'default' => ['connection' => 'sqlite'],
                // yii-invoice
                'default' => ['connection' => 'mysql'],
                // Payment gateway status page (public, repo-tracked reference
                // data) — deliberately its own SQLite file, decoupled from
                // the main MySQL database. See docs/GATEWAY_STATUS_PAGE_AUGUST_2026.md.
                'gateway_status' => ['connection' => 'sqlite'],
                // FrontAccounting's own database (Bookkeeping module source,
                // alongside QuickBooks) -- see $faDbHost/etc above. Cycle
                // connections are lazy (nothing connects until a query
                // actually runs against 'frontaccounting'), so registering
                // this has no effect on requests that never touch it.
                'frontaccounting' => ['connection' => 'frontaccounting_mysql'],
            ],
            'connections' => [
                'mysql' => new Cycle\Database\Config\MySQLDriverConfig(
                    // charset=utf8mb4 must be explicit in the DSN -- see
                    // config/common/di/db.php's own comment on this same
                    // fix and docs/MYSQL_CONNECTION_CHARSET_BUG_AUGUST_2026.md
                    // for the live production incident this fixes.
                    connection: new Cycle\Database\Config\MySQL\DsnConnectionConfig(
                        'mysql:host=' . $dbHost . ';dbname='. $dbName . ';charset=utf8mb4',
                        $dbUser,
                        $dbPassword,
                    ),
                    driver: Cycle\Database\Driver\MySQL\MySQLDriver::class,
                ),
                'sqlite' => new Cycle\Database\Config\SQLiteDriverConfig(
                    connection: new Cycle\Database\Config\SQLite\FileConnectionConfig(
                        dirname(__DIR__, 2) . '/resources/gateway-status/gateway-status.sqlite',
                    ),
                    driver: Cycle\Database\Driver\SQLite\SQLiteDriver::class,
                ),
                'frontaccounting_mysql' => new Cycle\Database\Config\MySQLDriverConfig(
                    connection: new Cycle\Database\Config\MySQL\DsnConnectionConfig(
                        'mysql:host=' . $faDbHost . ';dbname='. $faDbName . ';charset=utf8mb4',
                        $faDbUser,
                        $faDbPassword,
                    ),
                    driver: Cycle\Database\Driver\MySQL\MySQLDriver::class,
                ),
            ],
        ],
        // Cycle migration config
        'migrations' => [
            'directory' => '@root/migrations',
            'namespace' => 'App\\Migration',
            'table' => 'migration',
            'safe' => false,
        ],
/**
 * SchemaProvider list for {Related logic: see \Yiisoft\Yii\Cycle\Schema\
 *                                      Provider\Support\SchemaProviderPipeline}
 * Array of classname and {Related logic: see SchemaProviderInterface} object.
 * You can configure providers if you pass classname as key and parameters as
 *  array:
 * [
 *     SimpleCacheSchemaProvider::class => [
 *         'key' => 'my-custom-cache-key'
 *     ],
 *     FromFilesSchemaProvider::class => [
 *         'files' => ['@runtime/cycle-schema.php']
 *     ],
 *     FromConveyorSchemaProvider::class => [
 *         'generators' => [
 *              Generator\SyncTables::class, // sync table changes to database
 *          ]
 *     ],
 * ]
 */

/**
 * Modifying entities
 * 1. Modify root .env 'BUILD_DATBASE' to true
 * 2. Change relevant Entity
 * 3. Delete runtime/schema.php
 * 4. Page Reload by refreshing browser. schema.php will rebuild
 * 5. Revert to 'BUILD_DATABASE=' i.e. assigned to nothing
 * 6. Claude can handle the above 5 steps by running .claude/sync-schema.ps1
 */
        'schema-providers' => [
            PhpFileSchemaProvider::class => [
                /**
                 * @psalm-suppress RiskyTruthyFalsyComparison
                 */
                'mode' => $_ENV['BUILD_DATABASE'] ?? '' ?
                    PhpFileSchemaProvider::MODE_WRITE_ONLY :
                    PhpFileSchemaProvider::MODE_READ_AND_WRITE,
                'file' => 'runtime/schema.php',
            ],
            FromConveyorSchemaProvider::class => [
                'generators' => [
                    // sync table changes to database
                    Cycle\Schema\Generator\SyncTables::class,
                ],
            ],
        ],

/**
 * Related logic: https://github.com/yiisoft/yii-cycle/pull/141/
 * files#diff-09651a8d339eb91e3f0a340f94f4b0caf4df642c48812a526f8c80f7b8ba7ad4
 *
 * Collection factories.
 *
 * @link https://cycle-orm.dev/docs/relation-collections/2.x
 */
        'collections' => [
            /** Default factory (class or name from the `factories`
                list below) or {@see null} */
            'default' => 'doctrine',
            /** List of class names that implement
                {@see \Cycle\ORM\Collection\CollectionFactoryInterface} */
            'factories' => [
                //'array' => \Cycle\ORM\Collection\ArrayCollectionFactory::class,
                'doctrine' => \Cycle\ORM\Collection\DoctrineCollectionFactory::class,
                //'illuminate' => \Cycle\ORM\Collection\IlluminateCollectionFactory::class,
            ],
        ],

/**
 * Config for {Related logic: see \Yiisoft\Yii\Cycle\Schema\Conveyor\
                                                        AnnotatedSchemaConveyor}
 * Annotated entity directories list.
 * {Related logic: see \Yiisoft\Aliases\Aliases} are also supported.
 */
        'entity-paths' => [
            '@src',
            '@src/Infrastructure'
        ],
        'conveyor' => MetadataSchemaConveyor::class,
    ],
    'yiisoft/yii-swagger' => [
        'annotation-paths' => [
            '@src/Controller',
            '@src/User/Controller',
        ],
    ],
    'yiisoft/mailer' => [
        'fileMailer' => [
            'path' => '@runtime/mail',
        ],
    ],
    'yiisoft/mailer-symfony' => [
        'esmtpTransport' => [
            'enabled' => true,
            'useSendMail' => false,
            'scheme' => 'smtps',
            'host' => $_ENV['SYMFONY_MAILER_HOST'] ?? 'smtp.gmail.com',
            'port' => (int) ($_ENV['SYMFONY_MAILER_PORT'] ?? 465),
            'username' => $_ENV['SYMFONY_MAILER_USERNAME'] ?? '',
            'password' => $_ENV['SYMFONY_MAILER_PASSWORD'] ?? '',
            'options' => [],
            // See: https://symfony.com/doc/current/mailer.html#tls-peer-verification
        ],
        'messageSettings' => [
            'charset' => 'utf-8',
            'from' => null,
            'addFrom' => null,
            'to' => null,
            'addTo' => null,
            'replyTo' => null,
            'addReplyTo' => null,
            'cc' => null,
            'addCc' => null,
            'bcc' => null,
            'addBcc' => null,
            'subject' => null,
            'date' => null,
            'priority' => null,
            'returnPath' => null,
            'sender' => null,
            'textBody' => null,
            'htmlBody' => null,
            'attachments' => null,
            'addAttachments' => null,
            'embeddings' => null,
            'addEmbeddings' => null,
            'headers' => [],
            'overwriteHeaders' => null,
            'convertHtmlToText' => true,
        ],
    ],
    /**
     * ALL keys READ by SettingRepository::getConfigCompanyDetails() (primary)
     * and SettingRepository::getPrivateCompanyDetails() (DB override, falls back here).
     * Consumed by: PeppolHelper (supplier name), PdfHelper (invoice/quote/sales-order PDFs),
     *   PeppolUblXml, ZugferdXml, and SettingController (Peppol settings view).
     * Override these defaults via the Company entity in the database.
     */
    'company' => [
        'logopublicsource' => 'site',
        'logofilenamewithsuffix' => 'logo.png',
        'name' => 'MyCompanyName',
        'address_1' => '1 MyCompany Street',
        'address_2' => 'MyCompany Area',
        'city' => 'MyCompanyCity',
        'country' => 'MyCompanyCountry',
        'zip' => 'A11 1AA',
        'state' => 'My State',
        'vat_id' => 'GB123456789',
        'tax_code' => 'GBP',
        'tax_currency' => 'GBP',
        'document_currency' => 'GBP',
        'phone' => '02000000000',
        'fax' => '0200000000',
        'iso_3166_country_identification_code' => 'GB',
        'iso_3166_country_identification_list_id' => 'ISO3166-1:Alpha2',
    ],
    // In association with src/Invoice/Setting/SettingRepository/get_config_peppol()
    // If you add values here, be sure to add them to get_config_peppol()
    // and you will need to create a new function in src/Invoice/Helpers/PeppolHelper
    // The default data inserted here mirrors/replicates the data from:
    // https://docs.peppol.eu/poacc/billing/3.0/syntax/ubl-invoice/tree/
    // Note: Invoices in the UK can be made out in a foreign currency eg. EUR =>
    //  $documentCurrencyCode with a foreign language of choice;
    //       However it is mandatory/must according to the UK, and according to
    //        Peppol to provide
    //       an equivalent/equal VAT amount with the local currency code ie.
    //        GBP, namely Related logic: see TaxCurrencyCode on the invoice
    'peppol' => [
        'invoice' => [
            // NOT READ from params — hardcoded in src/Invoice/Ubl/Invoice.php
            'CustomizationID' =>
   'urn:cen.eu:en16931:2017#compliant#urn:fdc:peppol.eu:2017:poacc:billing:3.0',
            // NOT READ from params — hardcoded in PeppolHelper.php line 388
            'ProfileID' => 'urn:fdc:peppol.eu:2017:poacc:billing:01:1.0',
            // NOT READ from params — resolved by src/Invoice/Ubl/InvoiceTypeCode.php
            'InvoiceTypeCode' => '380',
            // NOT READ from params — sourced from $invoice->getNote() on the entity
            'Note' => 'Please use our latest telephone number',
      /**
       * READ by SettingRepository::getConfigPeppol() =>
       *  getDocumentCurrencyCodeFromPeppolDetails()
       * Related logic: see $settingRepository->getSetting('currency_code_to')
       */
            'DocumentCurrencyCode' => 'EUR',
      /**
       * READ by SettingRepository::getConfigPeppol() => getTaxCurrencyFromConfigDetails()
       * Related logic: see $settingRepository->getSetting('currency_code_from')
       */
            'TaxCurrencyCode' => 'GBP',
            /**
             * READ by SettingRepository::getConfigPeppol() which extracts:
             *   EndPointID, PartyIdentification, PostalAddress, Contact,
             *   PartyTaxScheme, PartyLegalEntity
             * Consumed by PeppolHelper (supplier party building) and
             *   StoreCoveHelper
             */
            'AccountingSupplierParty' => [
                'Party' => [
                    'EndPointID' => [
                        'value' => '7300010000001',
                        'schemeID' => '0088',
                    ],
//https://docs.peppol.eu/poacc/billing/3.0/syntax/ubl-invoice/
//                 cac-AccountingSupplierParty/cac-Party/cac-PartyIdentification/
                    'PartyIdentification' => [
                        'ID' => [
                            'value' => '5060012349998',
                            // optional
                            'schemeID' => '0088',
                        ],
                    ],
                    'PostalAddress' => [
                        'StreetName' => 'Main Street 1',
                        'AdditionalStreetName' => 'Po Box 351',
                        'AddressLine' => [
                            'Line' => 'Building 23',
                        ],
                        'CityName' => 'London',
                        'PostalZone' => 'W1G 8LZ',
                        'CountrySubentity' => 'Region A',
                        'Country' => [
                            'IdentificationCode' => 'GB',
//https://docs.peppol.eu/poacc/billing/3.0/codelist/ISO3166/
//Alpha 2 => 2 digit code eg. GB
//Alpha 3 => 3 digit code eg. GBP
/**
 * ListId should not be shown => see src/Invoice/Ubl/Country
 * Warning
 * Location: invoice_a-362E8wINV107_peppol
 * Element/context: /:Invoice[1]
 * XPath test: not(//cac:Country/cbc:IdentificationCode/@listID)
 * Error message: [UBL-CR-660]-A UBL invoice should not include the Country
 *  Identification code listID
 */
                            'ListId' => 'ISO3166-1:Alpha2',
                        ],
                    ],
                    'Contact' => [
                        'Name' => 'Joe Bloggs',
                        'FirstName' => 'Joe',
                        'LastName' => 'Bloggs',
                        'Telephone' => '801 801 801',
/**
 * Warning from Ecosio Validator: OpenPeppol UBL Invoice (3.15.0)
 *  (a.k.a BIS Billing 3.0.14)
 * Location: invoice_a0oVdj0WINV107_peppol
 * Element/context: /:Invoice[1]
 * XPath test: not(cac:AccountingSupplierParty/cac:Party/cac:Contact/cbc:Telefax)
 * Error message: [UBL-CR-190]-A UBL invoice should not include the
 *  AccountingSupplierParty Party Contact Telefax
 */
                        'Telefax' => '',
                        'ElectronicMail' => 'test.name@foo.bar',
                    ],
                    'PartyTaxScheme' => [
                        // EU: VAT Number
                        'CompanyID' => 'GB999888777',
                        'TaxScheme' => [
// https://docs.peppol.eu/poacc/billing/3.0/syntax/ubl-invoice/
// cac-AccountingSupplierParty/cac-Party/cac-PartyTaxScheme/cac-TaxScheme/cbc-ID/
// VAT / !VAT
                            'ID' => 'VAT',
                        ],
                    ],
                    'PartyLegalEntity' => [
                        'RegistrationName' => 'Full Formal Seller Name LTD.',
                        'CompanyID' => '987654321',
/**
 * Related logic: src/Invoice/Ubl/PartyLegalEntity
 * Related logic: src/Invoice/Setting/SettingRepository function get_config_peppol
 * Related logic: src/Invoice/Helpers/PeppolHelper function SupplierPartyLegalEntity()
 */
                        'Attributes' => [
                            'schemeID' => '0002',
                        ],
                        'CompanyLegalForm' => 'Share Capital',
                    ],
                ],
            ],
            // NOT READ anywhere — no consumer found in codebase.
            // Retained as a placeholder for future PayeeParty UBL support.
            'PayeeParty' => [
                'PartyIdentification' => [
                    'ID' => 'FR932874294',
                    'schemeID' => 'SEPA',
                ],
                'PartyName' => [
                    'Name' => '',
                ],
                'PartyLegalEntity' => [
                    'CompanyID' => '',
                    'schemeID' => '',
                ],
            ],
            /**
             * READ by SettingRepository::getConfigPeppol()['PaymentMeans']
             * Consumed by PeppolHelper::buildPeppolPaymentMeansArray() and
             *   StoreCoveHelper
             */
            'PaymentMeans' => [
                'PaymentMeansCode' => '30',
                'PaymentID' => '432948234234234',
                'CardAccount' => [
                    'PrimaryAccountNumberID' => '1234',
                    'NetworkID' => 'NA',
                    'HolderName' => 'John Doe',
                ],
                // Supplier/Designated Payee in company
                'PayeeFinancialAccount' => [
                    // eg. IBAN number
                    'ID' => 'IBAN number',
                    // Name of account holder
                    'Name' => 'FF',
                    'FinancialInstitutionBranch' => [
                        //Payment service provider identifier
                        //An identifier for the payment service provider
                        //where a payment account is located. Such as a
                        //BIC or a national clearing code where required.
                        //No identification scheme Identifier to be used.
                        'ID' => '9999',
                    ],
                ],
                'PaymentMandate' => [
                    // Mandate reference identifier
                    // Unique identifier assigned by the
                    // Payee for referencing the direct
                    // debit mandate. Used in order to
                    // pre-notify the Buyer of a SEPA
                    // direct debit.
                    'ID' => '123456',
                    'PayerFinancialAccount' => [
                        // Debited account identifier
                        // The account to be debited by
                        // the direct debit.
                        'ID' => '12345676543',
                    ],
                ],
            ],
        ],
    ],
];
