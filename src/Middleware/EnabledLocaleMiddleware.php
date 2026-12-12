<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Invoice\Setting\LocalePolicy;
use App\Service\WebControllerService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Settings > Security: answers 404 to a URL whose first segment is a language that is not ticked, when the
 * restriction is on, so a crawler cannot make a page for every language. It runs before the Locale middleware, which
 * is what writes a line to the log for each language URL it handles. A URL without a language segment, and every
 * language when the restriction is off, passes through untouched.
 */
final class EnabledLocaleMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly LocalePolicy $policy,
        private readonly WebControllerService $webService,
    ) {
    }

    #[\Override]
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        $segment = strtok(ltrim($request->getUri()->getPath(), '/'), '/');
        if (false !== $segment && $this->policy->isSupported($segment) && !$this->policy->allows($segment)) {
            return $this->webService->getNotFoundResponse();
        }
        return $handler->handle($request);
    }
}
