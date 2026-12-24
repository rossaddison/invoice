<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\PaymentInformation\AdyenHmacKeyVerificationController;
use App\Invoice\Setting\SettingController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/setting/debug_index[/page{page:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingController::class, 'debugIndex'])
                ->name('setting/debugIndex'),
        new Route('/setting/save', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingController::class, 'save'])
                ->name('setting/save'),
        new Route('/setting/tab_index[/{active:\d+}]', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingController::class, 'tabIndex'])
                ->name('setting/tabIndex'),
        new Route('/setting/add', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingController::class, 'add'])
                ->name('setting/add'),
        new Route('/setting/edit/{setting_id}', [Method::GET, Method::POST])
                ->name('setting/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingController::class, 'edit']),
        new Route('/setting/delete/{setting_id}', [Method::GET, Method::POST])
                ->name('setting/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingController::class, 'delete']),
        new Get('/setting/fphgenerate')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingController::class, 'fphgenerate'])
                ->name('setting/fphgenerate'),
        new Get('/setting/checkPhpVersion')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingController::class, 'checkPhpVersionNow'])
                ->name('setting/checkPhpVersion'),
        new Get('/setting/downloadBackup')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingController::class, 'downloadBackup'])
                ->name('setting/downloadBackup'),
        new Route('/setting/index', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingController::class, 'index'])
                ->name('setting/index'),
        new Route('/setting/getCronKey', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingController::class, 'getCronKey'])
                ->name('setting/getCronKey'),
        new Route('/setting/view/{setting_id}', [Method::GET, Method::POST])
                ->name('setting/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingController::class, 'view']),
        new Route('/setting/clear', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SettingController::class, 'clear'])
                ->name('setting/clear'),
        new Get('/setting/adyenVerifyHmacKey')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([AdyenHmacKeyVerificationController::class, 'verifyHmacKey'])
                ->name('setting/adyenVerifyHmacKey'),
    ), // invoice
];
