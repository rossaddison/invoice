<?php

declare(strict_types=1);

namespace Tests\PHPUnit\Invoice;

use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\EmailTemplate\EmailTemplateRepository;
use App\Invoice\Group\GroupRepository;
use App\Invoice\Helpers\CountryHelper;
use App\Invoice\Helpers\Peppol\PeppolArrays;
use App\Invoice\PaymentMethod\PaymentMethodRepository;
use App\Invoice\Setting\LocalePolicy;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\Company\CompanyRepository;
use App\Invoice\Setting\SettingTabIndexDeps;
use App\Invoice\Setting\Trait\SettingTabPartialsTrait;
use App\Invoice\System\PhpVersionCheckResult;
use App\Invoice\System\PhpVersionCheckService;
use App\Invoice\TaxRate\TaxRateRepository;
use App\Invoice\Worker\WorkerRepository;
use PHPUnit\Framework\TestCase;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The second half of the Settings tabs' partials was taken out of SettingController::tabIndex() into a trait to keep
 * that method within SonarQube's length limit. The tabs must still be rendered, each under its own key and in the same
 * order as before.
 */
final class SettingTabPartialsTest extends TestCase
{
    private const array LATER_TABS = [
        'mpdf', 'mtd', 'projects_tasks', 'vat_registered', 'peppol_electronic_invoicing', 'peppol_access_point',
        'invoiceplane', 'qrcode', 'telegram', 'whatsapp', 'location', 'homecare', 'tfa', 'turnstile', 'security',
        'system_updates', 'backup', 'bootstrap5',
    ];

    public function testEveryLaterTabIsRenderedUnderItsOwnKeyInTheOldOrder(): void
    {
        $renderer = $this->createStub(WebViewRenderer::class);
        $renderer->method('renderPartialAsString')->willReturnCallback(static fn (string $view): string => $view);
        $settings = $this->createStub(SettingRepository::class);
        $settings->method('getConfigPeppol')->willReturn(['TaxCurrencyCode' => '']);
        $settings->method('getConfigCompanyDetails')->willReturn(['tax_currency' => 'GBP']);
        $settings->method('getSetting')->willReturn('');
        $session = $this->createStub(SessionInterface::class);
        $session->method('get')->willReturn('en');
        $deps = new SettingTabIndexDeps(
            $this->createStub(EmailTemplateRepository::class),
            $this->createStub(GroupRepository::class),
            $this->createStub(PaymentMethodRepository::class),
            $this->createStub(TaxRateRepository::class),
            $this->createStub(CategorySecondaryRepository::class),
            $this->createStub(WorkerRepository::class),
            $this->createStub(CompanyRepository::class),
        );
        $phpVersion = $this->createStub(PhpVersionCheckService::class);
        $phpVersion->method('getCached')->willReturn($this->createStub(PhpVersionCheckResult::class));

        $host = new class ($renderer, $settings, $session) {
            use SettingTabPartialsTrait;

            public function __construct(
                private readonly WebViewRenderer $webViewRenderer,
                private readonly SettingRepository $sR,
                private readonly SessionInterface $session,
            ) {
            }

            // the real ones are in SettingOptionsDataTrait and SettingsTabBootstrap5
            public function optionsDataWorkers(WorkerRepository $wR): array
            {
                return [];
            }

            public function bootstrap5Partial(): string
            {
                return 'bootstrap5';
            }

            /** @return array<string, string> */
            public function render(
                SettingTabIndexDeps $deps,
                PhpVersionCheckService $phpVersionCheckService,
                LocalePolicy $localePolicy,
            ): array {
                return $this->laterTabPartials(
                    '//invoice/setting/views/partial_settings_',
                    $deps,
                    $phpVersionCheckService,
                    $localePolicy,
                    new CountryHelper(),
                    new PeppolArrays(),
                );
            }
        };

        $partials = $host->render($deps, $phpVersion, new LocalePolicy($settings, ['en' => 'en-US']));

        $this->assertSame(self::LATER_TABS, array_keys($partials));
        $this->assertSame('//invoice/setting/views/partial_settings_mpdf', $partials['mpdf']);
        $this->assertSame('//invoice/setting/views/partial_settings_security', $partials['security']);
    }
}
