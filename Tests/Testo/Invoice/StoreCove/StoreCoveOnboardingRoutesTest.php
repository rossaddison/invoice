<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\StoreCove;

use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The Storecove getting-started helpers call Storecove with the stored API
 * key. A plain GET must never do that: CSRF protection skips GET, so a link
 * or an image on another page could trigger the call for a signed-in admin.
 * The page that explains the steps is a GET; every route that makes a call
 * to Storecove is a POST.
 */
#[Test]
final class StoreCoveOnboardingRoutesTest
{
    private const ROUTES_FILE = '/config/common/routes/routes-invoice.php';
    private const TRAIT_FILE = '/src/Invoice/Trait/InvoiceStoreCoveTrait.php';

    private function root(): string
    {
        return dirname(__DIR__, 4);
    }

    /**
     * Renders a view with the given variables, the way the renderer does.
     *
     * The values are the translator, the URL generator and the CSRF token.
     * The parameter is deliberately not an array shape: with one, Psalm
     * types the view's variables and reports the view's own @var lines as
     * unnecessary, and the view is also analysed on its own.
     *
     * @param array<string, object|string|bool> $variables
     */
    private function renderOnboarding(array $variables): string
    {
        ob_start();
        (static function () use ($variables): void {
            extract($variables);
            require __DIR__
                . '/../../../../resources/views/invoice/curl/'
                . 'store_cove_onboarding.php';
        })();
        return (string) ob_get_clean();
    }

    /**
     * The values are the result, the message and the status. Not an array
     * shape, for the reason given on renderOnboarding().
     *
     * @param array<string, object|string|bool> $variables
     */
    private function renderApiResult(array $variables): string
    {
        ob_start();
        (static function () use ($variables): void {
            extract($variables);
            require __DIR__
                . '/../../../../resources/views/invoice/curl/api_result.php';
        })();
        return (string) ob_get_clean();
    }

    /**
     * @return array<string, array{method: string, path: string}>
     *     route name => HTTP method and path
     */
    private function storeCoveRoutes(): array
    {
        $source = (string) file_get_contents(
            $this->root() . self::ROUTES_FILE
        );
        preg_match_all(
            "/new (Get|Post)\\('([^']*)'\\)((?:(?!new (?:Get|Post)).)*?)"
            . "->name\\('(invoice\\/storeCove\\w+)'\\)/s",
            $source,
            $matches,
            PREG_SET_ORDER,
        );
        $routes = [];
        foreach ($matches as $match) {
            $routes[$match[4]] = [
                'method' => strtolower($match[1]),
                'path' => $match[2],
            ];
        }
        return $routes;
    }

    public function onlyThePageThatExplainsTheStepsIsAGet(): void
    {
        $routes = $this->storeCoveRoutes();

        Assert::same($routes['invoice/storeCoveOnboarding']['method'], 'get');
        foreach ($routes as $name => $route) {
            if ($name !== 'invoice/storeCoveOnboarding') {
                Assert::same(
                    $route['method'],
                    'post',
                    $name . ' calls Storecove, so it must be a POST',
                );
            }
        }
    }

    public function theTwoStepsThatCallStorecoveArePosts(): void
    {
        $routes = $this->storeCoveRoutes();

        Assert::same(
            $routes['invoice/storeCoveCallApi'],
            ['method' => 'post', 'path' => '/store_cove_call_api'],
        );
        Assert::same(
            $routes['invoice/storeCoveSendTestJsonInvoice'],
            [
                'method' => 'post',
                'path' => '/store_cove_send_test_json_invoice',
            ],
        );
    }

    public function theTwoUnlinkedHardCodedHelpersAreGone(): void
    {
        $routes = (string) file_get_contents(
            $this->root() . self::ROUTES_FILE
        );
        $trait = (string) file_get_contents($this->root() . self::TRAIT_FILE);

        Assert::false(str_contains($routes, 'get_legal_entity_id'));
        Assert::false(str_contains($routes, 'legal_entity_identifier'));
        Assert::false(
            str_contains($trait, 'storeCoveCallApiGetLegalEntityId')
        );
        Assert::false(
            str_contains($trait, 'storeCoveCallApiLegalEntityIdentifier')
        );
    }

    public function theMenuLinksOnlyToTheExplanationPage(): void
    {
        $layout = (string) file_get_contents(
            $this->root() . '/resources/views/layout/invoice.php'
        );

        Assert::true(
            str_contains($layout, "generate('invoice/storeCoveOnboarding')")
        );
        Assert::false(
            str_contains($layout, "generate('invoice/storeCoveCallApi')")
        );
        Assert::false(
            str_contains(
                $layout,
                "generate('invoice/storeCoveSendTestJsonInvoice')"
            )
        );
    }

    public function theOnboardingPageHasTwoPostFormsWithCsrf(): void
    {
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(
            static fn (string $id): string => '[' . $id . ']'
        );
        $urlGenerator = TypedMock::of(UrlGeneratorInterface::class);
        $urlGenerator->shouldReceive('generate')->andReturnUsing(
            static fn (string $name): string => '/to/' . $name
        );

        $html = $this->renderOnboarding([
            'translator' => $translator,
            'urlGenerator' => $urlGenerator,
            'csrf' => 'token-123',
        ]);

        Assert::same(substr_count($html, '<form method="post"'), 2);
        Assert::true(
            str_contains($html, 'action="/to/invoice/storeCoveCallApi"')
        );
        Assert::true(
            str_contains(
                $html,
                'action="/to/invoice/storeCoveSendTestJsonInvoice"'
            )
        );
        Assert::same(
            substr_count(
                $html,
                '<input type="hidden" name="_csrf" value="token-123">'
            ),
            2,
        );
        Assert::true(
            str_contains($html, '[store.cove.onboarding.sandbox.warning]')
        );
    }

    public function everyStorecoveMessageKeyTheTraitUsesIsInEnglish(): void
    {
        $trait = (string) file_get_contents($this->root() . self::TRAIT_FILE);
        preg_match_all(
            "/'(curl\\.store\\.cove\\.[a-z.]+)'/",
            $trait,
            $matches,
        );
        /** @var array<string, string> $english */
        $english = require dirname(__DIR__, 4)
            . '/resources/messages/en/app.php';

        Assert::true(count($matches[1]) >= 3);
        foreach ($matches[1] as $key) {
            Assert::true(
                array_key_exists($key, $english),
                $key . ' is not defined in the English messages',
            );
        }
    }

    public function theApiResultPageEscapesWhatStorecoveReturns(): void
    {
        $html = $this->renderApiResult([
            'result' => '<script>alert(1)</script>',
            'message' => '<b>cURL error</b>',
            'status' => 'warning',
        ]);

        Assert::false(str_contains($html, '<script>'));
        Assert::false(str_contains($html, '<b>'));
        Assert::true(
            str_contains($html, '&lt;script&gt;alert(1)&lt;/script&gt;')
        );
    }
}
