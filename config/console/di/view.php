<?php

declare(strict_types=1);

use App\Invoice\Setting\SettingRepository;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Assets\AssetManager;
use Yiisoft\Definitions\DynamicReference;
use Yiisoft\Definitions\Reference;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\View\WebView;

/**
 * The view the console renders with (the run sheet PDF of the email command).
 * The web configuration gets its WebView from yiisoft/view's di-web group,
 * which the console does not load, so no base path was set and every
 * '//invoice/...' view failed. Only what the PDF views use is passed in.
 */
return [
    WebView::class => [
        '__construct()' => [
            'basePath' => DynamicReference::to(
                static fn (Aliases $aliases): string => $aliases->get('@views'),
            ),
        ],
        'setParameters()' => [[
            'translator' => Reference::to(TranslatorInterface::class),
            'assetManager' => Reference::to(AssetManager::class),
            's' => Reference::to(SettingRepository::class),
        ]],
    ],
];
