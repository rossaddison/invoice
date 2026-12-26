<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\PaymentInformation;

use App\Infrastructure\Persistence\Company\Company;
use App\Infrastructure\Persistence\CompanyPrivate\CompanyPrivate;
use App\Invoice\Company\CompanyRepository;
use App\Invoice\CompanyPrivate\CompanyPrivateRepository;
use App\Invoice\PaymentInformation\PaymentInformationLogoRenderer;
use App\Invoice\Setting\SettingRepository;
use DateTime;
use Generator;
use Mockery\MockInterface;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The logo on the payment page follows the same dates as the layouts: the
 * current company's record whose dates include today, else the default logo.
 * Virtual data only.
 */
#[Test]
final class PaymentInformationLogoRendererTest
{
    /** @var array<string, mixed> */
    private array $rendered = [];

    /**
     * @param list<object> $rows
     * @return EntityReader<array-key, object>
     */
    private function reader(array $rows): EntityReader
    {
        /** @var EntityReader<array-key, object>&MockInterface $reader */
        $reader = TypedMock::of(EntityReader::class);
        $reader->shouldReceive('getIterator')->andReturnUsing(
            static function () use ($rows): Generator {
                yield from $rows;
            },
        );

        return $reader;
    }

    private function company(int $id, int $current): Company
    {
        $company = new Company();
        $company->setId($id);
        $company->setCurrent($current);

        return $company;
    }

    private function logo(string $file, ?string $start, ?string $end): CompanyPrivate
    {
        $logo = new CompanyPrivate(
            company_id: 1,
            logo_filename: $file,
            logo_width: 90,
            logo_height: 45,
            logo_margin: 5,
        );
        $logo->setStartDate(null === $start ? null : new DateTime($start));
        $logo->setEndDate(null === $end ? null : new DateTime($end));

        return $logo;
    }

    /**
     * @param list<Company> $companies
     * @param list<CompanyPrivate> $logos
     * @return array<string, mixed>
     */
    private function parameters(
        array $companies,
        array $logos,
        string $publicLogo = 'logo',
    ): array {
        $this->rendered = [];
        $rendered = &$this->rendered;
        $companyRepository = TypedMock::of(CompanyRepository::class);
        $companyRepository->shouldReceive('findAllPreloaded')
            ->andReturn($this->reader($companies));
        $privateRepository = TypedMock::of(CompanyPrivateRepository::class);
        $privateRepository->shouldReceive('findAllPreloaded')
            ->andReturn($this->reader($logos));
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')->andReturn('0');
        $settings->shouldReceive('publicLogo')->andReturn($publicLogo);
        $views = TypedMock::of(WebViewRenderer::class);
        $views->shouldReceive('renderPartialAsString')->andReturnUsing(
            /** @param array<string, mixed> $parameters */
            static function (
                string $view,
                array $parameters,
            ) use (&$rendered): string {
                $rendered = $parameters;
                return '';
            },
        );

        (new PaymentInformationLogoRenderer(
            $companyRepository,
            $privateRepository,
            $settings,
            $views,
        ))->companyLogo();

        return $this->rendered;
    }

    public function aLogoWhoseDatesIncludeTodayIsShown(): void
    {
        $parameters = $this->parameters(
            [$this->company(1, 1)],
            [$this->logo('brand.png', '2000-01-01', '2999-01-01')],
        );

        Assert::same($parameters['src'], '/logo/brand.png');
        Assert::same($parameters['logoWidth'], 90);
        Assert::same($parameters['logoHeight'], 45);
        Assert::same($parameters['logoMargin'], 5);
    }

    public function aLogoWithBlankDatesIsShown(): void
    {
        $parameters = $this->parameters(
            [$this->company(1, 1)],
            [$this->logo('brand.png', null, null)],
        );

        Assert::same($parameters['src'], '/logo/brand.png');
    }

    public function anExpiredLogoFallsBackToTheDefault(): void
    {
        $parameters = $this->parameters(
            [$this->company(1, 1)],
            [$this->logo('old.png', '2000-01-01', '2000-12-31')],
        );

        Assert::same($parameters['src'], '/site/logo.png');
        Assert::same($parameters['logoWidth'], 0);
    }

    public function aCompanyThatIsNotCurrentShowsTheDefault(): void
    {
        $parameters = $this->parameters(
            [$this->company(1, 0)],
            [$this->logo('brand.png', null, null)],
        );

        Assert::same($parameters['src'], '/site/logo.png');
    }

    public function theCurrentCompanyIsFoundEvenWhenItIsNotTheFirst(): void
    {
        $parameters = $this->parameters(
            [$this->company(2, 0), $this->company(1, 1)],
            [$this->logo('brand.png', null, null)],
        );

        Assert::same($parameters['src'], '/logo/brand.png');
    }

    public function theConfiguredPublicLogoIsTheFallback(): void
    {
        $parameters = $this->parameters(
            [$this->company(1, 1)],
            [],
            'brand_default',
        );

        Assert::same($parameters['src'], '/site/brand_default.png');
    }

    public function aScheduledLogoBeatsAnUndatedOneWhicheverRowComesLast(): void
    {
        $parameters = $this->parameters(
            [$this->company(1, 1)],
            [
                $this->logo('seasonal.png', '2000-01-01', '2999-01-01'),
                $this->logo('default.png', null, null),
            ],
        );

        Assert::same($parameters['src'], '/logo/seasonal.png');
    }

    public function noCompaniesShowsTheDefault(): void
    {
        $parameters = $this->parameters([], []);

        Assert::same($parameters['src'], '/site/logo.png');
    }
}
