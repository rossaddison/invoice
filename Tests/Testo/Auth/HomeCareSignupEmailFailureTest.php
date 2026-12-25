<?php

declare(strict_types=1);

namespace Tests\Testo\Auth;

use App\Auth\Controller\HomeCareSignupDeps;
use App\Auth\HomeCareSignupEmailService;
use App\Auth\TokenRepository;
use App\Infrastructure\Persistence\Identity\Identity;
use App\Infrastructure\Persistence\User\User;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\UserInv\UserInvRepository;
use App\Service\WebControllerService;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\NullLogger;
use RuntimeException;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Mailer\MailerInterface;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\FastRoute\UrlGenerator;
use Yiisoft\Translator\TranslatorInterface;

/**
 * When the HomeCare confirmation email cannot be sent, the visitor lands on
 * the sign-up failed page with the reason "mail" and not the general text.
 */
#[Test]
final class HomeCareSignupEmailFailureTest
{
    public function aMailerExceptionRedirectsToTheFailedPageWithTheMailReason(): void
    {
        $identity = TypedMock::of(Identity::class);
        $identity->shouldReceive('getId')->andReturn('5');
        $user = TypedMock::of(User::class);
        $user->shouldReceive('getEmail')->andReturn('new.user@example.test');
        $user->shouldReceive('getLogin')->andReturn('virtualtest');
        $user->shouldReceive('getIdentity')->andReturn($identity);
        $tR = TypedMock::of(TokenRepository::class);
        $tR->shouldReceive('save');
        $uiR = TypedMock::of(UserInvRepository::class);
        $uiR->shouldReceive('createInactiveFor');
        $sR = TypedMock::of(SettingRepository::class);
        $sR->shouldReceive('getSetting')->andReturnUsing(
            static fn (string $key): string => $key === 'email_send_method'
                ? 'symfony' : '',
        );
        $sR->shouldReceive('getConfigAdminEmail')->andReturn('admin@example.test');
        $sR->shouldReceive('localeLanguageArray')->andReturn(['en' => 'English']);
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(
            static fn (string $key): string => $key,
        );
        $urlGenerator = TypedMock::of(UrlGenerator::class);
        $urlGenerator->shouldReceive('generateAbsolute')
            ->andReturn('https://example.test/confirm');
        $mailer = TypedMock::of(MailerInterface::class);
        $mailer->shouldReceive('send')->andThrow(new RuntimeException('smtp down'));
        $route = TypedMock::of(CurrentRoute::class);
        $route->shouldReceive('getArgument')->with('_language')->andReturn('en');

        $redirected = [];
        $webService = TypedMock::of(WebControllerService::class);
        $webService->shouldReceive('getRedirectResponse')->andReturnUsing(
            static function (
                string $url,
                array $arguments,
                array $query,
            ) use (&$redirected): ResponseInterface {
                $redirected = [$url, $query];
                return new Psr17Factory()->createResponse(302);
            },
        );

        $service = new HomeCareSignupEmailService(
            $mailer,
            $sR,
            $translator,
            $urlGenerator,
            new NullLogger(),
            $webService,
        );
        $result = $service->processSendSignupEmail(
            $user,
            $route,
            TypedMock::build(
                HomeCareSignupDeps::class,
                ['tR' => $tR, 'uiR' => $uiR],
            ),
        );

        Assert::true($result instanceof ResponseInterface);
        Assert::same($redirected, ['site/signupfailed', ['reason' => 'mail']]);
    }
}
