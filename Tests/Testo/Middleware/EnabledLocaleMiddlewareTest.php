<?php

declare(strict_types=1);

namespace Tests\Testo\Middleware;

use App\Invoice\Setting\LocalePolicy;
use App\Invoice\Setting\SettingRepository;
use App\Middleware\EnabledLocaleMiddleware;
use App\Service\WebControllerService;
use Mockery as m;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Http\Status;
use Yiisoft\Router\UrlGeneratorInterface;

/**
 * Settings > Security: a URL in a language that is not ticked is a 404 when the restriction is on, and never reaches
 * the Locale middleware that logs it.
 *
 * @see EnabledLocaleMiddleware
 */
#[Test]
final class EnabledLocaleMiddlewareTest
{
    /** @param array<string, string> $values */
    private function middleware(array $values): EnabledLocaleMiddleware
    {
        /** @var SettingRepository&m\MockInterface $settings */
        $settings = m::mock(SettingRepository::class);
        $settings->shouldReceive('getSetting')->andReturnUsing(static fn (string $key): string => $values[$key] ?? '');
        $psr17 = new Psr17Factory();
        /** @var UrlGeneratorInterface&m\MockInterface $urlGenerator */
        $urlGenerator = m::mock(UrlGeneratorInterface::class);

        return new EnabledLocaleMiddleware(
            new LocalePolicy($settings, ['en' => 'en-US', 'ru' => 'ru-RU', 'de' => 'de-DE']),
            new WebControllerService($psr17, $psr17, $urlGenerator),
        );
    }

    private function status(EnabledLocaleMiddleware $middleware, string $path): int
    {
        $request = new Psr17Factory()->createServerRequest('GET', 'https://example.test' . $path);
        $handler = new class () implements RequestHandlerInterface {
            #[\Override]
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr17Factory()->createResponse(Status::OK);
            }
        };

        return $middleware->process($request, $handler)->getStatusCode();
    }

    public function aLanguageThatIsNotTickedIsA404WhenRestricted(): void
    {
        $middleware = $this->middleware(['restrict_locales' => '1', 'enabled_locales' => 'ru']);

        Assert::same($this->status($middleware, '/de/inv/guest'), Status::NOT_FOUND);
        Assert::same($this->status($middleware, '/de'), Status::NOT_FOUND);
    }

    public function aLanguageWrittenAsItsLocaleOrInAnotherCaseIsRefusedToo(): void
    {
        $middleware = $this->middleware(['restrict_locales' => '1', 'enabled_locales' => 'ru']);

        Assert::same($this->status($middleware, '/de-DE/login'), Status::NOT_FOUND);
        Assert::same($this->status($middleware, '/de-de/login'), Status::NOT_FOUND);
        // not a language to the Locale middleware either (no word boundary after 'de'), so it passes this guard
        Assert::same($this->status($middleware, '/de_DE/login'), Status::OK);
        Assert::same($this->status($middleware, '/ru-RU/login'), Status::OK);
    }

    public function tickedLanguagesAndEnglishPass(): void
    {
        $middleware = $this->middleware(['restrict_locales' => '1', 'enabled_locales' => 'ru']);

        Assert::same($this->status($middleware, '/ru/inv/guest'), Status::OK);
        Assert::same($this->status($middleware, '/en/inv/guest'), Status::OK);
    }

    public function urlsWithoutALanguageSegmentPass(): void
    {
        $middleware = $this->middleware(['restrict_locales' => '1', 'enabled_locales' => 'ru']);

        Assert::same($this->status($middleware, '/'), Status::OK);
        Assert::same($this->status($middleware, '/login'), Status::OK);
        Assert::same($this->status($middleware, '/paymentinformation/trueLayerWebhook'), Status::OK);
    }

    public function everythingPassesWhileTheRestrictionIsOff(): void
    {
        $middleware = $this->middleware(['restrict_locales' => '0', 'enabled_locales' => 'ru']);

        Assert::same($this->status($middleware, '/de/inv/guest'), Status::OK);
    }
}
