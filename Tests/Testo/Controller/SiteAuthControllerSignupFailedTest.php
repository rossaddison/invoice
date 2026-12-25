<?php

declare(strict_types=1);

namespace Tests\Testo\Controller;

use App\Controller\SiteAuthController;
use Mockery as m;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Http\Status;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The sign-up failed page hands its view the explanation of the reason in
 * the query string, or nothing for a missing or unknown reason.
 */
#[Test]
final class SiteAuthControllerSignupFailedTest
{
    /** @var array<string, mixed> */
    private array $rendered = [];

    private function page(string $query): ResponseInterface
    {
        $this->rendered = [];
        /** @var WebViewRenderer&m\MockInterface $renderer */
        $renderer = m::mock(WebViewRenderer::class);
        $renderer->shouldReceive('withControllerName')->andReturnSelf();
        $renderer->shouldReceive('render')->andReturnUsing(
            function (string $view, array $parameters): ResponseInterface {
                /** @var array<string, mixed> $parameters */
                $this->rendered = $parameters;
                return new Psr17Factory()->createResponse(Status::OK);
            },
        );
        $request = new ServerRequest('GET', 'https://example.test/signupfailed')
            ->withQueryParams($this->parse($query));

        return new SiteAuthController($renderer)->signupfailed($request);
    }

    /**
     * @return array<string, string>
     */
    private function parse(string $query): array
    {
        parse_str($query, $parsed);
        /** @var array<string, string> $parsed */
        return $parsed;
    }

    public function theTurnstileReasonSaysNoAccountWasCreated(): void
    {
        $this->page('reason=turnstile');

        Assert::same($this->rendered['reasonKey'], 'signup.failed.turnstile');
        Assert::false($this->rendered['accountCreated']);
    }

    public function theMailAndRoleReasonsSayTheAccountWasCreated(): void
    {
        $this->page('reason=mail');
        Assert::same($this->rendered['reasonKey'], 'signup.failed.mail');
        Assert::true($this->rendered['accountCreated']);

        $this->page('reason=role');
        Assert::same($this->rendered['reasonKey'], 'signup.failed.role');
        Assert::true($this->rendered['accountCreated']);
    }

    public function noReasonOrAnUnknownOneKeepsTheGeneralMessage(): void
    {
        $this->page('');
        Assert::null($this->rendered['reasonKey']);

        $this->page('reason=whatever');
        Assert::null($this->rendered['reasonKey']);
    }
}
