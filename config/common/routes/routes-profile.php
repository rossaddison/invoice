<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Profile\ProfileController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/profile')
                ->name('profile/index')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProfileController::class, 'index']),
        new Route('/profile/add', [Method::GET, Method::POST])
                ->name('profile/add')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProfileController::class, 'add']),
        new Route('/profile/edit/{id}', [Method::GET, Method::POST])
                ->name('profile/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProfileController::class, 'edit']),
        new Route('/profile/delete/{id}', [Method::GET, Method::POST])
                ->name('profile/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProfileController::class, 'delete']),
        new Route('/profile/view/{id}', [Method::GET, Method::POST])
                ->name('profile/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProfileController::class, 'view']),
    ), // invoice
];
