<?php

declare(strict_types=1);

namespace Tests\Testo\Middleware;

use App\Invoice\Setting\VatDocumentExistsException;
use App\Middleware\VatDocumentRefusedMiddleware;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Session\Session;
use Yiisoft\Session\Flash\Flash;

/**
 * @see VatDocumentRefusedMiddleware
 */
#[Test]
final class VatDocumentRefusedMiddlewareTest
{
    private function refusing(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            #[\Override]
            public function handle(
                ServerRequestInterface $request,
            ): ResponseInterface {
                throw new VatDocumentExistsException('Use another database');
            }
        };
    }

    private function allowing(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            #[\Override]
            public function handle(
                ServerRequestInterface $request,
            ): ResponseInterface {
                return new HttpFactory()->createResponse(204);
            }
        };
    }

    public function aPageRequestIsFlashedAndSentBack(): void
    {
        $factory = new HttpFactory();
        $flash = new Flash(new Session());
        $request = $factory->createServerRequest('POST', 'https://example.test/quote/add')
            ->withHeader('Referer', 'https://example.test/quote/index');

        $response = new VatDocumentRefusedMiddleware($factory, $flash)
            ->process($request, $this->refusing());

        Assert::same($response->getStatusCode(), 302);
        Assert::same(
            $response->getHeaderLine('Location'),
            'https://example.test/quote/index',
        );
        Assert::same($flash->get('danger'), ['Use another database']);
    }

    public function withoutAReferrerItGoesHome(): void
    {
        $factory = new HttpFactory();
        $response = new VatDocumentRefusedMiddleware(
            $factory,
            new Flash(new Session()),
        )->process(
            $factory->createServerRequest('POST', 'https://example.test/quote/add'),
            $this->refusing(),
        );

        Assert::same($response->getHeaderLine('Location'), '/');
    }

    public function anotherSitesReferrerIsIgnored(): void
    {
        $factory = new HttpFactory();
        foreach ([
            'https://elsewhere.test/quote/index',
            '//elsewhere.test/quote/index',
            'http://example.test/quote/index',
            'not a url',
        ] as $referrer) {
            $request = $factory->createServerRequest(
                'POST',
                'https://example.test/quote/add',
            )->withHeader('Referer', $referrer);
            $response = new VatDocumentRefusedMiddleware(
                $factory,
                new Flash(new Session()),
            )->process($request, $this->refusing());

            Assert::same($response->getHeaderLine('Location'), '/');
        }
    }

    public function anAjaxRequestGetsAStructuredError(): void
    {
        $factory = new HttpFactory();
        $request = $factory->createServerRequest('POST', 'https://example.test/quote/add')
            ->withHeader('X-Requested-With', 'XMLHttpRequest');

        $response = new VatDocumentRefusedMiddleware(
            $factory,
            new Flash(new Session()),
        )->process($request, $this->refusing());

        Assert::same($response->getStatusCode(), 409);
        Assert::same(
            (string) $response->getBody(),
            '{"error":"Use another database"}',
        );
    }

    public function anAcceptHeaderIsMatchedWhateverItsCase(): void
    {
        $factory = new HttpFactory();
        $request = $factory->createServerRequest(
            "POST",
            "https://example.test/quote/add",
        )->withHeader("Accept", "Application/JSON");

        $response = new VatDocumentRefusedMiddleware(
            $factory,
            new Flash(new Session()),
        )->process($request, $this->refusing());

        Assert::same($response->getStatusCode(), 409);
    }

    public function otherRequestsPassThrough(): void
    {
        $factory = new HttpFactory();
        $response = new VatDocumentRefusedMiddleware(
            $factory,
            new Flash(new Session()),
        )->process(
            $factory->createServerRequest('GET', 'https://example.test/'),
            $this->allowing(),
        );

        Assert::same($response->getStatusCode(), 204);
    }
}
