<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Invoice\Setting\VatDocumentExistsException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\Http\Header;
use Yiisoft\Http\Status;
use Yiisoft\Session\Flash\Flash;

/**
 * Turns the refusal of a document without VAT registration into a plain
 * answer: a flash message and a redirect back for a page request, a
 * structured error for an AJAX or JSON request, instead of the error page.
 */
final class VatDocumentRefusedMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly Flash $flash,
    ) {
    }

    #[\Override]
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        try {
            return $handler->handle($request);
        } catch (VatDocumentExistsException $e) {
            if ($this->wantsJson($request)) {
                $response = $this->responseFactory
                    ->createResponse(Status::CONFLICT)
                    ->withHeader(Header::CONTENT_TYPE, 'application/json');
                $response->getBody()->write(
                    json_encode(['error' => $e->getMessage()], JSON_THROW_ON_ERROR),
                );
                return $response;
            }
            $this->flash->add('danger', $e->getMessage(), true);
            return $this->responseFactory
                ->createResponse(Status::FOUND)
                ->withHeader(Header::LOCATION, $this->backTo($request));
        }
    }

    /**
     * The page the user came from, only when it is on this site: anything
     * else (another host, a protocol-relative or malformed address) is
     * ignored and the user goes to the home page.
     */
    private function backTo(ServerRequestInterface $request): string
    {
        $back = $request->getHeaderLine(Header::REFERER);
        $parts = parse_url($back);
        $uri = $request->getUri();
        if ($parts === false
            || !isset($parts['scheme'], $parts['host'])
            || strcasecmp($parts['scheme'], $uri->getScheme()) !== 0
            || strcasecmp($parts['host'], $uri->getHost()) !== 0
            || ($parts['port'] ?? null) !== $uri->getPort()) {
            return '/';
        }
        return $back;
    }

    private function wantsJson(ServerRequestInterface $request): bool
    {
        return strcasecmp(
            $request->getHeaderLine('X-Requested-With'),
            'XMLHttpRequest',
        ) === 0 || str_contains(
            strtolower($request->getHeaderLine(Header::ACCEPT)),
            'application/json',
        );
    }
}
