<?php

declare(strict_types=1);

use App\Auth\Asset\AuthAegisTotpKeypadAsset;

use App\Asset\AppCdnAsset as AppCdn;
use App\Asset\AppNodeModulesAsset as AppNm;
use App\Asset\CookieConsentAsset;
use App\Widget\PerformanceMetrics;
use App\Invoice\Php\PhpWarningBanner;
use App\Invoice\Schema\SchemaBuildNotice;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Button;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\Html as TagHtml;
use Yiisoft\Html\Tag\I;
use Yiisoft\Html\Tag\Label;
use Yiisoft\Html\Tag\Link;
use Yiisoft\Html\Tag\Meta;
use Yiisoft\Html\Tag\Title;
use App\Invoice\Asset\BootstrapCdnCssOnlyAsset as BsCdnCss;
use App\Invoice\Asset\BootstrapCssOnlyAsset as BsNmCss;
use App\Invoice\Asset\BootstrapCdnJsOnlyAsset as BsCdnJs;
use App\Invoice\Asset\BootstrapJsOnlyAsset as BsNmJs;
use Yiisoft\Bootstrap5\ButtonSize;
use Yiisoft\Bootstrap5\ButtonVariant;
use Yiisoft\Bootstrap5\Dropdown;
use Yiisoft\Bootstrap5\DropdownItem;
use Yiisoft\Bootstrap5\Nav;
use Yiisoft\Bootstrap5\NavBarExpand;
use Yiisoft\Bootstrap5\NavBarPlacement;
use Yiisoft\Bootstrap5\NavLink;
use Yiisoft\Bootstrap5\NavBar;
use Yiisoft\Bootstrap5\NavStyle;
use Yiisoft\Yii\AuthClient\Asset\AuthChoiceAsset;

/**
 * @var Yiisoft\Assets\AssetManager $assetManager
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Session\SessionInterface $session
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\View\WebView  $this
 *
 * Related logic: see ..\config\common\params.php
 *         'yiisoft/yii-view' => [
 *             'viewPath' => '@views',
 *              //'layout' => '@views/layout/main.php',
 *              'layout' => '@views/layout/templates/soletrader/main.php'
 *          ],
 * @var App\Infrastructure\Persistence\User\User|null $user
 * @var bool $mobilePreview Staff only: show the floating Mobile Preview button
 * @var bool $appCdnNotNodeModule
 * @var bool $invCdnNotNodeModule
 * @var bool $bootstrap5CdnNotNodeModule
 * @var bool $debugMode
 * @var bool $noFrontPageAbout
 * @var bool $noFrontPageAccreditations
 * @var bool $noFrontPageContactUs
 * @var bool $noFrontPageGallery
 * @var bool $noFrontPagePricing
 * @var bool $noFrontPageTeam
 * @var bool $noFrontPageTestimonial
 * @var bool $noFrontPage
 * @var bool $noFrontPagePrivacyPolicy
 * @var bool $noFrontPageTermsOfService
 * @var bool $noFrontPageGatewayStatus
 * @var bool $noFrontPagePeppolStatus
 * @var bool $noFrontPagePeppolSchematronStatus
 * @var bool $noFrontPagePhpStatus
 * @var string|null $phpWarning Administrators only: PHP needs attention
 * @var string $phpWarningUrl
 * @var bool $noFrontPageHmrcApiStatus
 * @var bool $noFrontPageWebshop
 * @var bool $stopLoggingIn
 * @var bool $stopSigningUp
 * @var bool $stopHomecareSigningUp
 * @var string $bootstrap5LayoutMainNavbarFont
 * @var string $bootstrap5LayoutMainNavbarFontSize
 * @var string $companySeoDescription
 * @var string $content
 * @var string $companyFaceBook
 * @var string $companyLinkedIn
 * @var string $companyLogoHeight
 * @var string $companyLogoMargin
 * @var string $companyLogoWidth
 * @var string $companySlack
 * @var string $companyTwitter
 * @var string $companyWeb
 * @var string $companyWhatsApp
 * @var string $csrf
 * @var string $brandLabel
 * @var string $logoPath
 * @var string $title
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
 */
$assetManager->register($bootstrap5CdnNotNodeModule ? BsCdnCss::class : BsNmCss::class);
$assetManager->register($bootstrap5CdnNotNodeModule ? BsCdnJs::class : BsNmJs::class);
$assetManager->register($appCdnNotNodeModule ? AppCdn::class : AppNm::class);
$assetManager->register(AuthAegisTotpKeypadAsset::class);
$assetManager->register(AuthChoiceAsset::class);
$assetManager->register(CookieConsentAsset::class);

$this->addCssFiles($assetManager->getCssFiles());
$this->addCssStrings($assetManager->getCssStrings());
$this->addJsFiles($assetManager->getJsFiles());
$this->addJsStrings($assetManager->getJsStrings());
$this->addJsVars($assetManager->getJsVars());
$t = $translator;
$isGuest = $user === null;
$session->set('_language', $currentRoute->getArgument('_language'));
$this->beginPage();
/**
 * Related logic: see ./src/ViewInjection/LayoutViewInjection getLayoutParameters
 *  e.g. $title, $brandLabel, $companyWeb
 */
$this->setTitle($title);
?>
<!DOCTYPE html>
<?php
echo new TagHtml()
    ->addAttributes(['class' => 'h-100'])
    ->lang($currentRoute->getArgument('_language') ?? 'en');
 echo Html::openTag('head'); //1
  echo Meta::documentEncoding('utf-8');
  echo Meta::data('robots', 'INDEX,FOLLOW');
  echo Meta::data('viewport', 'width=device-width, initial-scale=1');
  // Search Engine Optimization (SEO)
  echo Meta::data('description', $companySeoDescription);
  // Avoid 'ranking splitting' by identifying the real source
  // Settings ... Company Public Details ... web
  // Related logic: src\ViewInjection\CommonViewInjection.php
  echo new Link()->rel('canonical')->href($companyWeb ?:
    'https://yiiframework.com');
  if ($bootstrap5CdnNotNodeModule || $appCdnNotNodeModule) {
      echo new Link()->rel('preconnect')->href('https://cdn.jsdelivr.net');
      echo new Link()->rel('dns-prefetch')->href('//cdn.jsdelivr.net');
  }
   echo new Title()
       ->content($this->getTitle() ? Html::encode($this->getTitle()) : ''); //3
 $this->head();
 echo Html::closeTag('head'); //1
 echo Html::openTag('body',
        ['class' =>
        'cover-container-fluid d-flex w-100 h-100 mx-auto flex-column']
        + ($mobilePreview ? ['data-mobile-preview' => '1'] : [])); //1
  echo Html::openTag('header', ['class' => 'mb-auto']); //2
    $this->beginBody();
    echo PhpWarningBanner::html(
        $phpWarning,
        $phpWarningUrl,
        $t->translate('php.banner.link'),
    );
    echo SchemaBuildNotice::html(
        $_ENV,
        !$isGuest,
        $t->translate('schema.build.notice'),
        $t->translate('schema.build.loading'),
        $t->translate('schema.build.took'),
        microtime(true) - ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true)),
    );
   echo NavBar::widget()
        ->addClass('navbar navbar-dark navbar-expand-sm')
        ->addCssStyle([
            'background' => 'linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%)',
            'color' => 'white',
            'font-size' => $bootstrap5LayoutMainNavbarFontSize,
            'font-family' => $bootstrap5LayoutMainNavbarFont,
            'font-weight' => 'bold',
        ])
        ->addAttributes([])
        ->brandImage($logoPath)
        ->brandImageAttributes(['margin' => $companyLogoMargin ?: '10',
            'width' => $companyLogoWidth ?:
                ($bootstrap5LayoutMainNavbarFontSize ?: '100'),
            'height' => $companyLogoHeight ?:
                ($bootstrap5LayoutMainNavbarFontSize ?: '50')])
        ->brandText($brandLabel)
        ->brandAttributes([
            'style' => 'font-size: '
                . $bootstrap5LayoutMainNavbarFontSize
                . 'px; font-family: '
                . $bootstrap5LayoutMainNavbarFont
                . '; padding-left: 12px; color: #fff;',
        ])
        ->brandUrl($urlGenerator->generate('site/index'))
        ->container(false)
        ->containerAttributes([])
        ->expand(NavBarExpand::LG)
        ->id('navbar')
        ->innerContainerAttributes(['class' => 'container-md'])
        ->placement(NavBarPlacement::STICKY_TOP)
        ->begin();
    echo Dropdown::widget()
         ->addClass('dropdown bi bi-translate')
         ->addAttributes([
             'style' => 'font-size: '
                . $bootstrap5LayoutMainNavbarFontSize . 'px; color: black;',
             'url' => '#',
         ])
         ->addTogglerCssStyle([
            'font-size' => $bootstrap5LayoutMainNavbarFontSize . 'px',
            'font-family' => $bootstrap5LayoutMainNavbarFont,
         ])
         ->togglerVariant(ButtonVariant::LIGHT)
         ->togglerContent($currentLocaleFlag)
         ->togglerSize(ButtonSize::SMALL)
         ->items(
             $afZA, $arBH, $az,
             $beBY, $bs, $zhCN, $zhTW, $en,
             $fil, $fr, $gdGB, $haNG, $heIL,
             $igNG, $nl, $de, $id, $it, $ja, $pl, $ptBR,
             $ru, $sk, $sl, $es, $uk, $uz, $vi, $yoNG, $zuZA
         )->render();
    $currentPath = $currentRoute->getUri()?->getPath();
   echo null !== $currentPath ?
      Nav::widget()
      ->addCssStyle([
        'font-size' => $bootstrap5LayoutMainNavbarFontSize . 'px',
        'font-family' => $bootstrap5LayoutMainNavbarFont,
      ])
      ->items(
       NavLink::to(
            new Label()
           ->attributes([
               'class' => $debugMode ? 'bi bi-info-circle' : '',
               'style' => 'font-size: '
                    . $bootstrap5LayoutMainNavbarFontSize
                    . 'px; color: cornflowerblue;',
               'data-bs-toggle' => 'tooltip',
               'title' => $debugMode ?
                '..\invoice\resources\views\layout\templates\soletrader\main.php'
                   . ' && config/common/params.php yiisoft/yii-view layouts' : '',
            ]),
            '',
            //active
            $debugMode,
            //disabled
            !$debugMode,
            //encode label
            false,
        ),
        NavLink::to(
             new Label()
            ->attributes([
                'class' => 'bi bi-info-circle-fill text-info',
                'style' => 'font-size: '
                    . $bootstrap5LayoutMainNavbarFontSize
                    . 'px; color: cornflowerblue;',
            ])
            ->content(str_repeat(' ', 1) . $t->translate('menu.about')),
            $urlGenerator->generate('site/about'),
            $isGuest && !$noFrontPageAbout,
            !$isGuest && $noFrontPageAbout,
            false,
            [],
            [],
            $isGuest && !$noFrontPageAbout,
        ),
        // Same guest-only, no_front_webshop_page-gated visibility as every
        // other front-page link here (Settings...Front Page) — see
        // resources/views/invoice/setting/views/partial_settings_front_page.php
        // and src/ViewInjection/LayoutViewInjection.php's own
        // noFrontPageWebshop. `shop/catalog/index` sits outside the
        // `/{_language}` group (config/common/routes/routes-shop.php's
        // own docblock), so — unlike every other generate() call in this
        // file — no `_language` argument is needed here.
        NavLink::to(
             new Label()
            ->attributes(['class' => 'bi bi-bag-fill text-white'])
            ->content(str_repeat(' ', 1) . $t->translate('menu.webshop')),
            $urlGenerator->generate('shop/catalog/index'),
            $isGuest && !$noFrontPageWebshop,
            !$isGuest && $noFrontPageWebshop,
            false,
            [],
            [],
            $isGuest && !$noFrontPageWebshop,
        ),
        NavLink::to(
             new Label()
            ->attributes([
                'class' => 'bi bi-patch-check text-success',
            ])
            ->content(str_repeat(' ', 1)
                . $t->translate('menu.accreditations')),
            $urlGenerator->generate('site/accreditations'),
            $isGuest && !$noFrontPageAccreditations,
            !$isGuest && $noFrontPageAccreditations,
            false,
            [],
            [],
            $isGuest && !$noFrontPageAccreditations,
        ),
        NavLink::to(
             new Label()
            ->attributes(['class' => 'bi bi-images text-warning'])
            ->content(str_repeat(' ', 1) . $t->translate('menu.gallery')),
            $urlGenerator->generate('site/gallery'),
            $isGuest && !$noFrontPageGallery,
            !$isGuest && $noFrontPageGallery,
            false,
            [],
            [],
            $isGuest && !$noFrontPageGallery,
        ),
        NavLink::to(
             new Label()
            ->attributes(['class' => 'bi bi-people-fill text-info'])
            ->content(str_repeat(' ', 1) . $t->translate('menu.team')),
            $urlGenerator->generate('site/team'),
            $isGuest && !$noFrontPageTeam,
            !$isGuest && $noFrontPageTeam,
            false,
            [],
            [],
            $isGuest && !$noFrontPageTeam,
        ),
        NavLink::to(
             new Label()
            ->attributes(['class' => 'bi bi-tags-fill text-danger'])
            ->content(str_repeat(' ', 1) . $t->translate('menu.pricing')),
            $urlGenerator->generate('site/pricing'),
            $isGuest && !$noFrontPagePricing,
            !$isGuest && $noFrontPagePricing,
            false,
            [],
            [],
            $isGuest && !$noFrontPagePricing,
        ),
        NavLink::to(
             new Label()
            ->attributes(['class' => 'bi bi-credit-card-2-front-fill text-white'])
            ->content(str_repeat(' ', 1)
                . $t->translate('menu.gateway.status')),
            $urlGenerator->generate('site/gateway-status'),
            $isGuest && !$noFrontPageGatewayStatus,
            !$isGuest && $noFrontPageGatewayStatus,
            false,
            [],
            [],
            $isGuest && !$noFrontPageGatewayStatus,
        ),
        NavLink::to(
             new Label()
            ->attributes(['class' => 'bi bi-diagram-3-fill text-white'])
            ->content(str_repeat(' ', 1)
                . $t->translate('menu.peppol.status')),
            $urlGenerator->generate('site/peppol-status'),
            $isGuest && !$noFrontPagePeppolStatus,
            !$isGuest && $noFrontPagePeppolStatus,
            false,
            [],
            [],
            $isGuest && !$noFrontPagePeppolStatus,
        ),
        NavLink::to(
             new Label()
            ->attributes(['class' => 'bi bi-file-earmark-code-fill text-white'])
            ->content(str_repeat(' ', 1)
                . $t->translate('menu.schematron.status')),
            $urlGenerator->generate('site/peppol-schematron-status'),
            $isGuest && !$noFrontPagePeppolSchematronStatus,
            !$isGuest && $noFrontPagePeppolSchematronStatus,
            false,
            [],
            [],
            $isGuest && !$noFrontPagePeppolSchematronStatus,
        ),
        NavLink::to(
             new Label()
            ->attributes(['class' => 'bi bi-filetype-php text-white'])
            ->content(str_repeat(' ', 1)
                . $t->translate('menu.php.status')),
            $urlGenerator->generate('site/php-status'),
            $isGuest && !$noFrontPagePhpStatus,
            !$isGuest && $noFrontPagePhpStatus,
            false,
            [],
            [],
            $isGuest && !$noFrontPagePhpStatus,
        ),
        NavLink::to(
             new Label()
            ->attributes(['class' => 'bi bi-plug-fill text-white'])
            ->content(str_repeat(' ', 1)
                . $t->translate('menu.hmrc.api.status')),
            $urlGenerator->generate('site/hmrc-api-status'),
            $isGuest && !$noFrontPageHmrcApiStatus,
            !$isGuest && $noFrontPageHmrcApiStatus,
            false,
            [],
            [],
            $isGuest && !$noFrontPageHmrcApiStatus,
        ),
        NavLink::to(
             new Label()
            ->attributes(['class' => 'bi bi-file-ruled text-secondary'])
            ->content(str_repeat(' ', 1)
                . $t->translate('menu.testimonial')),
            $urlGenerator->generate('site/testimonial'),
            $isGuest && !$noFrontPageTestimonial,
            !$isGuest && $noFrontPageTestimonial,
            false,
            [],
            [],
            $isGuest && !$noFrontPageTestimonial,
        ),
        NavLink::to(
             new Label()
            ->attributes(['class' => 'bi bi-file-text text-light'])
            ->content(str_repeat(' ', 1)
                . $t->translate('menu.privacy.policy')),
            $urlGenerator->generate('site/privacypolicy'),
            $isGuest && !$noFrontPagePrivacyPolicy,
            !$isGuest && $noFrontPagePrivacyPolicy,
            false,
            [],
            [],
            $isGuest && !$noFrontPagePrivacyPolicy,
        ),
        NavLink::to(
             new Label()
            ->attributes(['class' => 'bi bi-file-text-fill text-light'])
            ->content(str_repeat(' ', 1)
                . $t->translate('menu.terms.of.service')),
            $urlGenerator->generate('site/termsofservice'),
            $isGuest && !$noFrontPageTermsOfService,
            !$isGuest && $noFrontPageTermsOfService,
            false,
            [],
            [],
            $isGuest && !$noFrontPageTermsOfService,
        ),
        NavLink::to(
             new Label()
            ->attributes(['class' => 'bi bi-person-lines-fill text-primary'])
            ->content(str_repeat(' ', 1)
                . $t->translate('menu.contact.us')),
            $urlGenerator->generate('site/contact'),
            $isGuest && !$noFrontPageContactUs,
            !$isGuest && $noFrontPageContactUs,
            false,
            [],
            [],
            $isGuest && !$noFrontPageContactUs,
        ),
        NavLink::to(
             new Label()
            ->attributes(['class' => 'bi bi-door-open-fill text-white'])
            ->content(str_repeat(' ', 1)
                . $t->translate('menu.login')),
            $urlGenerator->generate('auth/login'),
            $isGuest && !$stopLoggingIn,
            !$isGuest && $stopLoggingIn,
            false,
            [],
            [],
            $isGuest && !$stopLoggingIn,
        ),
        NavLink::to(
             new Label()
            ->attributes([
                'class' => 'bi bi-person-plus-fill text-warning',
                'data-bs-toggle' => 'tooltip',
                'title' => str_repeat(' ', 1)
                    . $t->translate('setup.create.user'),
            ])
            ->content(str_repeat(' ', 1) . $t->translate('menu.signup')),
            $urlGenerator->generate('auth/signup'),
            $isGuest && !$stopSigningUp,
            !$isGuest && $stopSigningUp,
            false,
            [],
            [],
            $isGuest && !$stopSigningUp,
        ),
        NavLink::to(
             new Label()
            ->attributes([
                'class' => 'bi bi-house-heart-fill text-danger',
                'data-bs-toggle' => 'tooltip',
                'title' => str_repeat(' ', 1)
                    . $t->translate('homecare.signup.title'),
            ])
            ->content(str_repeat(' ', 1) . $t->translate('homecare.signup.title')),
            $urlGenerator->generate('homecare/signup'),
            $isGuest && !$stopHomecareSigningUp,
            !$isGuest && $stopHomecareSigningUp,
            false,
            [],
            [],
            $isGuest && !$stopHomecareSigningUp,
        ),
        NavLink::to(
            /**
             * Only render the logout button if user is an authenticated
             *  user i.e. not guest
             */
            $isGuest && !$stopLoggingIn
                ? ''
                :  new Form()
                    ->post($urlGenerator->generate('auth/logout'))
                    ->csrf($csrf)
                    ->open()
                    . '<div class="mb-1">'
                    . Button::submit(
                        (new I())->addClass('bi bi-box-arrow-right me-1')->render()
                        . Html::encode($t->translate('logout',
                            ['login' =>
                                Html::encode(null !== $user ?
                                    $user->getLogin() : '')])),
                    )
                    ->encode(false)
                    ->addClass('btn btn-outline-danger')
                    ->addStyle('font-size: '
                    . $bootstrap5LayoutMainNavbarFontSize
                    . 'px; padding: '
                    . ((int) $bootstrap5LayoutMainNavbarFontSize * 0.15)
                    . 'px '
                    . ((int) $bootstrap5LayoutMainNavbarFontSize * 0.4) . 'px;')
                    . '</div>'
                    .  new Form()->close(),
            encodeLabel: false,
        ),
    )
    ->styles(NavStyle::NAVBAR) : '';
   echo NavBar::end();
  echo Html::closeTag('header'); //2
  echo Html::openTag('main', ['class' => 'container py-3']); //2
   /**
    * Related logic: see ./resources/views/site/index.php
    */
   echo $content;
  echo Html::closeTag('main'); //2
  echo Html::openTag('footer', ['class' => 'mt-auto py-3',
      'style' => 'background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%,'
      . ' #0f3460 100%);']); //2
   echo Html::openTag('div', ['class' =>
            'd-flex flex-fill align-items-center container-fluid']); //3
    echo Html::openTag('div', ['class' => 'd-flex flex-fill float-start']); //4
     echo new A()
          ->href($companyWeb)
          ->addClass('text-decoration-none')
          ->addAttributes(['target' => '_blank', 'rel' => 'noopener'])
          ->content($brandLabel . ' - ' . date('Y') . ' -' )
          ->render();
      echo new A()
          ->id('cookie-consent-reopen')
          ->href('#')
          ->addClass('text-white text-decoration-underline small ms-2')
          ->content($t->translate('cookie.consent.preferences'))
          ->render();
      echo Html::openTag('div', ['class' => 'ms-2 text-white']); //5
       echo PerformanceMetrics::widget();
      echo Html::closeTag('div'); //5
    echo Html::closeTag('div'); //4
    echo Html::openTag('div', ['class' => 'float-end']); //4
     $txtDecorNonePx1 = 'text-decoration-none px-1';
     echo new A()
          ->href($companyWeb)
          ->addClass($txtDecorNonePx1)
          ->addAttributes(['target' => '_blank', 'rel' => 'noopener'])
          ->content(new I()->addClass('bi bi-github text-white'))
          ->render();
     echo new A()
          ->href($companySlack)
          ->addClass($txtDecorNonePx1)
          ->addAttributes(['target' => '_blank', 'rel' => 'noopener'])
          ->content(new I()->addClass('bi bi-slack text-white'))
          ->render();
     echo new A()
          ->href($companyFaceBook)
          ->addClass($txtDecorNonePx1)
          ->addAttributes(['target' => '_blank', 'rel' => 'noopener'])
          ->content(new I()->addClass('bi bi-facebook text-white'))
          ->render();
     echo new A()
          ->href($companyTwitter)
          ->addClass($txtDecorNonePx1)
          ->addAttributes(['target' => '_blank', 'rel' => 'noopener'])
          ->content(new I()->addClass('bi bi-twitter text-white'))
          ->render();
     echo new A()
          ->href($companyWhatsApp)
          ->addClass($txtDecorNonePx1)
          ->addAttributes(['target' => '_blank', 'rel' => 'noopener'])
          ->content(new I()->addClass('bi bi-whatsapp text-white'))
          ->render();
     echo new A()
          ->href($companyLinkedIn)
          ->addClass($txtDecorNonePx1)
          ->addAttributes(['target' => '_blank', 'rel' => 'noopener'])
          ->content(new I()->addClass('bi bi-linkedin text-white'))
          ->render();
    echo Html::closeTag('div'); //4
   echo Html::closeTag('div'); //3
  echo Html::closeTag('footer'); //2
  echo Html::tag('style', '
   .navbar { box-shadow: 0 2px 10px rgba(0,0,0,0.4); }
   /* The language dropdown items (below the navbar-toggler) hardcode
      color: black inline, but nothing on this page explicitly sets the
      dropdown-menu popup background — only bootstrap.min.css is loaded
      here (no data-bs-theme, no custom CSS variables), so it is relying
      entirely on the stock Bootstrap default rather than something this
      layout controls directly. Pinning it explicitly removes any doubt. */
   .navbar .dropdown-menu { background-color: #fff; }
   .navbar .nav-link { color: rgba(255,255,255,0.8) !important; transition: color 0.15s; }
   .navbar .nav-link:hover { color: #fff !important; }
   .navbar .nav-link.active { color: #fff !important; }
   footer a { transition: opacity 0.2s; }
   footer a:hover { opacity: 1 !important; }
   footer a:hover .bi-github   { color: #f0f6fc; }
   footer a:hover .bi-slack    { color: #e01e5a; }
   footer a:hover .bi-facebook { color: #1877f2; }
   footer a:hover .bi-twitter  { color: #1da1f2; }
   footer a:hover .bi-whatsapp { color: #25d366; }
   footer a:hover .bi-linkedin { color: #0a66c2; }
   /* #cookie-consent-banner below also carries the Bootstrap d-flex
      utility (display: flex !important) so its content lays out
      correctly while shown -- but that !important beats the plain
      (non-important) `[hidden] { display: none }` rule browsers apply
      by default, so cookie-consent.ts setting the hidden property true
      left the banner still visually on screen after Accept/Decline
      (confirmed live 2026-09-12: cookie_consent cookie set correctly,
      banner stayed put). This re-asserts the override d-flex defeated. */
   #cookie-consent-banner[hidden] { display: none !important; }
   /* Fade out instead of vanishing instantly (cookie-consent.ts adds
      this class first, then sets [hidden] once the transition ends or
      a 300ms fallback timeout fires -- whichever comes first). Skipped
      entirely for a visitor who has asked for reduced motion. */
   #cookie-consent-banner { opacity: 1; transition: opacity .3s ease; }
   #cookie-consent-banner.cookie-consent-hiding { opacity: 0; }
   @media (prefers-reduced-motion: reduce) {
     #cookie-consent-banner { transition: none; }
   }
  ');
  // Cookie consent banner -- hidden by default (the `hidden` boolean
  // attribute) so a returning visitor with an existing cookie_consent
  // cookie never sees a flash of it; cookie-consent.ts (registered via
  // CookieConsentAsset above) unhides it on DOMContentLoaded only when
  // that cookie is absent. See privacypolicy.php's "Cookies Policy /
  // Notice Acceptance Cookies" paragraph -- this is what makes that
  // paragraph literally true rather than aspirational boilerplate.
  echo new Div()
      ->id('cookie-consent-banner')
      ->addAttributes([
          'hidden' => true,
          // Screen readers: announce this region when it appears
          // (role=region + aria-label make it findable/nameable at
          // all, since it isn't a <nav>/<main>/<form> landmark;
          // aria-live=polite is what actually triggers the
          // announcement once JS clears the hidden attribute).
          'role' => 'region',
          'aria-label' => $t->translate('cookie.consent.preferences'),
          'aria-live' => 'polite',
      ])
      ->addClass(
          'position-fixed bottom-0 start-0 end-0 d-flex flex-wrap'
          . ' align-items-center justify-content-between gap-2 p-3',
      )
      ->addStyle([
          'background' => 'rgba(15,23,42,.95)',
          'color' => '#fff',
          'z-index' => '1080',
      ])
      ->content(
          new Div()
              ->addClass('flex-grow-1')
              ->content(
                  $t->translate('cookie.consent.message'),
                  ' ',
                  new A()
                      ->href($urlGenerator->generate('site/privacypolicy'))
                      ->addClass('link-light text-decoration-underline')
                      ->content($t->translate('menu.privacy.policy')),
              ),
          new Div()
              ->addClass('d-flex gap-2')
              ->content(
                  new Button()
                      ->type('button')
                      ->id('btn-cookie-consent-decline')
                      ->addClass('btn btn-outline-light btn-sm')
                      ->content($t->translate('cookie.consent.decline')),
                  new Button()
                      ->type('button')
                      ->id('btn-cookie-consent-accept')
                      // Same btn-outline-light styling as Decline, not
                      // solid btn-light -- an ICO/CNIL "equal
                      // prominence" point: a consent banner where
                      // Accept is visually heavier than Reject/Decline
                      // is a recognized dark pattern.
                      ->addClass('btn btn-outline-light btn-sm')
                      ->content($t->translate('cookie.consent.accept')),
              ),
      )
      ->render();
  $this->endBody();
 echo Html::closeTag('body'); //1
echo Html::closeTag('html');
$this->endPage(true);
