<?php

declare(strict_types=1);

namespace Tests\Testo\ViewInjection;

use App\Auth\Permissions;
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
     * @param array<string, string> $settingValues
     * @return array<string, mixed>
     */
    private function parameters(
        array $settingValues = [],
        ?bool $staff = null,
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
        $companies->shouldReceive('findAllPreloaded')->andReturnUsing(fn (): EntityReader => $this->noRows());
        $companyPrivates = TypedMock::of(CompanyPrivateRepository::class);
        $companyPrivates->shouldReceive('findAllPreloaded')->andReturnUsing(fn (): EntityReader => $this->noRows());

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
