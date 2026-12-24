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
            '/setting/listlimit/{setting_id}/{limit}/{origin}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([SettingToggleController::class, 'listlimit'])
                ->name('setting/listlimit'),
        new Route('/setting/draft/{setting_id}', [Method::GET, Method::POST])
                ->name('setting/draft')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class,
                    'invDraftHasNumberSwitch']),
        new Post('/setting/windowCleaningPreset')
                ->name('setting/windowCleaningPreset')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class, 'windowCleaningPreset']),
        new Route('/setting/autoClient', [Method::GET, Method::POST])
                ->name('setting/autoClient')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class, 'autoClient']),
        new Route('/setting/markSent/{setting_id}', [Method::GET, Method::POST])
                ->name('setting/markSent')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class, 'markSent']),
        new Route('/setting/toggleinvsentlogcolumn', [Method::GET, Method::POST])
                ->name('setting/toggleinvsentlogcolumn')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class,
                    'unhideOrHideToggleInvSentLogColumn']),
        new Route('/setting/visible/{origin}', [Method::GET, Method::POST])
                ->name('setting/visible')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class, 'visible']),
        new Route('/setting/gridStickyHeader/{origin}', [Method::GET, Method::POST])
                ->name('setting/gridStickyHeader')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class, 'gridStickyHeader']),
        new Route('/setting/navbarSticky/{origin}', [Method::GET, Method::POST])
                ->name('setting/navbarSticky')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingToggleController::class, 'navbarSticky']),
    ), // invoice
];
