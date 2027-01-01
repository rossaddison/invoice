<?php

declare(strict_types=1);

namespace Tests\Testo\ViewInjection;

use App\Auth\Permissions;
use App\Infrastructure\Persistence\Company\Company;
use App\Infrastructure\Persistence\CompanyPrivate\CompanyPrivate;
use App\Infrastructure\Persistence\Identity\Identity;
use App\Infrastructure\Persistence\User\User;
use App\Invoice\Company\CompanyRepository;
use App\Invoice\CompanyPrivate\CompanyPrivateRepository;
use App\Invoice\Setting\LocalePolicy;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\UserInv\UserInvRepository;
use App\User\UserService;
use App\ViewInjection\LayoutViewInjection;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Bootstrap5\DropdownItem;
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
    /**
     * An EntityReader with nothing in it (a Generator, as foreach over the
     * reader asks for one).
     * @return EntityReader<array-key, array|object>
     */
    private function noRows(): EntityReader
    {
        $reader = TypedMock::of(EntityReader::class);
        $reader->shouldReceive('getIterator')->andReturnUsing(static function (): \Generator {
            yield from [];
        });

        return $reader;
    }

    /**
     * @param list<object> $rows
     * @return EntityReader<array-key, object>
     */
    private function rows(array $rows): EntityReader
    {
        /** @var EntityReader<array-key, object>&\Mockery\MockInterface $reader */
        $reader = TypedMock::of(EntityReader::class);
        $reader->shouldReceive('getIterator')->andReturnUsing(
            static function () use ($rows): \Generator {
                yield from $rows;
            },
        );

        return $reader;
    }

    /**
     * @param array<string, string> $settingValues
     * @param list<object> $companyRows
     * @param list<object> $logoRows
     * @return array<string, mixed>
     */
    private function parameters(
        array $settingValues = [],
        ?bool $staff = null,
        array $companyRows = [],
        array $logoRows = [],
    ): array {
        $_ENV['YII_DEBUG'] = 'false';
        $_ENV['BUILD_DATABASE'] = 'false';

        $currentUser = TypedMock::of(CurrentUser::class);
        // CurrentUser::can() checks by identity id and skips the 2FA and
        // inactive-account gates, so it must never decide this.
        $currentUser->shouldNotReceive('can');
        $userService = TypedMock::of(UserService::class);
        if ($staff === null) {
            $currentUser->shouldReceive('getIdentity')
                ->andReturn(new GuestIdentity());
            $userService->shouldNotReceive('hasPermission');
        } else {
            $user = TypedMock::of(User::class);
            $user->shouldReceive('reqId')->andReturn(1);
            $user->shouldReceive('getLogin')->andReturn('virtual-user');
            $identity = TypedMock::of(Identity::class);
            $identity->shouldReceive('getUser')->andReturn($user);
            $currentUser->shouldReceive('getIdentity')->andReturn($identity);
            $userService->shouldReceive('hasPermission')
                ->with(Permissions::EDIT_INV)->andReturn($staff);
        }

        $companies = TypedMock::of(CompanyRepository::class);
        $companies->shouldReceive('findAllPreloaded')
            ->andReturnUsing(fn (): EntityReader => $this->rows($companyRows));
        $companyPrivates = TypedMock::of(CompanyPrivateRepository::class);
        $companyPrivates->shouldReceive('findAllPreloaded')
            ->andReturnUsing(fn (): EntityReader => $this->rows($logoRows));

        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')->andReturnUsing(
            static fn (string $key): string => $settingValues[$key] ?? '',
        );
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
        $manager->shouldReceive('getPermissionsByUserId')->andReturn([]);
        $manager->shouldReceive('getPermissionsByRoleName')
            ->andReturn(['role']);
        $userInvs = TypedMock::of(UserInvRepository::class);
        $userInvs->shouldReceive('repoUserInvUserIdquery')->andReturn(null);

        return (new LayoutViewInjection(
            $currentUser,
            $companies,
            $companyPrivates,
            $settings,
            $urlGenerator,
            $currentRoute,
            $manager,
            $userInvs,
            new LocalePolicy($settings, ['en' => 'en-US', 'ru' => 'ru-RU', 'pt-BR' => 'pt-BR']),
            $userService,
        ))->getLayoutParameters();
    }

    public function theCheckboxSizeIsAModestDefaultAndStaysInRange(): void
    {
        $key = 'bootstrap5_checkbox_size';
        Assert::same($this->parameters()['bootstrap5CheckboxSize'], 20);
        Assert::same(
            $this->parameters([$key => '28'])['bootstrap5CheckboxSize'],
            28,
        );
        Assert::same(
            $this->parameters([$key => '2'])['bootstrap5CheckboxSize'],
            16,
        );
        // a stored '0' is a value, not a missing setting: it clamps to 16
        Assert::same(
            $this->parameters([$key => '0'])['bootstrap5CheckboxSize'],
            16,
        );
        Assert::same(
            $this->parameters([$key => '900'])['bootstrap5CheckboxSize'],
            40,
        );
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

    private function currentCompany(): Company
    {
        $company = new Company();
        $company->setId(1);
        $company->setCurrent(1);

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
        $logo->setId(1);
        $logo->setStartDate(null === $start ? null : new \DateTime($start));
        $logo->setEndDate(null === $end ? null : new \DateTime($end));

        return $logo;
    }

    public function aCurrentLogoIsUsedByTheLayoutWithItsSize(): void
    {
        $parameters = $this->parameters(
            [],
            null,
            [$this->currentCompany()],
            [$this->logo('brand.png', '2000-01-01', '2999-01-01')],
        );

        Assert::same($parameters['logoPath'], '/logo/brand.png');
        Assert::same($parameters['companyLogoWidth'], 90);
        Assert::same($parameters['companyLogoHeight'], 45);
        Assert::same($parameters['companyLogoMargin'], 5);
    }

    public function aLogoWithBlankDatesIsUsedByTheLayout(): void
    {
        $parameters = $this->parameters(
            [],
            null,
            [$this->currentCompany()],
            [$this->logo('brand.png', null, null)],
        );

        Assert::same($parameters['logoPath'], '/logo/brand.png');
    }

    public function aScheduledLogoBeatsTheUndatedDefaultInTheLayout(): void
    {
        $parameters = $this->parameters(
            [],
            null,
            [$this->currentCompany()],
            [
                $this->logo('seasonal.png', '2000-01-01', '2999-01-01'),
                $this->logo('default.png', null, null),
            ],
        );

        Assert::same($parameters['logoPath'], '/logo/seasonal.png');
    }

    public function anExpiredLogoLeavesTheDefaultLogoInTheLayout(): void
    {
        $parameters = $this->parameters(
            [],
            null,
            [$this->currentCompany()],
            [$this->logo('old.png', '2000-01-01', '2000-12-31')],
        );

        Assert::same($parameters['logoPath'], '/site/logo.png');
        Assert::same($parameters['companyLogoWidth'], 80);
    }

    public function theLanguageLinksAreFollowedUnlessSecurityAsksForNofollow(): void
    {
        $plain = $this->parameters()['ru'];
        $guarded = $this->parameters(['locale_links_nofollow' => '1'])['ru'];

        Assert::true($plain instanceof DropdownItem && $guarded instanceof DropdownItem);
        Assert::false(isset($plain->getItemAttributes()['rel']));
        Assert::same($guarded->getItemAttributes()['rel'], 'nofollow');
    }

    public function aRestrictedInstallOffersOnlyTheTickedLanguagesAndEnglish(): void
    {
        $parameters = $this->parameters(['restrict_locales' => '1', 'enabled_locales' => 'ru']);

        Assert::true($parameters['ru'] instanceof DropdownItem && $parameters['ru']->isVisible());
        Assert::true($parameters['en'] instanceof DropdownItem && $parameters['en']->isVisible());
        Assert::true($parameters['de'] instanceof DropdownItem && !$parameters['de']->isVisible());
        Assert::true($parameters['ptBR'] instanceof DropdownItem && !$parameters['ptBR']->isVisible());
    }

    public function withNothingTickedEveryLanguageIsStillOffered(): void
    {
        $parameters = $this->parameters(['restrict_locales' => '1', 'enabled_locales' => '']);

        Assert::true($parameters['de'] instanceof DropdownItem && $parameters['de']->isVisible());
    }

    public function aVisitorWhoIsNotSignedInIsAGuest(): void
    {
        Assert::true($this->parameters()['isGuest']);
    }

    public function aGuestIsNeverOfferedTheMobilePreviewButton(): void
    {
        Assert::false($this->parameters()['mobilePreview']);
    }

    public function aSignedInUserWhoMayEditInvoicesIsOfferedIt(): void
    {
        Assert::true($this->parameters([], true)['mobilePreview']);
    }

    public function aSignedInUserWhoMayNotEditInvoicesIsNot(): void
    {
        Assert::false($this->parameters([], false)['mobilePreview']);
    }
}
