<?php

declare(strict_types=1);

use App\Auth\DisplayLogin;
use App\Invoice\Family\FamilyLabel;
use App\Invoice\Asset\InvoiceCdnAsset as InvCdn;
use App\Invoice\Asset\InvoiceNodeModulesAsset as InvNm;
use App\Invoice\Asset\MonospaceAsset;
use App\Invoice\Asset\NProgressAsset;
// PCI Compliant Payment Gateway Assets
// Stripe's own asset (StripeVersionTenAsset) is registered from within
// payment_information_stripe_pci.php instead of here, so it only loads on
// the Stripe payment page rather than on every page in the app.
use App\Invoice\Asset\pciAsset\BraintreeDropInOneThirtyThreeSevenAsset;

use App\Asset\AppCdnAsset;
use App\Asset\AppNodeModulesAsset;

use App\Widget\PerformanceMetrics;
use App\Invoice\Asset\BootstrapCdnJsOnlyAsset as BsCdn;
use App\Invoice\Asset\BootstrapJsOnlyAsset as BsNm;
use Yiisoft\Bootstrap5\ButtonSize;
use Yiisoft\Bootstrap5\Dropdown;
use Yiisoft\Bootstrap5\DropdownItem;
use Yiisoft\Bootstrap5\ButtonVariant;
use Yiisoft\Bootstrap5\Nav;
use Yiisoft\Bootstrap5\NavBar;
use Yiisoft\Bootstrap5\NavLink;
use Yiisoft\Bootstrap5\NavStyle;
use Yiisoft\Bootstrap5\Offcanvas;
use Yiisoft\Bootstrap5\OffcanvasPlacement;
use Yiisoft\Html\Tag\Button;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\I;
use Yiisoft\Html\Tag\Img;
use Yiisoft\Html\Tag\Style;
use App\Invoice\Php\PhpWarningBanner;
use App\Invoice\Schema\SchemaBuildNotice;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\Meta;
/**
 * Related logic: see ...src\ViewInjection\LayoutViewInjection
 * @var Psr\Http\Message\ServerRequestInterface $request
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\SubMenu $subMenu
 * @var Yiisoft\Assets\AssetManager $assetManager
 * @var Yiisoft\Config\Config $config
 * @var Yiisoft\Config\ConfigPaths $configPaths
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\View\WebView $this
 * @var bool $appCdnNotNodeModule
 * @var bool $invCdnNotNodeModule
 * @var bool $bootstrap5CdnNotNodeModule
 * @var bool $bootstrap5OffcanvasEnable
 * @var bool $isGuest
 * @var string|null $phpWarning Administrators only: PHP needs attention
 * @var string $phpWarningUrl
 * @var bool $mobilePreview Staff only: show the floating Mobile Preview button
 * @var bool $buildDatabase
 * @var bool $debugMode
 * @var bool $windowCleaning The business_type setting is window_cleaning: Quote, SalesOrder, Tasks,
 *     Projects, Peppol and the Sales by Product/Task reports are left out of the menu.
 * @var string $bootstrap5OffcanvasPlacement
 * @var string $bootstrap5LayoutInvoiceNavbarFont
 * @var string $bootstrap5LayoutInvoiceNavbarFontSize
 * @var bool $bootstrap5LayoutInvoiceNavbarSticky
 * @var int $bootstrap5FormInputHeight
 * @var int $bootstrap5SliderThickness
 * @var int $bootstrap5CheckboxSize
 * @var int $bootstrap5FormFontSize
 * @var string $brandLabel
 * @var string $csrf
 * @var string $companyLogoHeight
 * @var string $companyLogoMargin
 * @var string $companyLogoWidth
 * @var string $content
 * @var string $logoPath
 * @var string $read_write
 * @var string $scrutinizerRepository
 * @var string $splitterLanguage
 * @var string $splitterRegion
 * @var string $currentLocaleFlag
 * @var array<string,string> $localeFlags
 * @var DropdownItem $afZA
 * @var DropdownItem $arBH
 * @var DropdownItem $az
 * @var DropdownItem $beBY
 * @var DropdownItem $bs
 * @var DropdownItem $zhCN
 * @var DropdownItem $zhTW
 * @var DropdownItem $en
 * @var DropdownItem $fil
 * @var DropdownItem $fr
 * @var DropdownItem $gdGB
 * @var DropdownItem $haNG
 * @var DropdownItem $heIL
 * @var DropdownItem $igNG
 * @var DropdownItem $nl
 * @var DropdownItem $de
 * @var DropdownItem $id
 * @var DropdownItem $it
 * @var DropdownItem $ja
 * @var DropdownItem $pl
 * @var DropdownItem $ptBR
 * @var DropdownItem $ru
 * @var DropdownItem $sk
 * @var DropdownItem $sl
 * @var DropdownItem $es
 * @var DropdownItem $uk
 * @var DropdownItem $uz
 * @var DropdownItem $vi
 * @var DropdownItem $yoNG
 * @var DropdownItem $zuZA
 * Related logic: see ...src\ViewInjection\LayoutViewInjection.php
 * @var string $userLogin
 *
 * @var string $xdebug
 *
 */

// Settings ... View ... General
$assetManager->register($appCdnNotNodeModule ? AppCdnAsset::class
                                             : AppNodeModulesAsset::class);
// Bootstrap must be registered before InvoiceNodeModulesAsset so bootstrap.bundle.js
// executes first and window.bootstrap is defined when the IIFE tooltip-init runs.
$assetManager->register($bootstrap5CdnNotNodeModule ? BsCdn::class : BsNm::class);
$assetManager->register($invCdnNotNodeModule ? InvCdn::class : InvNm::class);
$assetManager->register(NProgressAsset::class);
$s->getSetting('monospace_amounts') === '1' ? // LooseEqualityComparison
    $assetManager->register(MonospaceAsset::class) : '';
$assetManager->register(BraintreeDropInOneThirtyThreeSevenAsset::class);
// LooseEqualityComparison
$vat = ($s->getSetting('enable_vat_registration') === '0');
$this->addCssFiles($assetManager->getCssFiles());
$this->addCssStrings($assetManager->getCssStrings());
$this->addJsFiles($assetManager->getJsFiles());
$this->addJsStrings($assetManager->getJsStrings());
$this->addJsVars($assetManager->getJsVars());
$t = $translator;
$itemFontArray = [
    'style' => 'font-size: ' . $bootstrap5LayoutInvoiceNavbarFontSize . 'px;'
    . ' color: black;'];
// Platform, Performance, and links Menu will disappear
// if $debugMode set to false;
/**
 * Related logic: see src\ViewInjection\LayoutViewInjection.php $debugMode
 */
$this->beginPage();
?>
<!DOCTYPE html>
<?php
echo Html::openTag('html',
        ['class' => 'h-100', 'lang' => $splitterLanguage ?: 'en']);
 echo Html::openTag('head'); //1
 echo Meta::documentEncoding('utf-8');
 echo Meta::data('viewport', 'width=device-width, initial-scale=1');
  echo new Style()->content(
    ':root {'
    . ' --inv-nav-fs: ' . $bootstrap5LayoutInvoiceNavbarFontSize . 'px;'
    . ' --inv-nav-ff: ' . $bootstrap5LayoutInvoiceNavbarFont . ';'
    . ' --inv-input-height: ' . $bootstrap5FormInputHeight . 'px;'
    . ' --slider-thickness: ' . $bootstrap5SliderThickness . 'px;'
    . ' --checkbox-size: ' . $bootstrap5CheckboxSize . 'px;'
    . ' --inv-form-fs: ' . $bootstrap5FormFontSize . 'px;'
    // Read by any sticky-positioned content below the navbar (e.g.
    // inv/index's sticky grid header, overrides.css) so it sticks just
    // under a sticky navbar instead of being covered by it. 0 when the
    // navbar itself isn't sticky, since nothing needs to clear it then.
    . ' --sticky-content-top: '
    . ($bootstrap5LayoutInvoiceNavbarSticky ? 'var(--navbar-height)' : '0px') . ';'
    . ' }'
  )->render();
 echo Html::openTag('title'); //1
  echo $s->getSetting('custom_title') ?: 'Yii-Invoice';
 echo Html::closeTag('title'); //1
 $this->head();
echo Html::closeTag('head');
echo Html::openTag(
    'body',
    $mobilePreview ? ['data-mobile-preview' => '1'] : [],
);
 echo Html::tag('noscript',
  Html::tag('div', $t->translate('please.enable.js'),
   ['class' => 'alert alert-danger no-margin']),
 );
$this->beginBody();
echo PhpWarningBanner::html(
    $phpWarning,
    $phpWarningUrl,
    $t->translate('php.banner.link'),
);
echo SchemaBuildNotice::html(
    $_ENV,
    true,
    $t->translate('schema.build.notice'),
    $t->translate('schema.build.loading'),
    $t->translate('schema.build.took'),
    microtime(true) - ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true)),
);

$offcanvasPlacement = match ($bootstrap5OffcanvasPlacement) {
    'bottom' => OffcanvasPlacement::BOTTOM,
    'end' => OffcanvasPlacement::END,
    'start' => OffcanvasPlacement::START,
    'top' => OffcanvasPlacement::TOP,
};

echo $bootstrap5OffcanvasEnable ? Offcanvas::widget()
        ->id('offcanvas' . ucfirst($bootstrap5OffcanvasPlacement))
        ->placement($offcanvasPlacement)
        ->title('Offcanvas')
        ->togglerContent('Toggle '
            . $bootstrap5OffcanvasPlacement . ' offcanvas')
        ->begin() : '';

$navBar = NavBar::widget()
//->addClass('navbar bg-body-tertiary')
->brandImage($logoPath)
->brandImageAttributes(
    ['margin' => $companyLogoMargin, 'width' => $companyLogoWidth,
     'height' => $companyLogoHeight],
)
->brandText(str_repeat('&nbsp;', 7) . $brandLabel)
->brandUrl($urlGenerator->generate('invoice/index'))
->container(false)
->containerAttributes([])
->addCssStyle([
    'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
    'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
])
->id('navbar');

// Bootstrap's own .sticky-top utility (position: sticky; top: 0;
// z-index: 1020) -- Settings > Bootstrap5 > Layout Invoice Navbar
// Sticky, off by default so existing installs keep today's behaviour
// until an admin opts in. Sits comfortably below Offcanvas's own
// backdrop/panel z-index (1040+), so no stacking conflict when both
// are enabled together.
//
// bg-body-tertiary alongside it: the navbar has no background class at
// all otherwise (see the commented-out addClass() just above), so with
// sticky-top applied, page content visibly scrolls up underneath a
// transparent bar instead of being covered by it -- confirmed live
// 2026-09-04. Only added when sticky is actually on, since a
// non-sticky transparent navbar was never reported as a problem.
if ($bootstrap5LayoutInvoiceNavbarSticky) {
    $navBar = $navBar->addClass('sticky-top', 'bg-body-tertiary');
}

echo $navBar->begin();

// Logout. A social login holds the provider's account id, so show the
// provider's icon instead of the login.
$providerIcon = DisplayLogin::providerIcon($userLogin);
$logoutLabel = $providerIcon === null
    ? Html::encode($t->translate('menu.logout', ['login' => $userLogin]))
    : $providerIcon . ' ' . Html::encode($t->translate('logout'));
echo  new Form()
->post($urlGenerator->generate('auth/logout'))
->csrf($csrf)
->open()
. Button::submit(
    new I()->addClass('bi bi-box-arrow-right me-1')->render()
    . $logoutLabel,
)->encode(false)
->addClass('btn btn-outline-danger')
->addStyle('font-size: '
                . $bootstrap5LayoutInvoiceNavbarFontSize
                . 'px; padding: '
                . ((int) $bootstrap5LayoutInvoiceNavbarFontSize * 0.15)
                . 'px '
                . ((int) $bootstrap5LayoutInvoiceNavbarFontSize * 0.4) . 'px;')
.  new Form()->close();

// Page-size variables — rendered in the Settings dropdown as a button group
$pageSizeUrlTemplate = '';
$currentPageSize = 10;
if (!$isGuest) {
    $pageSizeSetting = $s->withKey('default_list_limit');
    if ($pageSizeSetting !== null) {
        $pageSizeUrlTemplate = $urlGenerator->generate('setting/listlimit', [
            '_language' => $currentRoute->getArgument('_language') ?? 'en',
            'setting_id' => $pageSizeSetting->reqSettingId(),
            'limit' => '__SIZE__',
            'origin' => 'inv',
        ]);
        $currentPageSize = (int) ($s->getSetting('default_list_limit') ?: 10);
    }
}

$ifaq = 'invoice/faq';
$sel = 'selection';
$tpc = 'topic';

// Settings menu flyout groups -- see App\Widget\SubMenu and the "Settings"
// Dropdown further below. Grouping these (previously ~29 flat links) into
// 5 flyouts keeps the toggler itself short.
$subMenuCompany = [
    0 => [
        'items' => [
            $t->translate('setting.company') => ['company/index', []],
            $t->translate('setting.company.private') => ['companyprivate/index', []],
            $t->translate('setting.company.profile') => ['profile/index', []],
        ],
    ],
];
$subMenuEmail = [
    0 => [
        'items' => [
            $t->translate('email.template') => ['emailtemplate/index', []],
            $t->translate('email.from.dropdown') => ['from/index', []],
            $t->translate('email.log') => ['invsentlog/index', []],
        ],
    ],
];
$subMenuAccess = [
    0 => [
        'items' => [
            $t->translate('user.account') => ['userinv/index', []],
            $t->translate('password.change') => ['auth/change', []],
            $t->translate('user.api.list') => ['user/index', []],
            $t->translate('change.log') => ['changelog/index', []],
        ],
    ],
];
$subMenuMore = [
    0 => [
        'items' => [
            $t->translate('custom.fields') => ['customfield/index', []],
            $t->translate('group') => ['group/index', []],
            $t->translate('archive') => ['inv/archive', []],
            $t->translate('payment.method') => ['paymentmethod/index', []],
            $t->translate('tax.rate') => ['taxrate/index', []],
            $t->translate('contract') => ['contract/index', []],
            $t->translate('redirect.map') => ['redirect/map', []],
        ],
    ],
];

// "Display" flyout groups the list-limit/sticky-header/sticky-navbar
// preference controls with the remaining plain link (install-test-data; the
// Settings page itself is the first item of the gear menu) -- bespoke
// markup (not App\Widget\SubMenu::generate(),
// which only knows plain link lists) since these rows are interactive
// controls, not links. Content moved here unchanged from the old flat
// Settings list; only the wrapping toggle span + nested <ul> is new.
$displaySubmenu = '<span class="dropdown-item dropdown-submenu-toggle" tabindex="0"'
    . ' role="menuitem" aria-haspopup="true"'
    . ' style="font-size: ' . $bootstrap5LayoutInvoiceNavbarFontSize . 'px;'
    . ' font-family: ' . Html::encode($bootstrap5LayoutInvoiceNavbarFont) . ';">'
    . Html::encode($t->translate('view'))
    . (new I())->addClass('bi bi-chevron-right submenu-caret')->render()
    . '</span>'
    . '<ul class="dropdown-menu dropdown-menu-submenu">'
    . '<li><h6 class="dropdown-header"'
    . ' style="font-size:' . $bootstrap5LayoutInvoiceNavbarFontSize . 'px;"'
    . ' data-bs-toggle="tooltip" data-bs-placement="right"'
    . ' title="' . Html::encode($t->translate('default.list.limit.hint')) . '">'
    . (new I())->addClass('bi bi-list-ol')->render()
    . ' ' . Html::encode($t->translate('default.list.limit'))
    . '</h6></li>'
    . '<li><div class="px-3 py-1">'
    . '<div id="page-size-btn-group" class="btn-group btn-group-sm" role="group" aria-label="'
    . Html::encode($t->translate('default.list.limit')) . '">'
    . implode('', array_map(
        static fn(int $size): string =>
            '<a hx-get="' . Html::encode(str_replace('__SIZE__', (string) $size, $pageSizeUrlTemplate)) . '"'
            . ' hx-swap="none"'
            . ' href="' . Html::encode(str_replace('__SIZE__', (string) $size, $pageSizeUrlTemplate)) . '"'
            . ' class="btn btn-outline-secondary' . ($size === $currentPageSize ? ' active' : '') . '">'
            . $size . '</a>',
        [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 25, 50, 100, 200]
    ))
    . '</div></div></li>'
    // One shared setting for every grid (Invoice/Quote/SalesOrder/Product),
    // not its own field per grid in Settings > Invoices -- see
    // SettingToggleController::gridStickyHeader()'s own docblock. hx-get +
    // hx-swap="none" persists it in the background, same as the page-size
    // picker just above -- but unlike that picker, the checkbox's own
    // native click isn't itself the visible effect here: the actual sticky
    // behaviour is baked into this page's already-rendered HTML, so
    // initHtmxHooks() (src/typescript/htmx-hooks.ts) forces a full reload
    // once the save succeeds, the same fix and reasoning as the
    // navbar-sticky-toggle checkbox below.
    . '<li><h6 class="dropdown-header"'
    . ' style="font-size:' . $bootstrap5LayoutInvoiceNavbarFontSize . 'px;"'
    . ' data-bs-toggle="tooltip" data-bs-placement="right"'
    . ' title="' . Html::encode($t->translate('grid.sticky.header.hint')) . '">'
    . (new I())->addClass('bi bi-pin-angle')->render()
    . ' ' . Html::encode($t->translate('grid.sticky.header'))
    . '</h6></li>'
    . '<li><div class="px-3 py-1">'
    . '<div class="form-check form-switch">'
    . '<input type="checkbox" class="form-check-input" role="switch"'
    . ' id="grid-sticky-header-toggle"'
    // LooseEqualityComparison
    . ' aria-checked="'
        . ($s->getSetting('grid_sticky_header') === '1' ? 'true' : 'false') . '"'
    . ' hx-get="' . Html::encode($urlGenerator->generate('setting/gridStickyHeader', ['origin' => 'inv'])) . '"'
    . ' hx-swap="none"'
    // LooseEqualityComparison
    . ($s->getSetting('grid_sticky_header') === '1' ? ' checked' : '')
    . '></div></div></li>'
    // Pulled out of Settings > Bootstrap5 (see
    // SettingToggleController::navbarSticky()'s own docblock) and placed
    // adjacent to the grid-header toggle just above -- same shared
    // immediate-save UX, same underlying setting key LayoutViewInjection
    // already reads into $bootstrap5LayoutInvoiceNavbarSticky further up
    // this file.
    . '<li><h6 class="dropdown-header"'
    . ' style="font-size:' . $bootstrap5LayoutInvoiceNavbarFontSize . 'px;"'
    . ' data-bs-toggle="tooltip" data-bs-placement="right"'
    . ' title="' . Html::encode($t->translate('bootstrap5.layout.invoice.navbar.sticky.hint')) . '">'
    . (new I())->addClass('bi bi-pin-angle')->render()
    . ' ' . Html::encode($t->translate('bootstrap5.layout.invoice.navbar.sticky'))
    . '</h6></li>'
    . '<li><div class="px-3 py-1">'
    . '<div class="form-check form-switch">'
    . '<input type="checkbox" class="form-check-input" role="switch"'
    . ' id="navbar-sticky-toggle"'
    . ' aria-checked="' . ($bootstrap5LayoutInvoiceNavbarSticky ? 'true' : 'false') . '"'
    . ' hx-get="' . Html::encode($urlGenerator->generate('setting/navbarSticky', ['origin' => 'inv'])) . '"'
    . ' hx-swap="none"'
    . ($bootstrap5LayoutInvoiceNavbarSticky ? ' checked' : '')
    . '></div></div></li>'
    . '<li><hr class="dropdown-divider"></li>'
    . '<li><a class="dropdown-item'
    // LooseEqualityComparison
    . (($s->getSetting('install_test_data') === '1'
        && $s->getSetting('use_test_data') === '1') ? ' active' : '')
    // LooseEqualityComparison
    . '" ' . (($s->getSetting('install_test_data') === '1'
        && $s->getSetting('use_test_data') === '1') ? 'aria-current="true" ' : '')
    . 'href="'
    . Html::encode(
        // LooseEqualityComparison
        ($s->getSetting('install_test_data') === '1'
            && $s->getSetting('use_test_data') === '1')
            ? $urlGenerator->generate('invoice/index')
            : $urlGenerator->generate('setting/tabIndex')
    ) . '"'
    . ' style="font-size: ' . $bootstrap5LayoutInvoiceNavbarFontSize . 'px;'
    . ' font-family: ' . Html::encode($bootstrap5LayoutInvoiceNavbarFont) . ';">'
    . Html::encode($t->translate(
        // LooseEqualityComparison
        ($s->getSetting('install_test_data') === '1'
            && $s->getSetting('use_test_data') === '1')
            ? 'install.test.data' : 'install.test.data.goto.tab.index'
    ))
    . '</a></li>'
    . '</ul>';

// Debug mode adds several long, unwrapped diagnostic lines (e.g. "Testing
// Only: Delete all invoices..." in Settings, or the opcache.* lines in
// Performance) that stretch the whole .dropdown-menu much wider than its
// normal ~10rem -- a flyout anchored to that menu's right edge then lands
// far past where the triggering row visually is. Exiting to the left
// instead (see .dropdown-submenu-start in components.css) keeps it next
// to the row that opened it. Normal (non-debug) users never see this: the
// menu stays its usual narrow width, where opening right already reads
// naturally.
$flyoutLiClass = 'dropdown-submenu' . ($debugMode ? ' dropdown-submenu-start' : '');

$currentPath = $currentRoute->getUri()?->getPath();
if ((null !== $currentPath) && !$isGuest) {
    // nav items available in debugMode
    if ($debugMode) {
        echo Nav::widget()
        ->class('nav')
        ->addAttributes(['style' => 'background-color: #ffcccb'])
        ->items(
            Dropdown::widget()
            ->togglerVariant(ButtonVariant::INFO)
            ->togglerContent('📋')
            ->togglerSize(ButtonSize::LARGE)
            ->addCssStyle([
                'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
                'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
            ])
            ->items(
                // Vat exists? Show red or green background
                DropdownItem::text($t->translate('vat'), $itemFontArray +
                    ['style' => $vat ? 'color: black; background-color: #ffcccb' :
                        'color: black; background-color: #90EE90']),
                // Debug Mode
                DropdownItem::text($t->translate('debug'), $itemFontArray),
                // Locale
                DropdownItem::text($t->translate('region')
                    . ' ➡️ ' . ($splitterRegion ?: 'unknown'), $itemFontArray),
                // cldr
                DropdownItem::text('cldr ➡️ ' . ($splitterLanguage ?: 'unknown'),
                    $itemFontArray),
                // File Location
                DropdownItem::text('File Location ➡️ '
                    . $s->debugModeFileLocation(0), $itemFontArray),
            ),
            // FAQ's
            Dropdown::widget()
            ->addTogglerCssStyle([
                'color' => 'cornflowerblue',
                'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
                'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
            ])
            ->togglerVariant(ButtonVariant::INFO)
            ->togglerContent($t->translate('faq'))
            ->togglerSize(ButtonSize::LARGE)
            ->items(
                DropdownItem::link('Console Commands',
                    $urlGenerator->generate($ifaq,
                        [$tpc => 'consolecommands', $sel => '']),
                        itemAttributes: $itemFontArray),
                DropdownItem::link($t->translate('faq.taxpoint'),
                    $urlGenerator->generate($ifaq,
                        [$tpc => 'tp', $sel => '']),
                        itemAttributes: $itemFontArray),
                DropdownItem::link('Filter Combining',
                    $urlGenerator->generate($ifaq,
                        [$tpc => 'filter_combining', $sel => '']),
                        itemAttributes: $itemFontArray),
                DropdownItem::link($t->translate('faq.shared.hosting'),
                    $urlGenerator->generate($ifaq,
                        [$tpc => 'shared', $sel => '']),
                        itemAttributes: $itemFontArray),
                DropdownItem::link($t->translate('faq.wsl.to.alpine'),
                    $urlGenerator->generate($ifaq,
                        [$tpc => 'wsl_to_alpine', $sel => '']),
                        itemAttributes: $itemFontArray),
                DropdownItem::link($t->translate('faq.payment.provider'),
                    $urlGenerator->generate($ifaq,
                        [$tpc => 'paymentprovider', $sel => '']),
                        itemAttributes: $itemFontArray),
                DropdownItem::link('JavaScript Analysis',
                    $urlGenerator->generate($ifaq,
                        [$tpc => 'javascript_analysis', $sel => '']),
                        itemAttributes: $itemFontArray),
                DropdownItem::link('Codeception Selectors Checklist',
                    $urlGenerator->generate($ifaq,
                        [$tpc => 'codeception_selectors_checklist', $sel => '']),
                        itemAttributes: $itemFontArray),
                DropdownItem::link($t->translate('faq.oauth2'),
                    $urlGenerator->generate($ifaq,
                        [$tpc => 'oauth2', $sel => '']),
                        itemAttributes: $itemFontArray),
                DropdownItem::link($t->translate('faq.ai.callback.session'),
                    $urlGenerator->generate($ifaq,
                        [$tpc => 'ai_callback_session', $sel => '']),
                        itemAttributes: $itemFontArray),
                DropdownItem::link($t->translate('faq.homecare.auto.invoice'),
                    $urlGenerator->generate($ifaq,
                        [$tpc => 'homecare_auto_invoice', $sel => '']),
                        itemAttributes: $itemFontArray),
            ),
            // E-Invoicing
            Dropdown::widget()
            ->visible(!$windowCleaning)
            ->attributes(['class' => 'inv-warn'])
            ->togglerVariant(ButtonVariant::INFO)
            ->togglerContent( new Img()
                         ->width((int) $bootstrap5LayoutInvoiceNavbarFontSize * 2)
                         ->height((int) $bootstrap5LayoutInvoiceNavbarFontSize * 1)
                         ->src('/site/e-invoice-emoji.png'))
            ->togglerSize(ButtonSize::SMALL)
            ->items(
                DropdownItem::link('European Invoicing',
                    'https://ec.europa.eu/digital-building-blocks/'
                    . 'wikis/display/'
                    . 'DIGITAL/Compliance+with+eInvoicing+standard',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('European Digital Testing',
                    'https://ec.europa.eu/digital-building-blocks/'
                    . 'wikis/display/DIGITAL/'
                    . 'eInvoicing+Conformance+Testing',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('What does a Peppol ID look like?',
                    'https://ecosio.com/en/blog/how-peppol-ids-work/',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('Peppol Accounting Requirements',
                    'https://docs.peppol.eu/poacc/billing/3.0/bis/#accountingreq',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('➡️ Peppol Billing 3.0 - Syntax',
                    'https://docs.peppol.eu/poacc/billing/3.0/syntax/ubl-invoice/',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('➡️ Peppol Billing 3.0 - Tree',
                    'https://docs.peppol.eu/poacc/billing/3.0/'
                    . 'syntax/ubl-invoice/tree/',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('Universal Business Language 2.1 (UBL)',
                    'https://www.datypic.com/sc/ubl21/ss.html',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('StoreCove Documentation',
                    'https://www.storecove.com/docs',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('Peppol Company Search',
                    'https://directory.peppol.eu/public',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('ISO 3 letter currency codes - 4217 alpha-3',
                    'https://www.iso.org/iso-4217-currency-codes.html',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('Xml Example 2.1',
                    'https://docs.peppol.eu/poacc/billing/3.0/syntax/ubl-invoice/',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link(content: 'Xml Example 3.0', url:
                    'https://github.com/OpenPEPPOL/peppol-bis-invoice-3/blob/master/'
                    . 'rules/examples/base-example.xml',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('Ecosio Xml Validator',
                    'https://ecosio.com/en/peppol-and-xml-document-validator/',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('Xml CodeLists',
                    'https://github.com/OpenPEPPOL/peppol-bis-invoice-3/'
                    . 'tree/master/structure/codelist',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('Convert XML to PHP Array Online',
                    'https://wtools.io/convert-xml-to-php-array',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('Writing XML using Sabre',
                    'https://sabre.io/xml/writing/',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::link('Scotland - e-invoice Template - Lessons Learned',
                    'https://www.gov.scot/publications/einvoicing-guide/documents/',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
                DropdownItem::divider(),
                DropdownItem::link('Understanding Same Site Cookies',
                    'https://andrewlock.net/understanding-samesite-cookies/'
                    . '#:~:text=SameSite%3DLax%20cookies%20are%20not,Lax'
                    . '%20(or%20Strict%20)%20cookies',
                    itemAttributes: $itemFontArray + ['target' => '_blank']),
            ),
            // Generator
            Dropdown::widget()
            ->attributes(['class' => 'inv-warn'])
            ->addTogglerCssStyle([
                'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
                'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
                'color' => '#ffc107',
            ])
            ->togglerVariant(ButtonVariant::INFO)
            ->togglerContent($t->translate('generator'))
            ->togglerSize(ButtonSize::LARGE)
            ->items(
                DropdownItem::link(
                    $t->translate('generator'),
                    $urlGenerator->generate('generator/index'),
                    false,
                    itemAttributes: $itemFontArray,
                ),
                DropdownItem::link(
                    $t->translate('generator.relations'),
                    $urlGenerator->generate('generatorrelation/index'),
                    false,
                    itemAttributes: $itemFontArray,
                ),
                DropdownItem::link(
                    $t->translate('generator.add'),
                    $urlGenerator->generate('generator/add'),
                    false,
                    itemAttributes: $itemFontArray,
                ),
                DropdownItem::link(
                    $t->translate('generator.relations.add'),
                    $urlGenerator->generate('generatorrelation/add'),
                    false,
                    itemAttributes: $itemFontArray,
                ),
                DropdownItem::link(
                    $t->translate('development.schema'),
                    $urlGenerator->generate('generator/quickViewSchema'),
                    false,
                    itemAttributes: $itemFontArray,
                ),
                // Using the saved locale dropdown setting under Settings
                // ... Views ... Google Translate, translate one of the three
                // files located in
                // ..resources/views/generator/templates_protected
                // Your Json file must be located in src/Invoice/
                // google_translate_unique folder
                // Get your downloaded Json file from
                DropdownItem::link(
                    $t->translate('generator.google.translate.app'),
                    $urlGenerator->generate('generator/googleTranslateLang',
                        ['type' => 'app']),
                    false,
                    itemAttributes: $itemFontArray +
                    ['data-bs-toggle'    => 'popover',
                     'data-bs-trigger'   => 'hover focus',
                     'data-bs-placement' => 'right',
                     'data-bs-html'      => 'true',
                     'data-bs-title'     => $s->tooltipWhere('google_translate_json_filename'),
                     'data-bs-content'   => $s->tooltipWhy('google_translate_json_filename'),
                     'data-popover-steps'=> 'true',
                     'hidden'            => !$debugMode],
                ),
                DropdownItem::link(
                    $t->translate('generator.google.translate.diff'),
                    $urlGenerator->generate('generator/googleTranslateLang',
                        ['type' => 'diff']),
                    false,
                    itemAttributes: $itemFontArray +
                    ['data-bs-toggle'    => 'popover',
                     'data-bs-trigger'   => 'hover focus',
                     'data-bs-placement' => 'right',
                     'data-bs-html'      => 'true',
                     'data-bs-title'     => $s->tooltipWhere('google_translate_diff'),
                     'data-bs-content'   => $s->tooltipWhy('google_translate_diff'),
                     'data-popover-steps'=> 'true',
                     'hidden'            => !$debugMode],
                ),
                DropdownItem::link(
                    $t->translate('generator.google.translate.info'),
                    $urlGenerator->generate('generator/googleTranslateInfo'),
                    false,
                    itemAttributes: $itemFontArray +
                    ['data-bs-toggle' => 'tooltip',
                        'title' => 'Translate resources/views/invoice/info/en/'
                        . 'invoice.php',
                            'hidden' => !$debugMode],
                ),
                // One sweep: diffs every locale's own
                // resources/messages/{locale}/app.php against en/app.php,
                // translates only the missing keys, merges + sorts +
                // writes each file back in place. No output_overwrite
                // copy/merge step, no google_translate_locale setting --
                // every locale folder's own name is the target language.
                DropdownItem::link(
                    $t->translate('generator.google.translate.all.locales'),
                    $urlGenerator->generate('generator/googleTranslateAllLocalesDiff'),
                    false,
                    itemAttributes: $itemFontArray +
                    ['data-bs-toggle' => 'tooltip',
                        'title' => 'Diff + translate + merge + sort every '
                        . 'locale\'s app.php against en/app.php in one sweep.',
                            'hidden' => !$debugMode],
                ),
                DropdownItem::link(
                    $t->translate('test.reset.setting'),
                    $urlGenerator->generate('invoice/settingReset'),
                    false,
                    itemAttributes: $itemFontArray +
                    ['data-bs-toggle' => 'tooltip',
                        'title' => $t->translate('test.reset.setting.tooltip'),
                            'hidden' => !$debugMode],
                ),
                DropdownItem::link(
                    $t->translate('test.reset'),
                    $urlGenerator->generate('invoice/testDataReset'),
                    false,
                    itemAttributes: $itemFontArray +
                    ['data-bs-toggle' => 'tooltip',
                        'title' => $t->translate('test.reset.tooltip'),
                            'hidden' => !$debugMode],
                ),
                DropdownItem::link(
                    $t->translate('test.remove'),
                    $urlGenerator->generate('invoice/testDataRemove'),
                    false,
                    itemAttributes: $itemFontArray +
                    ['data-bs-toggle' => 'tooltip',
                        'title' => $t->translate('test.remove.tooltip'),
                            'hidden' => !$debugMode],
                ),
                // Drops and rebuilds the entire Inv/Quote/SalesOrder tree --
                // debug mode + EDIT_INV + DB password gated. See
                // InvoiceController::resetQuoteSalesOrderInvConfirm() and
                // project_sales_order_amount_so_id_column_incident memory.
                DropdownItem::link(
                    '⚠️ ' . $t->translate('debug.reset.tree.menu'),
                    $urlGenerator->generate('invoice/resetQuoteSalesOrderInvConfirm'),
                    false,
                    itemAttributes: $itemFontArray +
                    ['data-bs-toggle' => 'tooltip',
                        'title' => $t->translate('debug.reset.tree.warning'),
                        'style' => 'background-color: #ffcccb',
                            'hidden' => !$debugMode],
                ),
            ),
            // Performance
            Dropdown::widget()
            ->addAttributes([
                'class' => $read_write ? 'inv-warn' : 'inv-ok',
                'data-bs-toggle' => 'tooltip',
                'title' => $read_write ? $t->translate(
                                                'performance.label.switch.on')
                                       : $t->translate(
                                               'performance.label.switch.off'),
                'hidden' => !$debugMode,
            ])
            ->addTogglerCssStyle([
                'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
                'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
                'color' => '#20c997',
            ])
            ->togglerVariant(ButtonVariant::INFO)
            ->togglerContent($t->translate('performance'))
            ->togglerSize(ButtonSize::LARGE)
            ->items(
                DropdownItem::text(
                    $t->translate('platform.xdebug')
                        . ' ' . $xdebug,
                        [
                            'data-bs-toggle' => 'tooltip',
                            'title' => 'Via Wampserver Menu: Icon..Php 8.1.8'
                            . '-->Php extensions-->xdebug 3.1.5(click)'
                            . '-->Allow php command prompt to restart automatically'
                            . '-->(click)Restart All Services'
                            . '-->No typing in or editing of a php.ini file!!'
                        ],
                    itemAttributes: $itemFontArray,
                ),
                DropdownItem::text(
                    '...config/common/params.php SyncTable currently'
                    . ' not commented out'
                    . ' and PhpFileSchemaProvider::MODE_READ_AND_WRITE...fast....'
                    . 'MODE_WRITE_ONLY...slower',
                    itemAttributes: $itemFontArray),
                DropdownItem::divider(),
                DropdownItem::text(
                    'Non-CLI/Non-FCGI: Manually Edit'
                    . ' c:\wamp64\bin\apache\apache{version}\bin'
                    . ' php.ini then '
                    . '... Wampserver Icon ... Restart All Services',
                    itemAttributes: $itemFontArray),
                DropdownItem::text(
                    'php.ini (line 425): max_execution_time (pref 400) = '
                    . (ini_get('max_execution_time') ?: 'unknown')
                    // LooseEqualityComparison
                    . ((ini_get('max_execution_time')  === '400' ?
                    '✅' : '❌')), itemAttributes: $itemFontArray),
                DropdownItem::text(
                    'php.ini: (line 1788): opcache.jit (pref see nothing) = '
                    . ((string) ini_get('opcache.jit') ?: 'unknown')
                    // LooseEqualityComparison
                    . (((string) ini_get('opcache.jit')  === '' ?
                    '✅' : '❌')), itemAttributes: $itemFontArray),
                DropdownItem::text(
                    'php.ini: (line 1791): opcache.enable (pref 1) = '
                    . ((string) ini_get('opcache.enable') ?: 'unknown')
                    // LooseEqualityComparison
                    . (((string) ini_get('opcache.enable')  === '1' ?
                    '✅' : '❌')), itemAttributes: $itemFontArray),
                DropdownItem::text(
                    'php.ini (line 1794): opcache.enable_cli (pref 1) = '
                    . ((string) ini_get('opcache.enable_cli') ?: 'unknown')
                    // LooseEqualityComparison
                    . (((string) ini_get('opcache.enable_cli') === '1' ?
                    '✅' : '❌')), itemAttributes: $itemFontArray),
                DropdownItem::text(
                    'php.ini (line 1797): opcache.memory_consumption (pref 128) = '
                    . ((string) ini_get('opcache.memory_consumption') ?:
                            'unknown')
                    . (((string) ini_get('opcache.memory_consumption')
                            === '128' ? // LooseEqualityComparison
                    '✅' : '❌')), itemAttributes: $itemFontArray +
                    ['data-bs-toggle' => 'tooltip',
                            'title' =>
                    'e.g. change manually in '
                    . 'C:\wamp64\bin\php\php8.1.13\phpForApache.ini'
                    . ' and restart all services.']),
                DropdownItem::text(
                    'php.ini (line 1800): opcache.interned_strings_buffer'
                    . ' (pref 16, as in docker/dev and docker/prod; it must stay'
                    . ' well below opcache.memory_consumption or Apache will'
                    . ' not start) = '
                    . ((string) ini_get('opcache.interned_strings_buffer')
                            ?: 'unknown')
                    . (((string) ini_get('opcache.interned_strings_buffer')
                            === '16' ? '✅' : '❌')), // LooseEqualityComparison
                    itemAttributes: $itemFontArray),
                DropdownItem::text(
                    'php.ini (line 1804): opcache.max_accelerated_files'
                    . ' (pref 10000) = '
                    . ((string) ini_get('opcache.max_accelerated_files')
                    ?: 'unknown')
                    . (((string) ini_get('opcache.max_accelerated_files')
                            === '10000' ? '✅' : '❌')), // LooseEqualityComparison
                    itemAttributes: $itemFontArray),
                DropdownItem::text(
                    'php.ini: (line 1818): opcache.validate_timestamps'
                    . ' (pref 0 for production'
                    . ' and 1 for development i.e. files checked on change) = '
                    . ((string) ini_get('opcache.validate_timestamps')
                        === '1' ? '1' : 'unknown') // LooseEqualityComparison
                    . (((string) ini_get('opcache.validate_timestamps')
                        === '1' ? '✅' : '❌')), // LooseEqualityComparison
                    itemAttributes: $itemFontArray),
                DropdownItem::text(
                    'php.ini: (line 1822): opcache.revalidate_freq'
                    . ' (production: check'
                    . ' for changes every 60 sec, development:'
                    . ' 0 immediate updates) = '
                    . ((string) ini_get('opcache.revalidate_freq')
                            === '0' ? '0' : 'unknown') // LooseEqualityComparison
                    . (((string) ini_get('opcache.revalidate_freq')
                            === '0' ? '✅' : '❌')), // LooseEqualityComparison
                        itemAttributes: $itemFontArray),
                DropdownItem::divider(),
                    // https://tideways.com/profiler/blog/
                    // fine-tune-your-opcache-configuration-to
                    // -avoid-caching-suprises
                DropdownItem::text(PerformanceMetrics::opCacheHealthCheck(),
                        itemAttributes: $itemFontArray),
                DropdownItem::divider(),
                DropdownItem::link('Downloaded and loaded php extension for APCu '
                    . (extension_loaded('apcu') ? '✅' : '❌'),
                    'https://pecl.php.net/package/APCu/5.1.28/windows',
                        itemAttributes: $itemFontArray),
                DropdownItem::divider(),
                DropdownItem::text(
                    'Left Click Wampserver Icon... Php ... Php Settings'
                    . ' ... Memory Limit',
                    itemAttributes: $itemFontArray),
                DropdownItem::text(
                    'php.ini (line 451): memory_limit (pref 1024 M) = '
                    . (ini_get('memory_limit') ?: 'unknown')
                    // LooseEqualityComparison
                    . ((ini_get('memory_limit') === '1024M' ? '✅' : '❌')),
                    itemAttributes: $itemFontArray),
                DropdownItem::divider(),
                DropdownItem::text(
                    '.env: BUILD_DATABASE= (pref see nothing) = '
                    . ($buildDatabase ?
                    'You have built the database using'
                    . ' BUILD_DATABASE=true, now assign the '
                    . ' environment varirable to nothing i.e. BUILD_DATABASE=' :
                        '✅'),
                    itemAttributes: $itemFontArray),
                DropdownItem::text(
                    'config.params: yiisoft/yii-debug: enabled ,'
                    . ' disable for improved performance',
                    itemAttributes: $itemFontArray),
                DropdownItem::text(
                    'config.params: yiisoft/yii-debug-api: enabled,'
                    . ' disable for improved performance',
                    itemAttributes: $itemFontArray),
            ),
            // Platform
            Dropdown::widget()
            ->addAttributes([
                'hidden' => !$debugMode,
            ])
            ->addTogglerCssStyle([
                'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
                'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
                'color' => '#adb5bd',
            ])
            ->togglerVariant(ButtonVariant::INFO)
            ->togglerContent($t->translate('platform'))
            ->togglerSize(ButtonSize::LARGE)
            ->items(
                DropdownItem::text('WAMP'),
                DropdownItem::text(
                    $t->translate('platform.editor')
                    . ': Apache Netbeans IDE 28 64 bit',
                    itemAttributes: $itemFontArray),
                DropdownItem::text($t->translate('platform.server')
                    . ': Wampserver 3.4.0 64 bit',
                    itemAttributes: $itemFontArray),
                DropdownItem::text('Apache: 2.4.65 64 bit',
                    itemAttributes: $itemFontArray),
                DropdownItem::text($t->translate('platform.mySqlVersion')
                    . ': 9.1.0 ',
                    itemAttributes: $itemFontArray),
                DropdownItem::text($t->translate('platform.windowsVersion')
                    . ': Windows 11 Pro Edition',
                    itemAttributes: $itemFontArray),
                DropdownItem::text($t->translate('platform.PhpVersion')
                    . ' ' . PHP_VERSION,
                    itemAttributes: $itemFontArray),
                DropdownItem::link($t->translate('platform.PhpSupport'),
                    'https://php.net/supported-versions',
                    itemAttributes: $itemFontArray),
                DropdownItem::link($t->translate('Psalm\'s Daniil Gentilli\'s Blog'),
                    'https://blog.daniil.it/',
                    itemAttributes: $itemFontArray),
                DropdownItem::link($t->translate('platform.update'),
                    'https://wampserver.aviatechno.net/',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('Testing temporary signup emails',
                    'https://guerrillamail.com/',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('Email forwarding instead of a mailserver',
                    'https://improvmx.com/',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('Packages Microsoft Com',
                    'https://packages.microsoft.com/',
                    itemAttributes: $itemFontArray),
                DropdownItem::link(
                    'Microsoft Typescript-Go Development Site for Typescript'
                    . ' Version 7 (10x faster):'
                    . ' Superceding Typescript 5.95',
                    'https://github.com/microsoft/typescript-go',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('SonarLint4NetbeansPlugin',
                    'https://plugins.netbeans.apache.org/catalogue/?id=21',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('Eclipse IDE for Php',
                    'https://www.eclipse.org/downloads/',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('Windows Installer Netbeans 28',
                    'https://installers.friendsofapachenetbeans.org/',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('Bootstrap 5 Icons with Filter',
                    'https://icons.getbootstrap.com/',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('BootstrapBrain Free Wavelight Template',
                    'https://bootstrapbrain.com/template/'
                    . 'free-bootstrap-5-multipurpose-one-page-template-wave/',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('Html to Markdown',
                    'https://convertsimple.com/convert-html-to-markdown/',
                    itemAttributes: $itemFontArray),
                DropdownItem::divider(),
                DropdownItem::link('HMRC Developer Hub',
                    'https://developer.service.hmrc.gov.uk/developer/login',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('E-Invoicing UK Compulsory from April 2029',
                    'https://www.gov.uk/government/consultations/'
                    . 'promoting-electronic-invoicing-across-uk-businesses'
                    . '-and-the-public-sector/'
                    . 'outcome/promoting-electronic-invoicing'
                    . '-across-uk-businesses-and-the'
                    . '-public-sector-consultation-response',
                    itemAttributes: $itemFontArray),
                DropdownItem::divider(),
                DropdownItem::link('Cycle/orm HasOne Relation: Using the'
                    . ' outerKey explicitly to avoid auto inserted'
                    . ' CamelCase Foreign Keys',
                    'https://cycle-orm.dev/docs/relation-has-one/'
                    . 'current/en#differences-from-belongsto',
                    itemAttributes: $itemFontArray),
                DropdownItem::divider(),
                DropdownItem::link('German, and Swiss Law Amendments now'
                    . ' prioritize Opensource in Public Sector',
                    'https://interoperable-europe.ec.europa.eu/collection/'
                    . 'open-source-observatory-osor/'
                    . 'news/'
                    . 'germanys-ozg-20-favors-open-source-solutions',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('StoreCove Whitepapers',
                    'https://www.storecove.com/us/en/whitepapers',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('Jsonld  Playground for flattening Jsonld files',
                    'https://json-ld.org/playground/',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('Converting flattened file to php array',
                    'https://wtools.io/convert-json-to-php-array',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('Using ngrok and Wampserver VirtualHosts',
                    'https://ngrok.com/docs/using-ngrok-with/virtualHosts/',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('Using ngrok and webhook testing',
                    'https://ngrok.com/use-cases/webhook-testing',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('Google Oauth2 Playground',
                    'https://developers.google.com/oauthplayground',
                    itemAttributes: $itemFontArray),
                DropdownItem::link('Google Oauth2 Web Application',
                    'https://console.cloud.google.com/apis/credentials/oauthclient',
                    itemAttributes: $itemFontArray),
            ),
            // Php Watch
            Dropdown::widget()
            ->addAttributes([
                'class' => 'inv-php-menu',
                'hidden' => !$debugMode,
            ])
            ->addTogglerCssStyle([
                'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
                'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
            ])
            ->togglerVariant(ButtonVariant::INFO)
            ->togglerContent('🐘')
            ->togglerSize(ButtonSize::LARGE)
            ->items(
                DropdownItem::link('8.3',
                    'https://php.watch/versions/8.3',
                    $debugMode, false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
                DropdownItem::link('8.4',
                    'https://php.watch/versions/8.4',
                    $debugMode, false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
                DropdownItem::link('8.5',
                    'https://php.watch/versions/8.5',
                    $debugMode, false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
                DropdownItem::link('8.6',
                    'https://php.watch/versions/8.6',
                    $debugMode, false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
            ),
            // Emojipedia.org
            Dropdown::widget()
            ->addAttributes([
                'class' => 'inv-emoji-menu',
                'hidden' => !$debugMode,
            ])
            ->addTogglerCssStyle([
                'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
                'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
            ])
            ->togglerVariant(ButtonVariant::INFO)
            ->togglerContent('😀')
            ->togglerSize(ButtonSize::LARGE)
            ->items(
                DropdownItem::link('✅',
                    'https://emojipedia.org/check-mark-button',
                    $debugMode,
                    false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
                DropdownItem::link('➕',
                    'https://emojipedia.org/plus', $debugMode,
                    false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
                DropdownItem::link('❌',
                    'https://emojipedia.org/cross-mark', $debugMode,
                    false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
                DropdownItem::link('🛈',
                    'https://emojipedia.org/'
                    . 'circled-information-source', $debugMode,
                    false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
                DropdownItem::link('⬅',
                    'https://emojipedia.org/left-arrow', $debugMode,
                    false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
                DropdownItem::link('➡',
                    'https://emojipedia.org/right-arrow', $debugMode,
                    false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
                DropdownItem::link('↔️',
                    'https://emojipedia.org/left-right-arrow', $debugMode,
                    false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
                DropdownItem::link('🖉',
                    'https://emojipedia.org/lower-left-pencil', $debugMode,
                    false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
                DropdownItem::link('🔘',
                    'https://emojipedia.org/radio-button', $debugMode,
                    false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
                DropdownItem::link('☑️',
                    'https://emojipedia.org/check-box-with-check', $debugMode,
                    false, itemAttributes: $itemFontArray +
                        ['style' => 'background-color: #ffcccb']),
                DropdownItem::link('🐘',
                    'https://emojipedia.org/elephant', $debugMode,
                    false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
                DropdownItem::link('⚙️',
                    'https://emojipedia.org/gear', $debugMode,
                    false, itemAttributes: $itemFontArray +
                    ['style' => 'background-color: #ffcccb']),
            ),
        );
    }

    // Quote and Sales Order are left out of a window-cleaning install; their
    // place in the menu links to the Business type field that brings them back.
    $businessTypeLink = static function (string $icon, string $label) use (
        $urlGenerator, $t, $isGuest, $windowCleaning,
        $bootstrap5LayoutInvoiceNavbarFont,
        $bootstrap5LayoutInvoiceNavbarFontSize,
    ): NavLink {
        return NavLink::to(
            new I()->addClass($icon) . ' ' . $label,
            $urlGenerator->generate(
                'setting/tabIndex',
                [],
                ['active' => 'general'],
                \App\Invoice\Enum\BusinessType::FIELD_ID,
            ),
            false,
            $isGuest,
            false,
            [],
            [
                'title' => $t->translate('business.type'),
                'style' => 'font-size:'
                    . $bootstrap5LayoutInvoiceNavbarFontSize . 'px;'
                    . 'font-family:' . $bootstrap5LayoutInvoiceNavbarFont . ';'
                    . 'color:#adb5bd;',
            ],
            $windowCleaning,
        );
    };

    echo Nav::widget()
    ->class('inv-nav')
    ->items(
        // Translate
        Dropdown::widget()
        ->addAttributes([
            'class' => 'inv-cornflower',
            'data-bs-toggle' => 'tooltip',
            'title' => $t->translate('language'),
            'url' => '#',
        ])
        ->addTogglerCssStyle([
                'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
                'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
                'color' => '#0dcaf0',
        ])
        ->togglerVariant(ButtonVariant::INFO)
        ->togglerContent($currentLocaleFlag . ' ' . new I()->class('bi bi-translate'))
        ->togglerSize(ButtonSize::LARGE)
        ->items(
// Related logic: config/web/params, src/ViewInjection/LayoutViewInjection
            $afZA, $arBH, $az, $beBY, $bs, $zhCN, $zhTW, $en,
            $fil, $fr, $gdGB, $haNG, $heIL, $igNG, $nl, $de,
            $id, $it, $ja, $pl, $ptBR,
            $ru, $sk, $sl, $es, $uk, $uz, $vi, $yoNG, $zuZA
        ),
        NavLink::to(
            //label
             new I()->class('bi bi-speedometer'),
            // url
            $urlGenerator->generate('invoice/dashboard'),
            // active
            false,
            // disabled
            $isGuest,
            // encodeLabel
            false,
            // attributes
            [],
            // url attributes -- deliberately no 'btn btn-lg' here: every
            // sibling in this nav row is a Dropdown toggler, which renders
            // as a plain .nav-link.dropdown-toggle with no button styling
            // (Yiisoft\Bootstrap5\Dropdown ignores togglerVariant()/
            // togglerSize() once nested inside Nav::widget()). Adding
            // .btn.btn-lg here gave this one item Bootstrap button
            // padding/border its neighbors don't have, throwing the whole
            // row out of vertical alignment ("not quite level").
            ['style' => 'font-size:' . $bootstrap5LayoutInvoiceNavbarFontSize . 'px;'
                . 'font-family:' . $bootstrap5LayoutInvoiceNavbarFont . ';'
                . 'color:#adb5bd;'],
            // visible
            true,
        ),
        // inv/calendar -- month grid of day-blocks, each linking a
        // (category_secondary, exact date) run into inv/index. Styled
        // identically to the dashboard NavLink just above (see its own
        // comment for why no 'btn btn-lg' here).
        NavLink::to(
            //label
             new I()->class('bi bi-calendar3'),
            // url
            $urlGenerator->generate('inv/calendar'),
            // active
            false,
            // disabled
            $isGuest,
            // encodeLabel
            false,
            // attributes
            [],
            // url attributes
            ['style' => 'font-size:' . $bootstrap5LayoutInvoiceNavbarFontSize . 'px;'
                . 'font-family:' . $bootstrap5LayoutInvoiceNavbarFont . ';'
                . 'color:#adb5bd;'],
            // visible
            true,
        ),
        // Settings -- grouped into flyout submenus (see App\Widget\SubMenu
        // and .dropdown-submenu in components.css) instead of one long flat
        // list, so the toggler only ever shows debug-only items (hidden for
        // normal users), 2 dividers, and 5 group togglers.
        Dropdown::widget()
        ->addTogglerCssStyle([
            'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
            'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
            'color' => '#adb5bd',
        ])
        ->togglerVariant(ButtonVariant::SECONDARY)
        ->togglerContent( new I()->addClass('bi bi-gear'))
        ->togglerSize(ButtonSize::LARGE)
        ->items(
            // The Settings page itself, first in the list and shown as an
            // emoji so it reads the same in every language. The title is the
            // translated word, for the tooltip and screen readers.
            DropdownItem::link('📑',
                $urlGenerator->generate('setting/tabIndex'),
                itemAttributes: $itemFontArray + [
                    'title' => $t->translate('view'),
                    'aria-label' => $t->translate('view'),
                ]),
            DropdownItem::link($t->translate('debug') . ': ' . $t->translate('view'),
                $urlGenerator->generate('setting/debugIndex'),
                    false, !$debugMode,
                        $itemFontArray + ['style' => 'background-color: #ffcccb; font-size: ' . $bootstrap5LayoutInvoiceNavbarFontSize . 'px;'
                         . ' white-space: normal; max-width: 260px;',
                         'hidden' => !$debugMode]),
            DropdownItem::link($t->translate('setting.add'),
                $urlGenerator->generate('setting/add'),
                    false, !$debugMode,
                        $itemFontArray + ['style' => 'background-color: #ffcccb; font-size: ' . $bootstrap5LayoutInvoiceNavbarFontSize . 'px;'
                         . ' white-space: normal; max-width: 260px;',
                         'hidden' => !$debugMode]),
            DropdownItem::link($t->translate('caution.delete.invoices'),
                $urlGenerator->generate('inv/flush'),
                    false, !$debugMode,
                        $itemFontArray + ['style' => 'background-color: #ffcccb; font-size: ' . $bootstrap5LayoutInvoiceNavbarFontSize . 'px;'
                         . ' white-space: normal; max-width: 260px;',
                         'hidden' => !$debugMode]),
            DropdownItem::divider(),
            DropdownItem::listContent($displaySubmenu, ['class' => $flyoutLiClass]),
            DropdownItem::listContent(
                $subMenu->generate($t->translate('setting.company'), $urlGenerator,
                    $bootstrap5LayoutInvoiceNavbarFont, $bootstrap5LayoutInvoiceNavbarFontSize,
                    $subMenuCompany),
                ['class' => $flyoutLiClass],
            ),
            DropdownItem::listContent(
                $subMenu->generate($t->translate('email.template'), $urlGenerator,
                    $bootstrap5LayoutInvoiceNavbarFont, $bootstrap5LayoutInvoiceNavbarFontSize,
                    $subMenuEmail),
                ['class' => $flyoutLiClass],
            ),
            DropdownItem::listContent(
                $subMenu->generate($t->translate('user.account'), $urlGenerator,
                    $bootstrap5LayoutInvoiceNavbarFont, $bootstrap5LayoutInvoiceNavbarFontSize,
                    $subMenuAccess),
                ['class' => $flyoutLiClass],
            ),
            DropdownItem::divider(),
            DropdownItem::listContent(
                $subMenu->generate($t->translate('menu.more'), $urlGenerator,
                    $bootstrap5LayoutInvoiceNavbarFont, $bootstrap5LayoutInvoiceNavbarFontSize,
                    $subMenuMore),
                ['class' => $flyoutLiClass],
            ),
        ),
        // peppol
        Dropdown::widget()
        ->visible(!$windowCleaning)
        ->addAttributes([
            'style' => 'font-size: 1rem; color: cornflowerblue;',
            'url' => '#',
        ])
        ->addTogglerCssStyle([
            'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
            'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
            'color' => '#ffa500',
        ])
        ->togglerVariant(ButtonVariant::WARNING)
        ->togglerContent($t->translate('peppol.abbreviation'))
        ->togglerSize(ButtonSize::LARGE)
        ->items(
            DropdownItem::link($t->translate('allowance.or.charge.add'),
                $urlGenerator->generate('allowancecharge/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('peppol.store.cove.1.1.1'),
                'https://www.storecove.com/register/',
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('peppol.store.cove.1.1.2'),
                $urlGenerator->generate('setting/tabIndex',
                    [], ['active' => 'peppol_access_point'], 'settings[storecove_api_key]'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('peppol.store.cove.1.1.3'),
                $urlGenerator->generate('invoice/storeCoveCallApi'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('peppol.store.cove.1.1.4'),
                $urlGenerator->generate('invoice/storeCoveSendTestJsonInvoice'),
                itemAttributes: $itemFontArray
            ),
            // Both message logs previously had no nav link at all — only
            // reachable by typing the URL directly.
            DropdownItem::link($t->translate('peppol.messages.log'),
                $urlGenerator->generate('peppol/messages/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('as4.messages.log'),
                $urlGenerator->generate('as4message/index'),
                itemAttributes: $itemFontArray),
        ),
        // Client
        Dropdown::widget()
        ->addTogglerCssStyle([
            'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
            'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
            'color' => '#198754',
        ])
        ->togglerVariant(ButtonVariant::SUCCESS)
        ->togglerContent( new I()->addClass('bi bi-people'))
        ->togglerSize(ButtonSize::LARGE)
        ->items(
            DropdownItem::link($t->translate('client.add'),
                $urlGenerator->generate('client/add', ['origin' => 'main']),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('client.view'),
                $urlGenerator->generate('client/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('client.note.add'),
                $urlGenerator->generate('clientnote/add'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('client.note.view'),
                $urlGenerator->generate('clientnote/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('delivery.location'),
                $urlGenerator->generate('del/index'),
                itemAttributes: $itemFontArray),
        ),
        // Quote
        Dropdown::widget()
        ->visible(!$windowCleaning)
        ->addClass('inv-cornflower')
        ->addTogglerCssStyle([
            'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
            'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
            'color' => '#0dcaf0',
        ])
        ->togglerVariant(ButtonVariant::INFO)
        ->togglerContent(new I()->addClass('bi bi-chat-square-text') . ' ' . $t->translate('quote'))
        ->togglerSize(ButtonSize::LARGE)
        ->items(
            DropdownItem::link($t->translate('create.quote'),
                $urlGenerator->generate('quote/add', ['origin' => 'main']),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('view'),
                $urlGenerator->generate('quote/index'),
                itemAttributes: $itemFontArray),
        ),
        $businessTypeLink('bi bi-chat-square-text', $t->translate('quote')),
        // SalesOrder
        Dropdown::widget()
        ->visible(!$windowCleaning)
        ->addClass('inv-cornflower')
        ->addTogglerCssStyle([
            'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
            'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
            'color' => '#0d6efd',
        ])
        ->togglerVariant(ButtonVariant::PRIMARY)
        ->togglerContent(new I()->addClass('bi bi-bag') . ' ' . $t->translate('salesorder'))
        ->togglerSize(ButtonSize::LARGE)
        ->items(
            DropdownItem::link($t->translate('view'),
                $urlGenerator->generate('salesorder/index'),
                itemAttributes: $itemFontArray),
        ),
        $businessTypeLink('bi bi-bag', $t->translate('salesorder')),
        // Invoice
        Dropdown::widget()
        ->addClass('inv-cornflower')
        ->addTogglerCssStyle([
            'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
            'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
            'color' => '#dc3545',
        ])
        ->togglerVariant(ButtonVariant::DANGER)
        ->togglerContent(new I()->addClass('bi bi-file-text') . ' ' . $t->translate('invoice'))
        ->togglerSize(ButtonSize::LARGE)
        ->items(
            DropdownItem::link($t->translate('create.invoice'),
                $urlGenerator->generate('inv/add', ['origin' => 'main']),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('view'),
                $urlGenerator->generate('inv/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('calendar'),
                $urlGenerator->generate('inv/calendar'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('delete.invoice.trash'),
                $urlGenerator->generate('inv/trash'),
                itemAttributes: $itemFontArray),    
            DropdownItem::link($t->translate('recurring'),
                $urlGenerator->generate('invrecurring/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('workers'),
                $urlGenerator->generate('worker/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('homecare.runsheet.nav'),
                $urlGenerator->generate('homecarerunsheet/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('homecare.schedule.nav'),
                $urlGenerator->generate('homecareschedule/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('homecare.runimport.nav'),
                $urlGenerator->generate('homecarerunimport/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('homecare.invite.nav'),
                $urlGenerator->generate('homecareinvite/index'),
                itemAttributes: $itemFontArray),
        ),
        // Payment
        Dropdown::widget()
        ->addClass('inv-cornflower')
        ->addTogglerCssStyle([
                'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
                'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
                'color' => '#20c997',
        ])
        ->togglerVariant(ButtonVariant::SUCCESS)
        ->togglerContent( new I()->addClass('bi bi-coin'))
        ->togglerSize(ButtonSize::LARGE)
        ->items(
            DropdownItem::link($t->translate('enter.payment'),
                $urlGenerator->generate('payment/add'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('view'),
                $urlGenerator->generate('payment/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('payment.logs'),
                $urlGenerator->generate('payment/onlineLog'),
                itemAttributes: $itemFontArray),
        ),
        // Product
        Dropdown::widget()
        ->addClass('inv-cornflower')
        ->addTogglerCssStyle([
                'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
                'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
                'color' => '#fd7e14',
        ])
        ->togglerVariant(ButtonVariant::WARNING)
        ->togglerContent(new I()->addClass('bi bi-box-seam') . ' ' . $t->translate('product'))
        ->togglerSize(ButtonSize::LARGE)
        ->items(
            DropdownItem::link($t->translate('add.product'),
                $urlGenerator->generate('product/add'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('view'),
                $urlGenerator->generate('product/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('category.primary'),
                $urlGenerator->generate('categoryprimary/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('category.secondary'),
                $urlGenerator->generate('categorysecondary/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link(FamilyLabel::forSettings($t, $s, 'family'),
                $urlGenerator->generate('family/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link(FamilyLabel::forSettings($t, $s, 'family.search'),
                $urlGenerator->generate('family/search'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('dwelling.plural'),
                $urlGenerator->generate('dwelling/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('faq'),
                $urlGenerator->generate('qa/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('unit'),
                $urlGenerator->generate('unit/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('peppol.unit'),
                $urlGenerator->generate('unitpeppol/index'),
                itemAttributes: $itemFontArray, visible: !$windowCleaning),
        ),
        Dropdown::widget()
        ->visible(!$windowCleaning)
        ->addClass('inv-cornflower')
        ->addTogglerCssStyle([
                'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
                'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
                'color' => '#6f42c1',
            ])
        ->togglerVariant(ButtonVariant::SECONDARY)
        ->togglerContent(new I()->addClass('bi bi-check2-square'). ' ' . $t->translate('tasks'))
        ->togglerSize(ButtonSize::LARGE)
        ->items(
            DropdownItem::link($t->translate('add.task'),
                $urlGenerator->generate('task/add'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('view'),
                $urlGenerator->generate('task/index'),
                itemAttributes: $itemFontArray),
        ),
        // Projects
        Dropdown::widget()
        ->visible(!$windowCleaning)
        ->addClass('inv-cornflower')
        ->addTogglerCssStyle([
                'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
                'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
                'color' => '#6610f2',
            ])
        ->togglerVariant(ButtonVariant::PRIMARY)
        ->togglerContent(new I()->addClass('bi bi-kanban'). ' ' . $t->translate('projects'))
        ->togglerSize(ButtonSize::LARGE)
        ->items(
            DropdownItem::link($t->translate('create.project'),
                $urlGenerator->generate('project/add'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('view'),
                $urlGenerator->generate('project/index'),
                itemAttributes: $itemFontArray),
        ),
        // Reports
        Dropdown::widget()
        ->addClass('inv-cornflower')
        ->addTogglerCssStyle([
                'font-size' => $bootstrap5LayoutInvoiceNavbarFontSize . 'px',
                'font-family' => $bootstrap5LayoutInvoiceNavbarFont,
                'color' => '#343a40',
        ])
        ->togglerVariant(ButtonVariant::DARK)
        ->togglerContent(new I()->addClass('bi bi-bar-chart-line') . ' ' . $t->translate('reports'))
        ->togglerSize(ButtonSize::LARGE)
        ->items(
            DropdownItem::link($t->translate('sales.by.client'),
                $urlGenerator->generate('report/salesByClientIndex'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('report.sales.by.product'),
                $urlGenerator->generate('report/salesByProductIndex'),
                itemAttributes: $itemFontArray, visible: !$windowCleaning),
            DropdownItem::link($t->translate('report.sales.by.task'),
                $urlGenerator->generate('report/salesByTaskIndex'),
                itemAttributes: $itemFontArray, visible: !$windowCleaning),
            DropdownItem::link($t->translate('sales.by.date'),
                $urlGenerator->generate('report/salesByYearIndex'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('payment.history'),
                $urlGenerator->generate('report/paymentHistoryIndex'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('aging'),
                $urlGenerator->generate('report/invoiceAgingIndex'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('mtd.hmrc'),
                $urlGenerator->generate('backend/hmrc/index'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate(
                    'report.test.fraud.prevention.headers.api'),
                $urlGenerator->generate('backend/hmrc/fphValidate'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('mtd.vat.obligations'),
                $urlGenerator->generate('backend/hmrc/vatObligations'),
                itemAttributes: $itemFontArray),
            DropdownItem::link($t->translate('purchase.entry.index'),
                $urlGenerator->generate('entry/index'),
                itemAttributes: $itemFontArray),
        ),
    )
    ->styles(NavStyle::NAVBAR);
} //null!== currentPath && !isGuest
echo NavBar::end();
echo $bootstrap5OffcanvasEnable ? Offcanvas::end() : '';
echo Html::openTag('div', ['id' => 'main-area']);
 // Display the sidebar if enabled
 if ($s->getSetting('disable_sidebar') !== (string) 1) {
  include_once dirname(__DIR__) . '/invoice/layout/sidebar.php';
 }
 echo Html::openTag('main', ['class' => 'container-fluid py-4']); //1
  echo $content;
 echo Html::closeTag('main'); //1
 echo Html::openTag('div', [
  'id' => 'fullpage-loader',
  'style' => 'display: none',
 ]); //1
  echo Html::openTag('div', ['class' => 'loader-content']); //2
   echo Html::openTag('div', [
    'id' => 'loader-icon',
    'class' => 'spinner-border text-primary',
    'role' => 'status',
   ]);
    echo Html::tag('span', 'Loading...', ['class' => 'visually-hidden']);
   echo Html::closeTag('div');
  echo Html::closeTag('div'); //2
 echo Html::closeTag('div'); //1
echo Html::closeTag('div');
echo Html::openTag('footer', ['class' => 'container py-4']);
 echo PerformanceMetrics::widget();
echo Html::closeTag('footer');
$this->endBody();
echo Html::closeTag('body');
echo Html::closeTag('html');
$this->endPage();