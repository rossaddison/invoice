<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Setting\SettingToggleController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Post;

return [
    RoutePermission::invoiceGroup(
        new Route(
            pattern: '/setting/listlimit/{setting_id}/{limit}/{origin}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([SettingToggleController::class, 'listlimit'])
                ->name('setting/listlimit'),
        new Route(
            pattern: '/setting/draft/{setting_id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('setting/draft')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class,
                    'invDraftHasNumberSwitch']),
        new Post('/setting/windowCleaningPreset')
                ->name('setting/windowCleaningPreset')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class, 'windowCleaningPreset']),
        new Route(
            pattern: '/setting/autoClient',
            methods: [Method::GET, Method::POST],
        )
                ->name('setting/autoClient')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class, 'autoClient']),
        new Route(
            pattern: '/setting/markSent/{setting_id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('setting/markSent')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class, 'markSent']),
        new Route(
            pattern: '/setting/toggleinvsentlogcolumn',
            methods: [Method::GET, Method::POST],
        )
                ->name('setting/toggleinvsentlogcolumn')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class,
                    'unhideOrHideToggleInvSentLogColumn']),
        new Route(
            pattern: '/setting/visible/{origin}',
            methods: [Method::GET, Method::POST],
        )
                ->name('setting/visible')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class, 'visible']),
        new Route(
            pattern: '/setting/gridStickyHeader/{origin}',
            methods: [Method::GET, Method::POST],
        )
                ->name('setting/gridStickyHeader')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class, 'gridStickyHeader']),
        new Route(
            pattern: '/setting/navbarSticky/{origin}',
            methods: [Method::GET, Method::POST],
        )
                ->name('setting/navbarSticky')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class, 'navbarSticky']),
    ), // invoice
];
