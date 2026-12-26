<?php

declare(strict_types=1);

namespace Tests\Testo\ViewInjection;

use App\Infrastructure\Persistence\Company\Company;
use App\Infrastructure\Persistence\CompanyPrivate\CompanyPrivate;
use App\Invoice\Company\CompanyRepository;
use App\Invoice\CompanyPrivate\CompanyPrivateRepository;
use App\Invoice\Setting\SettingRepository;
use App\ViewInjection\CommonViewInjection;
use DateTime;
use Generator;
use Mockery\MockInterface;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The logo and the effective date the site pages (terms of service and so on)
 * get: the current company's chosen logo, and today when it has no start date.
 * Virtual data only.
 */
#[Test]
final class CommonViewInjectionLogoTest
{
    /**
     * @param list<object> $rows
     * @return EntityReader<array-key, object>&MockInterface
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

    private function company(): Company
    {
        $company = new Company();
        $company->setId(1);
        $company->setCurrent(1);

        return $company;
    }

    private function logo(?string $start, ?string $end): CompanyPrivate
    {
        $logo = new CompanyPrivate(
            company_id: 1,
            logo_filename: 'brand.png',
            logo_width: 90,
            logo_height: 45,
        );
        $logo->setId(1);
        $logo->setStartDate(null === $start ? null : new DateTime($start));
        $logo->setEndDate(null === $end ? null : new DateTime($end));

        return $logo;
    }

    /**
     * @param list<CompanyPrivate> $logos
     * @return array<string, mixed>
     */
    private function parameters(array $logos): array
    {
        $companies = TypedMock::of(CompanyRepository::class);
        $companies->shouldReceive('findAllPreloaded')
            ->andReturn($this->reader([$this->company()]));
        $privates = TypedMock::of(CompanyPrivateRepository::class);
        $privates->shouldReceive('findAllPreloaded')
            ->andReturn($this->reader($logos));
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('publicLogo')->andReturn('logo');
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturn('');

        return (new CommonViewInjection(
            TypedMock::of(UrlGeneratorInterface::class),
            $companies,
            $privates,
            $settings,
            $translator,
        ))->getCommonParameters();
    }

    public function aLogoWithBlankDatesGivesTodayAsTheEffectiveDate(): void
    {
        $parameters = $this->parameters([$this->logo(null, null)]);

        Assert::same($parameters['companyStartDate'], date('Y-m-d'));
        Assert::same($parameters['logoPath'], '/logo/brand.png');
        Assert::same($parameters['companyLogoWidth'], 90);
    }

    public function aLogoWithAStartDateGivesThatDate(): void
    {
        $parameters = $this->parameters(
            [$this->logo('2020-03-04', '2999-01-01')],
        );

        Assert::same($parameters['companyStartDate'], '2020-03-04');
    }

    public function noCurrentLogoGivesTheDefaultLogoAndToday(): void
    {
        $parameters = $this->parameters(
            [$this->logo('2000-01-01', '2000-12-31')],
        );

        Assert::same($parameters['logoPath'], '/site/logo.png');
        Assert::same($parameters['companyStartDate'], date('Y-m-d'));
        Assert::same($parameters['companyLogoWidth'], 80);
    }
}
