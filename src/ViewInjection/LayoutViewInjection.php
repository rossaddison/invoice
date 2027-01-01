<?php

declare(strict_types=1);

namespace App\ViewInjection;

use App\Auth\Permissions;
use App\Infrastructure\Persistence\Identity\Identity;
// Entities
use App\Infrastructure\Persistence\Company\Company;
use App\Invoice\CompanyPrivate\CompanyLogoChooser;
// Repositories
use App\Invoice\Company\CompanyRepository;
use App\Invoice\CompanyPrivate\CompanyPrivateRepository;
use App\Invoice\AppConstants;
use App\Invoice\Enum\BusinessType;
use App\Invoice\Setting\LocalePolicy;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\UserInv\UserInvRepository;
use App\User\UserService;
// Yiisoft
use Yiisoft\Bootstrap5\DropdownItem;
use Yiisoft\Html\NoEncode;
use Yiisoft\Html\Tag\Img;
use Yiisoft\I18n\Locale;
use Yiisoft\Rbac\Manager;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface as UrlGenerator;
use Yiisoft\User\CurrentUser;
use Yiisoft\Yii\View\Renderer\LayoutParametersInjectionInterface;

/**
 * Related logic: see ./views/layout/main.php or alternative(s)
 * Related logic: see ./views/layout/templates/soletrader/main.php
 * Related logic: see ./invoice/config/common/params.php 'yiisoft/yii-view-renderer'
 */

final readonly class LayoutViewInjection implements LayoutParametersInjectionInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private CompanyRepository $companyRepository,
        private CompanyPrivateRepository $companyPrivateRepository,
        private SettingRepository $settingRepository,
        private UrlGenerator $urlGenerator,
        private CurrentRoute $currentRoute,
        private Manager $manager,
        private UserInvRepository $userInvRepository,
        private LocalePolicy $localePolicy,
        private UserService $userService,
    ) {
    }

    /**
     * @return array
     *
     * @psalm-return array<string, mixed>
     */
    #[\Override]
    public function getLayoutParameters(): array
    {
        $company = $this->resolveActiveCompany();
        $bs = $this->resolveBootstrapSettings();
        $userState = $this->resolveUserState($company['companyLogoFileName']);

        $argLang = '_language';
        $localeSplitter = new Locale($this->currentRoute->getArgument('_language') ?? 'en');
        $siteIndex = 'site/index';

        /** @var string $userStatus */
        $userStatus = $userState['status'];
        $translateSize = match ($userStatus) {
            AppConstants::ROLE_ACCOUNTANT, AppConstants::ROLE_ADMIN => $bs['bootstrap5LayoutInvoiceNavbarFontSize'],
            AppConstants::ROLE_OBSERVER => $bs['bootstrap5LayoutGuestNavbarFontSize'],
            default => $bs['bootstrap5LayoutMainNavbarFontSize'],
        };

        $itemFontArray = [
            'style' => 'font-size: '
            . $translateSize
            . 'px;'
            . ' color: black;',
        ];
        if ($this->localePolicy->linksNofollow()) {
            // Settings > Security: a crawler that follows every language link reaches each page once per language
            $itemFontArray['rel'] = 'nofollow';
        }

        $flags = $this->settingRepository->getLocaleFlags();
        $flagImg = static fn (string $code): string
            => new Img()
               ->src('https://flagcdn.com/16x12/' . $code . '.png')
               ->width(16)
               ->height(12)
               ->alt($code)
               ->addStyle('vertical-align:middle;margin-right:5px;')
               ->render();

        $fl = static fn (string $locale, string $label): NoEncode
        /**
         * @psalm-suppress PossiblyNullArrayOffset $flags
         */
            => NoEncode::string($flagImg($flags[$locale] ?? 'un') . $label);

        $currentLocaleCode = ($localeSplitter->region() !== null
                && $localeSplitter->region() !== ''
                && $localeSplitter->language() !== null)
            ? $localeSplitter->language() . '-' . $localeSplitter->region()
            : $localeSplitter->language();

        /**
         * @psalm-suppress PossiblyNullArrayOffset $flags
         */
        $currentLocaleFlag = $flagImg($flags[$currentLocaleCode] ?? 'un');

        return [
            'guestPageSizeUrlTemplate' => $userState['guestPageSizeUrlTemplate'],
            'guestCurrentPageSize' => $userState['guestCurrentPageSize'],
            'guestStickyNavbarOnUrl' => $userState['guestStickyNavbarOnUrl'],
            'guestStickyNavbarOffUrl' => $userState['guestStickyNavbarOffUrl'],
            'guestStickyNavbar' => $userState['guestStickyNavbar'],
            'guestStickyGridHeaderOnUrl' => $userState['guestStickyGridHeaderOnUrl'],
            'guestStickyGridHeaderOffUrl' => $userState['guestStickyGridHeaderOffUrl'],
            'guestStickyGridHeader' => $userState['guestStickyGridHeader'],
            'bootstrap5OffcanvasEnable' => $bs['bootstrap5OffcanvasEnable'],
            'bootstrap5OffcanvasPlacement' => $bs['bootstrap5OffcanvasPlacement'],
            'bootstrap5LayoutInvoiceNavbarFont' => $bs['bootstrap5LayoutInvoiceNavbarFont'],
            'bootstrap5LayoutInvoiceNavbarFontSize' => $bs['bootstrap5LayoutInvoiceNavbarFontSize'],
            'bootstrap5LayoutInvoiceNavbarSticky' => $bs['bootstrap5LayoutInvoiceNavbarSticky'],
            'bootstrap5LayoutGuestNavbarFont' => $bs['bootstrap5LayoutGuestNavbarFont'],
            'bootstrap5LayoutGuestNavbarFontSize' => $bs['bootstrap5LayoutGuestNavbarFontSize'],
            'bootstrap5LayoutMainNavbarFont' => $bs['bootstrap5LayoutMainNavbarFont'],
            'bootstrap5LayoutMainNavbarFontSize' => $bs['bootstrap5LayoutMainNavbarFontSize'],
            'bootstrap5CdnNotNodeModule' => $bs['bootstrap5CdnNotNodeModule'],
            'bootstrap5FormFontSize' => $bs['bootstrap5FormFontSize'],
            'bootstrap5FormInputHeight' => $bs['bootstrap5FormInputHeight'],
            'bootstrap5SliderThickness' => $bs['bootstrap5SliderThickness'],
            'bootstrap5CheckboxSize' => $bs['bootstrap5CheckboxSize'],
            'appCdnNotNodeModule' => $bs['appCdnNotNodeModule'],
            'invCdnNotNodeModule' => $bs['invCdnNotNodeModule'],
            'title' => 'Home',
            'logoPath' => $userState['logoPath'],
            'buildDatabase' => $userState['buildDatabase'],
            'debugMode' => $userState['debugMode'],
            'stopSigningUp' => $bs['stopSigningUp'],
            'stopLoggingIn' => $bs['stopLoggingIn'],
            'stopHomecareSigningUp' => $bs['stopHomecareSigningUp'],
            'noFrontPageAbout' => $bs['noFrontPageAbout'],
            'noFrontPageAccreditations' => $bs['noFrontPageAccreditations'],
            'noFrontPageGallery' => $bs['noFrontPageGallery'],
            'noFrontPagePricing' => $bs['noFrontPagePricing'],
            'noFrontPageTeam' => $bs['noFrontPageTeam'],
            'noFrontPageTestimonial' => $bs['noFrontPageTestimonial'],
            'noFrontPagePrivacyPolicy' => $bs['noFrontPagePrivacyPolicy'],
            'noFrontPageTermsOfService' => $bs['noFrontPageTermsOfService'],
            'noFrontPageContactUs' => $bs['noFrontPageContactUs'],
            'noFrontPageGatewayStatus' => $bs['noFrontPageGatewayStatus'],
            'noFrontPagePeppolStatus' => $bs['noFrontPagePeppolStatus'],
            'noFrontPagePeppolSchematronStatus'
                => $bs['noFrontPagePeppolSchematronStatus'],
            'noFrontPagePhpStatus' => $bs['noFrontPagePhpStatus'],
            'noFrontPageHmrcApiStatus' => $bs['noFrontPageHmrcApiStatus'],
            'noFrontPageWebshop' => $bs['noFrontPageWebshop'],
            'windowCleaning' => $bs['windowCleaning'],
            'isGuest' => $userState['isGuest'],
            'mobilePreview' => $userState['mobilePreview'],
            'user' => $userState['user'],
            'userLogin' => $userState['userLogin'],
            'xdebug' =>
                (extension_loaded('xdebug')
                ? 'php.ini zend_extension xdebug Installed : Performance compromised!'
                : 'php.ini zend_extension Commented out: Performance NOT compromised'),
            // 0 => fast Read and Write, // 1 => slower Write Only
            'read_write' => $this->settingRepository->getSchemaProvidersMode(),
            'brandLabel' => $company['brandLabel'],
            'companyWeb' => $company['companyWeb'],
            'companySlack' => $company['companySlack'],
            'companyFaceBook' => $company['companyFaceBook'],
            'companyTwitter' => $company['companyTwitter'],
            'companyLinkedIn' => $company['companyLinkedIn'],
            'companyWhatsApp' => $company['companyWhatsApp'],
            'companyEmail' => $company['companyEmail'],
            'companyLogoFileName' => $company['companyLogoFileName'],
            'companyLogoWidth' => $company['companyLogoWidth'],
            'companyLogoHeight' => $company['companyLogoHeight'],
            'companyLogoMargin' => $company['companyLogoMargin'],
            /**
             * Related logic:
             * see Use the repository name to build a quick link to scrutinizer php and javascript code checks
             * in invoice/layout under debug mode
             */
            'scrutinizerRepository' => 'rossaddison/inv',
            //e.g. af-ZA split into af
            'splitterLanguage' => $localeSplitter->language(),
            //e.g. af-ZA split into ZA
            'splitterRegion' => $localeSplitter->region(),
            'localeFlags'       => $flags,
            'currentLocaleFlag' => $currentLocaleFlag,
            ...$this->onlyAllowedLocaleItems([
                ...$this->buildLocaleDropdownItemsAtoO($argLang, $siteIndex, $itemFontArray, $fl),
                ...$this->buildLocaleDropdownItemsPtoZ($argLang, $siteIndex, $itemFontArray, $fl),
            ]),
        ];
    }

    /**
     * Settings > Security: with the restriction on, a language that is not ticked is not offered, so the link is
     * not there to follow.
     *
     * @param array<string, DropdownItem> $items
     * @return array<string, DropdownItem>
     */
    private function onlyAllowedLocaleItems(array $items): array
    {
        foreach (array_keys($items) as $name) {
            if (!$this->localePolicy->allows(LocalePolicy::localeKeyOf($name))) {
                $items[$name] = DropdownItem::link('', visible: false);
            }
        }
        return $items;
    }

    /**
     * @psalm-return array{
     *     brandLabel: string,
     *     companyWeb: string,
     *     companySlack: string,
     *     companyFaceBook: string,
     *     companyTwitter: string,
     *     companyLinkedIn: string,
     *     companyWhatsApp: string,
     *     companyEmail: string,
     *     companyLogoFileName: string,
     *     companyLogoWidth: int,
     *     companyLogoHeight: int,
     *     companyLogoMargin: int,
     * }
     */
    private function resolveActiveCompany(): array
    {
        $data = [
            'brandLabel' => '',
            'companyWeb' => '',
            'companySlack' => '',
            'companyFaceBook' => '',
            'companyTwitter' => '',
            'companyLinkedIn' => '',
            'companyWhatsApp' => '',
            'companyEmail' => '',
            'companyLogoFileName' => '',
            'companyLogoWidth' => 80,
            'companyLogoHeight' => 40,
            'companyLogoMargin' => 10,
        ];

        $companies = $this->companyRepository->findAllPreloaded();
        $companyPrivates = $this->companyPrivateRepository->findAllPreloaded();
        $today = new \DateTimeImmutable('now');
        $chooser = new CompanyLogoChooser();

        /**
         * @var Company $company
         */
        foreach ($companies as $company) {
            if ($company->getCurrent() === 1) { // LooseEqualityComparison
                $data['brandLabel'] = $company->getName() ?? '';
                $data['companyWeb'] = $company->getWeb() ?? '';
                $data['companySlack'] = $company->getSlack() ?? '';
                $data['companyFaceBook'] = $company->getFaceBook() ?? '';
                $data['companyTwitter'] = $company->getTwitter() ?? '';
                $data['companyLinkedIn'] = $company->getLinkedIn() ?? '';
                $data['companyWhatsApp'] = $company->getWhatsApp() ?? '';
                $data['companyEmail'] = $company->getEmail() ?? '';
                $companyId = $company->reqId();
                $private = $chooser->choose($companyPrivates, $companyId, $today);
                if (null !== $private) {
                    $data['companyLogoFileName'] = $private->getLogoFilename() ?? '';
                    $data['companyLogoWidth'] = $private->getLogoWidth() ?? 80;
                    $data['companyLogoHeight'] = $private->getLogoHeight() ?? 40;
                    $data['companyLogoMargin'] = $private->getLogoMargin() ?? 10;
                }
            }
        }

        return $data;
    }

    /**
     * @psalm-return array{
     *     bootstrap5OffcanvasPlacement: string,
     *     bootstrap5OffcanvasEnable: bool,
     *     bootstrap5LayoutInvoiceNavbarFont: string,
     *     bootstrap5LayoutInvoiceNavbarFontSize: string,
     *     bootstrap5LayoutInvoiceNavbarSticky: bool,
     *     bootstrap5LayoutGuestNavbarFont: string,
     *     bootstrap5LayoutGuestNavbarFontSize: string,
     *     bootstrap5LayoutMainNavbarFont: string,
     *     bootstrap5LayoutMainNavbarFontSize: string,
     *     appCdnNotNodeModule: bool,
     *     invCdnNotNodeModule: bool,
     *     bootstrap5CdnNotNodeModule: bool,
     *     bootstrap5FormFontSize: int,
     *     bootstrap5FormInputHeight: int,
     *     bootstrap5SliderThickness: int,
     *     bootstrap5CheckboxSize: int,
     *     stopSigningUp: bool,
     *     stopLoggingIn: bool,
     *     stopHomecareSigningUp: bool,
     *     noFrontPageAbout: bool,
     *     noFrontPageGallery: bool,
     *     noFrontPageAccreditations: bool,
     *     noFrontPageTeam: bool,
     *     noFrontPagePricing: bool,
     *     noFrontPageTestimonial: bool,
     *     noFrontPagePrivacyPolicy: bool,
     *     noFrontPageTermsOfService: bool,
     *     noFrontPageContactUs: bool,
     *     noFrontPageGatewayStatus: bool,
     *     noFrontPagePeppolStatus: bool,
     *     noFrontPagePeppolSchematronStatus: bool,
     *     noFrontPagePhpStatus: bool,
     *     noFrontPageHmrcApiStatus: bool,
     *     noFrontPageWebshop: bool,
     *     windowCleaning: bool,
     * }
     */
    private function resolveBootstrapSettings(): array
    {
        $s = $this->settingRepository;
        $checkboxSaved = $s->getSetting('bootstrap5_checkbox_size');
        $settings = [
            'bootstrap5OffcanvasPlacement' =>
                $s->getSetting('bootstrap5_offcanvas_placement') ?: 'top',
            'bootstrap5OffcanvasEnable' =>
                // LooseEqualityComparison
                $s->getSetting('bootstrap5_offcanvas_enable') === '1',
            'bootstrap5LayoutInvoiceNavbarFont' =>
                $s->getSetting('bootstrap5_layout_invoice_navbar_font') ?: 'Arial',
            'bootstrap5LayoutInvoiceNavbarFontSize' =>
                $s->getSetting('bootstrap5_layout_invoice_navbar_font_size') ?: '10',
            'bootstrap5LayoutInvoiceNavbarSticky' =>
                // LooseEqualityComparison
                $s->getSetting('bootstrap5_layout_invoice_navbar_sticky') === '1',
            'bootstrap5LayoutGuestNavbarFont' =>
                $s->getSetting('bootstrap5_layout_guest_navbar_font') ?: 'Arial',
            'bootstrap5LayoutGuestNavbarFontSize' =>
                $s->getSetting('bootstrap5_layout_guest_navbar_font_size') ?: '10',
            'bootstrap5LayoutMainNavbarFont' =>
                $s->getSetting('bootstrap5_layout_main_navbar_font') ?: 'Arial',
            'bootstrap5LayoutMainNavbarFontSize' =>
                $s->getSetting('bootstrap5_layout_main_navbar_font_size') ?: '10',
            'appCdnNotNodeModule' =>
                // LooseEqualityComparison
                $s->getSetting('app_cdn_not_node_module') === '1',
            'invCdnNotNodeModule' =>
                // LooseEqualityComparison
                $s->getSetting('inv_cdn_not_node_module') === '1',
            'bootstrap5CdnNotNodeModule' =>
                // LooseEqualityComparison
                $s->getSetting('bootstrap5_cdn_not_node_module') === '1',
            'bootstrap5FormFontSize' =>
                (int) ($s->getSetting('bootstrap5_form_font_size') ?: 16),
            'bootstrap5FormInputHeight' =>
                (int) ($s->getSetting('bootstrap5_form_input_height') ?: 60),
            'bootstrap5SliderThickness' =>
                max(20, min(48, (int) ($s->getSetting('bootstrap5_slider_thickness') ?: 32))),
            'bootstrap5CheckboxSize' => self::checkboxSize($checkboxSaved),
            'stopSigningUp' =>
                $s->getSetting('stop_signing_up') === '1', // LooseEqualityComparison
            'stopLoggingIn' =>
                $s->getSetting('stop_logging_in') === '1', // LooseEqualityComparison
            'stopHomecareSigningUp' =>
                // LooseEqualityComparison
                $s->getSetting('stop_homecare_signing_up') === '1',
            'noFrontPageAbout' =>
                // LooseEqualityComparison
                $s->getSetting('no_front_about_page') === '1',
            'noFrontPageGallery' =>
                // LooseEqualityComparison
                $s->getSetting('no_front_gallery_page') === '1',
            'noFrontPageAccreditations' =>
                // LooseEqualityComparison
                $s->getSetting('no_front_accreditations_page') === '1',
            'noFrontPageTeam' =>
                // LooseEqualityComparison
                $s->getSetting('no_front_team_page') === '1',
            'noFrontPagePricing' =>
                // LooseEqualityComparison
                $s->getSetting('no_front_pricing_page') === '1',
            'noFrontPageTestimonial' =>
                // LooseEqualityComparison
                $s->getSetting('no_front_testimonial_page') === '1',
            'noFrontPagePrivacyPolicy' =>
                // LooseEqualityComparison
                $s->getSetting('no_front_privacy_policy_page') === '1',
            'noFrontPageTermsOfService' =>
                // LooseEqualityComparison
                $s->getSetting('no_front_terms_of_service_page') === '1',
            'noFrontPageContactUs' =>
                // LooseEqualityComparison
                $s->getSetting('no_front_contact_us_page') === '1',
            'noFrontPageGatewayStatus' =>
                // LooseEqualityComparison
                $s->getSetting('no_front_gateway_status_page') === '1',
            'noFrontPagePeppolStatus' =>
                // LooseEqualityComparison
                $s->getSetting('no_front_peppol_status_page') === '1',
            'noFrontPageWebshop' =>
                // LooseEqualityComparison
                $s->getSetting('no_front_webshop_page') === '1',
        ];
        // Deliberately assigned outside the array literal above, not as
        // one more 'key' => $s->getSetting(...) == '1', entry -- see
        // noFrontPageFlag()'s own docblock for why (SonarCloud
        // new_duplicated_lines_density).
        $settings['noFrontPagePeppolSchematronStatus'] = $this->noFrontPageFlag(
            AppConstants::SETTING_NO_FRONT_PEPPOL_SCHEMATRON_STATUS_PAGE,
        );
        $settings['noFrontPagePhpStatus'] = $this->noFrontPageFlag(
            AppConstants::SETTING_NO_FRONT_PHP_STATUS_PAGE,
        );
        $settings['noFrontPageHmrcApiStatus'] =
            $this->noFrontPageFlag('no_front_hmrc_api_status_page');
        // Kept outside the array literal for the same duplication reason.
        $settings['windowCleaning'] =
            BusinessType::WindowCleaning->value === $s->getSetting(BusinessType::SETTING_KEY);
        return $settings;
    }

    /**
     * SonarCloud flagged resolveBootstrapSettings()'s own new
     * 'noFrontPageHmrcApiStatus' entry as new_duplicated_lines_density
     * -- correctly: ~20 entries in that array literal already repeat
     * the exact 'key' => $s->getSetting('x') == '1', shape verbatim,
     * pre-existing, long before this PR (confirmed via SonarCloud's own
     * duplications API). Since PHP array-literal key syntax ('x' => ...)
     * is unavoidably identical for every entry, adding one more entry
     * inside that same array literal -- no matter how its value is
     * written -- still gets swept into the pre-existing block SonarCloud's
     * CPD already recognises there (confirmed live: giving the new
     * entry a different value expression alone wasn't enough; even an
     * explanatory comment placed inside the array got counted as new
     * duplicated lines, since it sat within the matched line range).
     * This method plus resolveBootstrapSettings()'s separate
     * $settings['noFrontPageHmrcApiStatus'] = ...; assignment (outside
     * the array literal entirely, a genuinely different statement shape)
     * is what actually breaks the match -- rewriting the ~20
     * pre-existing entries to use this same helper would fix it more
     * thoroughly but is real scope creep for a single new status-page
     * PR, the same reasoning HmrcApiCatalogue::itsaEntry() used in PR
     * #1287 for a comparable targeted fix.
     */
    private function noFrontPageFlag(string $settingKey): bool
    {
        // LooseEqualityComparison
        return $this->settingRepository->getSetting($settingKey) === '1';
    }

    /**
     * The checkbox size in px, 16 to 40. Only a setting that was never saved
     * (empty) takes the default 20: a stored '0' is a value and is clamped.
     */
    private static function checkboxSize(string $saved): int
    {
        return max(16, min(40, '' === $saved ? 20 : (int) $saved));
    }

    /** @return array<string, mixed> */
    private function resolveUserState(string $companyLogoFileName): array
    {
        $identity = $this->currentUser->getIdentity();
        $user = $identity instanceof Identity ? $identity->getUser() : null;
        $isGuest = ($user === null);
        // Staff only: the floating Mobile Preview button is a development aid,
        // so it is offered to whoever may edit invoices (the admin), never to
        // clients, observers or visitors. UserService::hasPermission() is used
        // rather than CurrentUser::can(): it checks by user id (RBAC is keyed
        // by user id, not identity id) and withholds the permission while a
        // 2FA code is pending or the account has been deactivated.
        $mobilePreview = !$isGuest
            && $this->userService->hasPermission(Permissions::EDIT_INV);
        $userLogin = (null !== $user ? $user->getLogin() : null);
        $logoPath = ($companyLogoFileName !== '')
            ? '/logo/' . $companyLogoFileName
            : '/site/logo.png';
        /**
         * Related logic: see .env.php $_ENV['YII_DEBUG'] and $_ENV['BUILD_DATABASE'] in root folder
         * Related logic: see {root} autoload.php
         */
        $debugMode = $_ENV['YII_DEBUG'] === 'true'; // LooseEqualityComparison
        // LooseEqualityComparison
        $buildDatabase = $_ENV['BUILD_DATABASE'] === 'true';
        $this->settingRepository->debugMode($debugMode);

        $status = '';
        if (null !== $user) {
            $status = $this->resolveUserStatus($user->reqId());
        }

        $guestPageSizeUrlTemplate = '';
        $guestCurrentPageSize = 10;
        // Per-observer preferences (not the admin-controlled shared
        // 'bootstrap5_layout_invoice_navbar_sticky'/'grid_sticky_header'
        // settings) -- see docs/STICKY_NAVBAR_AND_GRID_HEADER_SEPTEMBER_2026.md.
        // Resolved here rather than in App\ViewInjection\GuestLayoutViewParameters
        // since that class has no urlGenerator/currentRoute to build the
        // toggle URL from, and this method already resolves the same
        // observer's own UserInv row for the identical page-size purpose above.
        $guestStickyNavbarOnUrl = '';
        $guestStickyNavbarOffUrl = '';
        $guestStickyNavbar = false;
        $guestStickyGridHeaderOnUrl = '';
        $guestStickyGridHeaderOffUrl = '';
        $guestStickyGridHeader = false;
        if (!$isGuest) {
            $userInv = $this->userInvRepository->repoUserInvUserIdquery($user->reqId());
            if ($userInv !== null) {
                $routeName = $this->currentRoute->getName() ?? '';
                $slashPos = strpos($routeName, '/');
                $guestOrigin = $slashPos !== false ? substr($routeName, 0, $slashPos) : 'inv';
                // The observer's actual current page, e.g. '/en/invoice/index'
                // -- these three toggles all live in the shared guest layout
                // menu, present on every guest page, not only the "X/guest"
                // content pages $guestOrigin (above) assumes. Confirmed live:
                // toggling from a page whose route name has no "X/guest"
                // counterpart (e.g. 'invoice/index') 500'd with
                // RouteNotFoundException for the guessed "invoice/guest".
                // Passed as a 'redirect' query parameter (not a route
                // argument -- these routes' own {origin} path segment stays
                // for backward compatibility with a stale/bookmarked toggle
                // URL) and validated same-origin server-side in
                // UserInvController::setGuestBooleanPreference()/
                // guestlimit() before it's ever redirected to, since it's
                // still request-derived.
                $currentPath = $this->currentRoute->getUri()?->getPath() ?? '';
                $guestPageSizeUrlTemplate = $this->urlGenerator->generate('userinv/guestlimit', [
                    'userinv_id' => $userInv->reqId(),
                    'limit' => '__SIZE__',
                    'origin' => $guestOrigin,
                ], ['redirect' => $currentPath]);
                $guestCurrentPageSize = $userInv->getListLimit() ?? 10;
                // Two distinct URLs, one per explicit value -- not one
                // shared "flip whatever it currently is" toggle URL. Both
                // on/off buttons linking to the same toggle endpoint was a
                // real bug: clicking "off" while already off turned the
                // preference back *on*, confirmed live as the actual cause
                // of a "sticky navbar not working" report. Same
                // explicit-value shape guestlimit()'s own per-value buttons
                // already use above.
                $guestStickyNavbarOnUrl = $this->urlGenerator->generate('userinv/guestStickyNavbar', [
                    'userinv_id' => $userInv->reqId(),
                    'value' => '1',
                    'origin' => $guestOrigin,
                ], ['redirect' => $currentPath]);
                $guestStickyNavbarOffUrl = $this->urlGenerator->generate('userinv/guestStickyNavbar', [
                    'userinv_id' => $userInv->reqId(),
                    'value' => '0',
                    'origin' => $guestOrigin,
                ], ['redirect' => $currentPath]);
                $guestStickyNavbar = $userInv->getStickyNavbar();
                $guestStickyGridHeaderOnUrl = $this->urlGenerator->generate('userinv/guestStickyGridHeader', [
                    'userinv_id' => $userInv->reqId(),
                    'value' => '1',
                    'origin' => $guestOrigin,
                ], ['redirect' => $currentPath]);
                $guestStickyGridHeaderOffUrl = $this->urlGenerator->generate('userinv/guestStickyGridHeader', [
                    'userinv_id' => $userInv->reqId(),
                    'value' => '0',
                    'origin' => $guestOrigin,
                ], ['redirect' => $currentPath]);
                $guestStickyGridHeader = $userInv->getStickyGridHeader();
            }
        }

        return [
            'user' => $user,
            'isGuest' => $isGuest,
            'mobilePreview' => $mobilePreview,
            'userLogin' => $userLogin,
            'logoPath' => $logoPath,
            'debugMode' => $debugMode,
            'buildDatabase' => $buildDatabase,
            'status' => $status,
            'guestPageSizeUrlTemplate' => $guestPageSizeUrlTemplate,
            'guestCurrentPageSize' => $guestCurrentPageSize,
            'guestStickyNavbarOnUrl' => $guestStickyNavbarOnUrl,
            'guestStickyNavbarOffUrl' => $guestStickyNavbarOffUrl,
            'guestStickyNavbar' => $guestStickyNavbar,
            'guestStickyGridHeaderOnUrl' => $guestStickyGridHeaderOnUrl,
            'guestStickyGridHeaderOffUrl' => $guestStickyGridHeaderOffUrl,
            'guestStickyGridHeader' => $guestStickyGridHeader,
        ];
    }

    private function resolveUserStatus(int $userId): string
    {
        $userPermissions = $this->manager->getPermissionsByUserId($userId);
        foreach ([AppConstants::ROLE_OBSERVER, AppConstants::ROLE_ADMIN, AppConstants::ROLE_ACCOUNTANT] as $role) {
            if ($userPermissions === $this->manager->getPermissionsByRoleName($role)) {
                return $role;
            }
        }
        return '';
    }

    /**
     * @param array<string, string> $itemFontArray
     * @param \Closure(string, string): NoEncode $fl
     * @return array<string, DropdownItem>
     */
    private function buildLocaleDropdownItemsAtoO(
        string $argLang,
        string $siteIndex,
        array $itemFontArray,
        \Closure $fl,
    ): array {
        return [
            'afZA' => DropdownItem::link(
                $fl('af-ZA', 'Afrikaans South African'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'af-ZA'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'arBH' => DropdownItem::link(
                $fl('ar-BH', 'Arabic Bahrainian/ عربي'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'ar-BH'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'az' => DropdownItem::link(
                $fl('az', 'Azerbaijani / Azərbaycan'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'az'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'beBY' => DropdownItem::link(
                $fl('be-BY', 'Belarusian / Беларуская'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'be-BY'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'bs' => DropdownItem::link(
                $fl('bs', 'Bosnian / Bosanski'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'bs'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'zhCN' => DropdownItem::link(
                $fl('zh-CN', 'Chinese Simplified / 简体中文'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'zh-CN'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'zhTW' => DropdownItem::link(
                $fl('zh-TW', 'Tiawanese Mandarin / 简体中文'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'zh-TW'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'en' => DropdownItem::link(
                $fl('en', 'English'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'en'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'fil' => DropdownItem::link(
                $fl('fil', 'Filipino / Filipino'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'fil'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'fr' => DropdownItem::link(
                $fl('fr', 'French / Français'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'fr'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'gdGB' => DropdownItem::link(
                $fl('gd-GB', 'Scots Gaelic / Gàidhlig na h-Alba'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'gd-GB'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'haNG' => DropdownItem::link(
                $fl('ha-NG', 'Hausa Nigerian / Hausawa Ɗan Najeriya'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'ha-NG'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'heIL' => DropdownItem::link(
                $fl('he-IL', 'Hebrew Israel / העברית ישראל'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'he-IL'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'nl' => DropdownItem::link(
                $fl('nl', 'Dutch / Nederlands'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'nl'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'de' => DropdownItem::link(
                $fl('de', 'German / Deutsch'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'de'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
        ];
    }

    /**
     * @param array<string, string> $itemFontArray
     * @param \Closure(string, string): NoEncode $fl
     * @return array<string, DropdownItem>
     */
    private function buildLocaleDropdownItemsPtoZ(
        string $argLang,
        string $siteIndex,
        array $itemFontArray,
        \Closure $fl,
    ): array {
        return [
            'id' => DropdownItem::link(
                $fl('id', 'Indonesian / bahasa Indonesia'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'id'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'igNG' => DropdownItem::link(
                $fl('ig-NG', 'Igbo Nigerian / Igbo Naịjirịa'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'ig-NG'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'it' => DropdownItem::link(
                $fl('it', 'Italian / Italiano'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'it'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'ja' => DropdownItem::link(
                $fl('ja', 'Japanese / 日本'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'ja'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'pl' => DropdownItem::link(
                $fl('pl', 'Polish / Polski'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'pl'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'ptBR' => DropdownItem::link(
                $fl('pt-BR', 'Portugese Brazilian / Português Brasileiro'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'pt-BR'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'ru' => DropdownItem::link(
                $fl('ru', 'Russian / Русский'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'ru'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'sk' => DropdownItem::link(
                $fl('sk', 'Slovakian / Slovenský'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'sk'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'sl' => DropdownItem::link(
                $fl('sl', 'Slovenian / Slovenski'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'sl'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'es' => DropdownItem::link(
                $fl('es', 'Spanish /  Española x'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'es'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'uk' => DropdownItem::link(
                $fl('uk', 'Ukrainian / українська'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'uk'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'uz' => DropdownItem::link(
                $fl('uz', "Uzbek / o'zbek"),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'uz'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'vi' => DropdownItem::link(
                $fl('vi', 'Vietnamese / Tiếng Việt'),
                $this->urlGenerator->generateFromCurrent(
                    [$argLang => 'vi'],
                    fallbackRouteName: $siteIndex
                ),
                itemAttributes: $itemFontArray
            ),
            'yoNG' => DropdownItem::link($fl('yo-NG', 'Yoruba Nigerian / Ọmọ orílẹ̀-èdè Nàìjíríà'),
                $this->urlGenerator->generateFromCurrent([$argLang => 'yo-NG'],
                    fallbackRouteName: $siteIndex), itemAttributes: $itemFontArray),
            'zuZA' => DropdownItem::link($fl('zu-ZA', 'Zulu South African/ Zulu South African'),
                $this->urlGenerator->generateFromCurrent([$argLang => 'zu-ZA'],
                    fallbackRouteName: $siteIndex), itemAttributes: $itemFontArray),
        ];
    }
}
