<?php

declare(strict_types=1);

use App\Handler\NotFoundHandler;
use App\Invoice\Setting\LocalePolicy;
use Yiisoft\Definitions\DynamicReference;
use Yiisoft\Definitions\Reference;
use Yiisoft\Middleware\Dispatcher\MiddlewareDispatcher;
use Yiisoft\Yii\Http\Application;
use Yiisoft\Yii\Middleware\Locale;
use Yiisoft\Yii\Middleware\Subfolder;

/**
 * @var array $params
 * @var array $params['locale']
 * @var array $params['locale']['locales']
 * @var array $params['locale']['ignoredRequests']
 */

$construct = '__construct()';
$baseUrl = $_ENV['BASE_URL'] ?? '';

return [
    Application::class => [
        $construct => [
            'dispatcher' => DynamicReference::to([
                'class' => MiddlewareDispatcher::class,
                'withMiddlewares()' => [$params['middlewares']],
            ]),
            'fallbackHandler' => Reference::to(NotFoundHandler::class),
        ],
    ],
    Locale::class => [
        $construct => [
            'supportedLocales' => $params['locale']['locales'],
            'ignoredRequestUrlPatterns' => $params['locale']['ignoredRequests'],
        ],
    ],
    LocalePolicy::class => [
        $construct => [
            'supportedLocaleKeys' => array_keys($params['locale']['locales']),
        ],
    ],
    Subfolder::class => [
        $construct => [
            'prefix' => !empty(trim($baseUrl, '/')) ? $baseUrl : null,
        ],
    ],
];
