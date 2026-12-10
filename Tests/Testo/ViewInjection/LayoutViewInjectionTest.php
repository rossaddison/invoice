<?php

declare(strict_types=1);

namespace Tests\Testo\ViewInjection;

use App\Invoice\Company\CompanyRepository;
use App\Invoice\CompanyPrivate\CompanyPrivateRepository;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\UserInv\UserInvRepository;
use App\ViewInjection\LayoutViewInjection;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Rbac\Manager;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\User\CurrentUser;
use Yiisoft\User\Guest\GuestIdentity;

/**
 * The layout parameters of a visitor who is not signed in, on an install with no company set up yet: the company
 * parameters come out blank rather than missing, so the layout can print them unconditionally. Virtual data only.
 *
 * @see LayoutViewInjection
 */
#[Test]
final class LayoutViewInjectionTest
{
    /** An EntityReader with nothing in it (a Generator, as foreach over the reader asks for one). */
    private function noRows(): EntityReader
    {
        $reader = TypedMock::of(EntityReader::class);
        $reader->shouldReceive('getIterator')->andReturnUsing(static function (): \Generator {
            yield from [];
        });

        return $reader;
    }

    /** @return array<string, mixed> */
    private function parameters(): array
    {
        $_ENV['YII_DEBUG'] = 'false';
        $_ENV['BUILD_DATABASE'] = 'false';

        $currentUser = TypedMock::of(CurrentUser::class);
        $currentUser->shouldReceive('getIdentity')->andReturn(new GuestIdentity());

        $companies = TypedMock::of(CompanyRepository::class);
        $companies->shouldReceive('findAllPreloaded')->andReturnUsing(fn (): EntityReader => $this->noRows());
        $companyPrivates = TypedMock::of(CompanyPrivateRepository::class);
        $companyPrivates->shouldReceive('findAllPreloaded')->andReturnUsing(fn (): EntityReader => $this->noRows());

        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')->andReturn('');
        $settings->shouldReceive('getLocaleFlags')->andReturn([]);
        $settings->shouldReceive('getSchemaProvidersMode')->andReturn('0');
        $settings->shouldReceive('debugMode');

        $urlGenerator = TypedMock::of(UrlGeneratorInterface::class);
        $urlGenerator->shouldReceive('generateFromCurrent')->andReturn('/virtual');
        $urlGenerator->shouldReceive('generate')->andReturn('/virtual');

        $currentRoute = TypedMock::of(CurrentRoute::class);
        $currentRoute->shouldReceive('getArgument')->andReturn(null);
        $currentRoute->shouldReceive('getName')->andReturn(null);

        $manager = TypedMock::of(Manager::class);
        $userInvs = TypedMock::of(UserInvRepository::class);

        return (new LayoutViewInjection(
            $currentUser,
            $companies,
            $companyPrivates,
            $settings,
            $urlGenerator,
            $currentRoute,
            $manager,
            $userInvs,
        ))->getLayoutParameters();
    }

    public function withNoCompanyTheCompanyParametersAreBlankNotMissing(): void
    {
        $parameters = $this->parameters();

        foreach (['brandLabel', 'companyWeb', 'companySlack', 'companyFaceBook', 'companyTwitter', 'companyLinkedIn',
            'companyWhatsApp', 'companyEmail'] as $key) {
            Assert::same($parameters[$key], '');
        }
        Assert::same($parameters['companyLogoWidth'], 80);
        Assert::same($parameters['companyLogoHeight'], 40);
        Assert::same($parameters['companyLogoMargin'], 10);
    }

    public function aVisitorWhoIsNotSignedInIsAGuest(): void
    {
        Assert::true($this->parameters()['isGuest']);
    }
}
