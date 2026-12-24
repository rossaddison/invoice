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
        new Route(
            pattern: '/profile/add',
            methods: [Method::GET, Method::POST],
        )
                ->name('profile/add')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProfileController::class, 'add']),
        new Route(
            pattern: '/profile/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('profile/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProfileController::class, 'edit']),
        new Route(
            pattern: '/profile/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('profile/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProfileController::class, 'delete']),
        new Route(
            pattern: '/profile/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('profile/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProfileController::class, 'view']),
    ), // invoice
];
