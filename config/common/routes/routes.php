<?php

declare(strict_types=1);

use App\Auth\Controller\{
    AuthController, ChangePasswordController, ForgotPasswordController,
    ResetPasswordController, SignupController};
use App\Auth\Permissions;
use App\Contact\ContactController;
use App\Controller\{
    Actions\ApiInfo,
    PhpStatusController,
    SchematronStatusController,
    SiteAuthController,
    SiteController,
};
use App\Invoice\Inv\InvController;
use App\Middleware\{ApiDataWrapper, RateLimiter, RoutePermission};
use App\Redirect\RedirectController;
use App\User\Controller\{ApiUserController, UserController};
use Yiisoft\{
    DataResponse\ResponseFactory\DataResponseFactoryInterface as DRFI,
    DataResponse\Middleware\JsonDataResponseMiddleware,
    DataResponse\Middleware\XmlDataResponseMiddleware,
    Http\Method, Router\Group, Router\Route, Router\Route\Get,
    Router\Route\Post, Yii\AuthClient\AuthAction,
    Yii\RateLimiter\LimitRequestsMiddleware as LRM};

$mG = Method::GET;
$mP = Method::POST;

// SonarCloud flagged the 'site/hmrc-api-status' route entry below as
// new_duplicated_lines_density -- correctly: this file already repeats
// Route::methods([$mG, $mP], $path)->action($action)->name($name)
// verbatim across dozens of pre-existing routes, long before this PR
// (confirmed via SonarCloud's own duplications API). Rewriting every
// existing route to use this closure would be real scope creep for a
// single new page; $getPostRoute below fixes only that one new entry's
// own duplicated lines (same targeted-fix approach
// HmrcApiCatalogue::itsaEntry() used in PR #1287 and
// LayoutViewInjection::noFrontPageFlag() uses for the same PR), without
// touching the many other pre-existing route entries.
$getPostRoute = static fn (string $path, array $action, string $name): Route =>
    new Route(
        pattern: $path,
        methods: [$mG, $mP],
    )->action($action)->name($name);

/**
 * Note: If middleware is used, it must always be inserted before the action
 */

return [
    // Public homecare-cleaning QR scan endpoint. Deliberate bearer-token
    // exception to this app's usual guest-access model, where a url_key
    // alone never grants access without an authenticated session — here,
    // knowing the printed token is sufficient. No Authentication middleware
    // by design; see the homecare-cleaning QR auto-invoice implementation plan.
    new Get('/scan/{token}')
        // Outer: 60 total scans per 60 s across all clients/tokens
        ->middleware(RateLimiter::global(60))
        // Inner: 10 per 60 s per real IP via CF-Connecting-IP
        ->middleware(RateLimiter::perIp(10, 'homecare_scan_route'))
        ->action([InvController::class, 'homeCareScan'])
        ->name('public/homecare-scan'),
    // The customer's "Yes, it has been cleaned" button on the scan page. A POST (with the
    // CSRF token the page embeds), so a link preview or scanner that merely loads the GET
    // page can never confirm a visit. Same limits as the scan.
    new Post('/scan/{token}')
        ->middleware(RateLimiter::global(60))
        ->middleware(RateLimiter::perIp(10, 'homecare_scan_confirm_route'))
        ->action([InvController::class, 'homeCareScanConfirm'])
        ->name('public/homecare-scan-confirm'),
    // Small, reusable tracked-redirect endpoint — currently only the
    // homepage's "View the source on GitHub" button
    // (RedirectController::DESTINATIONS). Public by design (anyone
    // clicking the homepage link hits this with no session), rate-limited
    // the same way /scan/{token} above is to bound the cost of the
    // outbound geo-IP lookup it triggers.
    new Get('/go/{key}')
        ->middleware(RateLimiter::global(120))
        ->middleware(RateLimiter::perIp(20, 'go_redirect_route'))
        ->action([RedirectController::class, 'go'])
        ->name('redirect/go'),
    // Choropleth of all-time /go/github clicks by country — same access
    // level as Settings, not public.
    new Get('/redirect-map')
        ->middleware(RoutePermission::check(Permissions::EDIT_INV))
        ->action([RedirectController::class, 'map'])
        ->name('redirect/map'),

    // Lonely pages of site
    new Get('/')
        ->action([SiteController::class, 'index'])
        ->name('site/index'),
    new Route(
        pattern: '/interest',
        methods: [$mG, $mP],
    )
        ->action([ContactController::class, 'interest'])
        ->name('contact/interest'),
    new Route(
        pattern: '/about',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'about'])
        ->name('site/about'),
    new Route(
        pattern: '/accreditations',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'accreditations'])
        ->name('site/accreditations'),
    new Route(
        pattern: '/oauth2autherror/{message}',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'oauth2autherror'])
        ->name('site/oauth2autherror'),
    new Route(
        pattern: '/adminmustmakeactive',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'adminmustmakeactive'])
        ->name('site/adminmustmakeactive'),
    new Route(
        pattern: '/emailnotverified',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'emailnotverified'])
        ->name('site/emailnotverified'),
    new Route(
        pattern: '/team',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'team'])
        ->name('site/team'),
    new Route(
        pattern: '/pricing',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'pricing'])
        ->name('site/pricing'),
    new Route(
        pattern: '/gateway-status',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'gatewayStatus'])
        ->name('site/gateway-status'),
    new Route(
        pattern: '/peppol-schematron-status',
        methods: [$mG, $mP],
    )
        ->action([SchematronStatusController::class, 'index'])
        ->name('site/peppol-schematron-status'),
    new Route(
        pattern: '/php-status',
        methods: [$mG, $mP],
    )
        ->action([PhpStatusController::class, 'index'])
        ->name('site/php-status'),
    new Route(
        pattern: '/peppol-status',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'peppolStatus'])
        ->name('site/peppol-status'),
    $getPostRoute(
        '/hmrc-api-status',
        [SiteController::class, 'hmrcApiStatus'],
        'site/hmrc-api-status',
    ),
    new Route(
        pattern: '/testimonial',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'testimonial'])
        ->name('site/testimonial'),
    new Route(
        pattern: '/contact',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'contact'])
        ->name('site/contact'),
    new Route(
        pattern: '/gallery',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'gallery'])
        ->name('site/gallery'),
    new Route(
        pattern: '/oauth2callbackresultunauthorised',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'oauth2callbackresultunauthorised'])
        ->name('site/oauth2callbackresultunauthorised'),
    new Route(
        pattern: '/usercancelledoauth2',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'usercancelledoauth2'])
        ->name('site/usercancelledoauth2'),
    new Route(
        pattern: '/forgotalert',
        methods: [$mG, $mP],
    )
        ->action([SiteAuthController::class, 'forgotalert'])
        ->name('site/forgotalert'),
    new Route(
        pattern: '/forgotemailfailed',
        methods: [$mG, $mP],
    )
        ->action([SiteAuthController::class, 'forgotemailfailed'])
        ->name('site/forgotemailfailed'),
    new Route(
        pattern: '/forgotusernotfound',
        methods: [$mG, $mP],
    )
        ->action([SiteAuthController::class, 'forgotusernotfound'])
        ->name('site/forgotusernotfound'),
    new Route(
        pattern: '/onetimepassworderror',
        methods: [$mG, $mP],
    )
        ->action([SiteAuthController::class, 'onetimepassworderror'])
        ->name('site/onetimepassworderror'),
    new Route(
        pattern: '/onetimepasswordfailure',
        methods: [$mG, $mP],
    )
        ->action([SiteAuthController::class, 'onetimepasswordfailure'])
        ->name('site/onetimepasswordfailure'),
    new Route(
        pattern: '/onetimepasswordsuccess',
        methods: [$mG, $mP],
    )
        ->action([SiteAuthController::class, 'onetimepasswordsuccess'])
        ->name('site/onetimepasswordsuccess'),
    new Route(
        pattern: '/privacypolicy',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'privacypolicy'])
        ->name('site/privacypolicy'),
    new Route(
        pattern: '/resetpasswordfailed',
        methods: [$mG, $mP],
    )
        ->action([SiteAuthController::class, 'resetpasswordfailed'])
        ->name('site/resetpasswordfailed'),
    new Route(
        pattern: '/resetpasswordsuccess',
        methods: [$mG, $mP],
    )
        ->action([SiteAuthController::class, 'resetpasswordsuccess'])
        ->name('site/resetpasswordsuccess'),
    new Route(
        pattern: '/signupfailed',
        methods: [$mG, $mP],
    )
        ->action([SiteAuthController::class, 'signupfailed'])
        ->name('site/signupfailed'),
    new Route(
        pattern: '/signupsuccess',
        methods: [$mG, $mP],
    )
        ->action([SiteAuthController::class, 'signupsuccess'])
        ->name('site/signupsuccess'),
    new Route(
        pattern: '/termsofservice',
        methods: [$mG, $mP],
    )
        ->action([SiteController::class, 'termsofservice'])
        ->name('site/termsofservice'),
    // Auth
    new Route(
        pattern: '/login',
        methods: [$mG, $mP],
    )
        // Outer: 300 total POSTs per 60 s on /login, regardless of IP.
        // Raised from 30 on 2026-07-28: a distributed bot run (dozens of
        // IPs, hundreds-to-thousands of hits each per
        // /var/log/apache2/*.log) kept this bucket permanently saturated,
        // locking out legitimate logins entirely — the global cap was
        // providing negative value at that traffic volume, since the
        // per-IP layer below already isolates any single attacking IP.
        // This raise is a stopgap, not a fix: the real fix for this
        // volume is blocking it at Cloudflare (WAF / rate-limit rule /
        // Bot Fight Mode), which the app-layer limiter was never meant to
        // substitute for.
        ->middleware(RateLimiter::global(300))
        // Inner: 5 per 60 s per real IP via CF-Connecting-IP
        ->middleware(RateLimiter::perIp(5, 'login_route'))
        ->action([AuthController::class, 'login'])
        ->name('auth/login'),
    new Get('/authclient')
        ->action([AuthController::class, 'authclient'])
        ->name('auth/authclient'),
    new Route(
        pattern: '/callback',
        methods: [$mG, $mP],
    )
        ->middleware(LRM::class)
        ->middleware(AuthAction::class)
        ->action([AuthController::class, 'callback'])
        ->name('auth/callback'),
    new Route(
        pattern: '/callbackDeveloperGovSandboxHmrc',
        methods: [$mG, $mP],
    )
        ->middleware(LRM::class)
        ->action([AuthController::class, 'callbackDeveloperGovSandboxHmrc'])
        ->name('auth/callbackDeveloperGovSandboxHmrc'),
    /*
     * token e.g. maskedToken, tokenType e.g. email-verification, facebook-access,
     * github-access
     * Related logic: see AuthController function getTokenType($provider)
     */
    new Route(
        pattern: '/callbackFacebook',
        methods: [$mG, $mP],
    )
        ->middleware(LRM::class)
        ->action([AuthController::class, 'callbackFacebook'])
        ->name('auth/callbackFacebook'),
    new Route(
        pattern: '/callbackGithub',
        methods: [$mG, $mP],
    )
        ->middleware(LRM::class)
        ->action([AuthController::class, 'callbackGithub'])
        ->name('auth/callbackGithub'),
    new Route(
        pattern: '/callbackGoogle',
        methods: [$mG, $mP],
    )
        ->middleware(LRM::class)
        ->action([AuthController::class, 'callbackGoogle'])
        ->name('auth/callbackGoogle'),
    new Route(
        pattern: '/callbackGovUk',
        methods: [$mG, $mP],
    )
        ->middleware(LRM::class)
        ->action([AuthController::class, 'callbackGovUk'])
        ->name('auth/callbackGovUk'),
    new Route(
        pattern: '/callbackLinkedIn',
        methods: [$mG, $mP],
    )
        ->middleware(LRM::class)
        ->action([AuthController::class, 'callbackLinkedIn'])
        ->name('auth/callbackLinkedIn'),
    new Route(
        pattern: '/callbackMicrosoftOnline',
        methods: [$mG, $mP],
    )
        ->middleware(LRM::class)
        ->action([AuthController::class, 'callbackMicrosoftOnline'])
        ->name('auth/callbackMicrosoftOnline'),
    new Route(
        pattern: '/callbackVKontakte',
        methods: [$mG, $mP],
    )
        ->middleware(LRM::class)
        ->action([AuthController::class, 'callbackVKontakte'])
        ->name('auth/callbackVKontakte'),
    new Route(
        pattern: '/callbackX',
        methods: [$mG, $mP],
    )
        ->middleware(LRM::class)
        ->action([AuthController::class, 'callbackX'])
        ->name('auth/callbackX'),
    new Route(
        pattern: '/callbackYandex',
        methods: [$mG, $mP],
    )
        ->middleware(LRM::class)
        ->action([AuthController::class, 'callbackYandex'])
        ->name('auth/callbackYandex'),
    new Post('/logout')
        ->action([AuthController::class, 'logout'])
        ->name('auth/logout'),
    new Route(
        pattern: '/showSetup',
        methods: [$mG, $mP],
    )
        ->middleware(LRM::class)
        ->action([AuthController::class, 'showSetup'])
        ->name('auth/showSetup'),
    new Route(
        pattern: '/ajaxShowSetup',
        methods: [$mG, $mP],
    )
        ->middleware(LRM::class)
        ->action([AuthController::class, 'ajaxShowSetup'])
        ->name('auth/ajaxShowSetup'),
    new Route(
        pattern: '/verifySetup',
        methods: [$mG, $mP],
    )
        ->action([AuthController::class, 'verifySetup'])
        ->name('auth/verifySetup'),
    new Route(
        pattern: '/verifyLogin',
        methods: [$mG, $mP],
    )
        ->action([AuthController::class, 'verifyLogin'])
        ->name('auth/verifyLogin'),
    new Route(
        pattern: '/regenerateCodes',
        methods: [$mG, $mP],
    )
        ->middleware(RoutePermission::check(Permissions::VIEW_INV))
        ->action([AuthController::class, 'regenerateCodes'])
        ->name('auth/regenerateCodes'),
    new Route(
        pattern: '/forgotpassword',
        methods: [$mG, $mP],
    )
        // Global path counter — 5 POSTs per 60 s; triggers email so kept tight
        ->middleware(RateLimiter::global(5))
        // Per real-IP via CF-Connecting-IP; CAS fail → 429
        ->middleware(RateLimiter::perIp(2, 'forgot_route'))
        ->action([ForgotPasswordController::class, 'forgot'])
        ->name('auth/forgotpassword'),
    new Route(
        pattern: '/resetpassword/resetpassword/{token}',
        methods: [$mG, $mP],
    )
        // Global path counter — 10 POSTs per 60 s; token gate makes this low-traffic
        ->middleware(RateLimiter::global(10))
        // Per real-IP via CF-Connecting-IP; CAS fail → 429
        ->middleware(RateLimiter::perIp(3, 'reset_route'))
        ->action([ResetPasswordController::class, 'resetpassword'])
        ->name('auth/resetpassword'),
    // email-verification token is masked before sending by email
    // and must be unmasked after inbox click. Refer to userinv/signup
    new Route(
        pattern: '/signup',
        methods: [$mG, $mP],
    )
        // Fix #2: global path counter — blocks botnet waves regardless of IP
        ->middleware(RateLimiter::global(50, 10))
        // Fix #1 & #3: per real-IP via CF-Connecting-IP; CAS fail → 429
        ->middleware(RateLimiter::perIp(5, 'signup'))
        ->action([SignupController::class, 'signup'])
        ->name('auth/signup'),
    new Route(
        pattern: '/change',
        methods: [$mG, $mP],
    )
        // Global path counter — 10 POSTs per 60 s regardless of IP
        ->middleware(RateLimiter::global(10))
        // Per real-IP via CF-Connecting-IP; CAS fail → 429
        ->middleware(RateLimiter::perIp(3, 'change_route'))
        ->action([ChangePasswordController::class, 'change'])
        ->name('auth/change'),
    new Group('/user')
        ->routes(
            // User
            new Route(
                pattern: '[/{page:\d+}]',
                methods: ['GET', 'POST'],
            )
                ->name('user/index')
                ->action([UserController::class, 'index']),
            // Profile page
            new Get('/{login}')
                ->action([UserController::class, 'profile'])
                ->name('user/profile'),
        ),
    new Group('/api')
        ->middleware(XmlDataResponseMiddleware::class)
        ->middleware(ApiDataWrapper::class)
        ->routes(
            new Get('/info/v1')
                ->name('api/info/v1')
                ->action(function (DRFI $responseFactory) {
                    return $responseFactory->createResponse(
                        ['version' => '1.0', 'author' => 'yiisoft']
                    );
                }),
            new Get('/info/v2')
                ->name('api/info/v2')
                ->middleware(JsonDataResponseMiddleware::class)
                ->action(ApiInfo::class),
            new Get('/user')
                ->name('api/user/index')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ApiUserController::class, 'index']),
            new Get('/user/{login}')
                ->name('api/user/profile')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->middleware(JsonDataResponseMiddleware::class)
                ->action([ApiUserController::class, 'profile']),
        ),
];
