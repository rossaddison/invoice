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
 * restriction is on, so a crawler cannot make a page for every language. It resolves the path to a language the same
 * way the Locale middleware does, so the aliases (/de-DE, /de-de) are refused too. It runs before the Locale middleware,
 * which is what writes a line to the log for each language URL it handles. A URL without a language segment, and every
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
        // the key the Locale middleware will select, so /de, /de-DE and /de-de are all 'de'
        $localeKey = $this->policy->localeKeyInPath($request->getUri()->getPath());
        if (null !== $localeKey && !$this->policy->allows($localeKey)) {
            return $this->webService->getNotFoundResponse();
        }
        return $handler->handle($request);
    }
}
