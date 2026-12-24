<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Group\GroupController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/group')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GroupController::class, 'index'])
                ->name('group/index'),
        new Route(
            pattern: '/group/add',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GroupController::class, 'add'])
                ->name('group/add'),
        new Route(
            pattern: '/group/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('group/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GroupController::class, 'edit']),
        new Route(
            pattern: '/group/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('group/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GroupController::class, 'delete']),
        new Route(
            pattern: '/group/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('group/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GroupController::class, 'view']),
    ), // invoice
];
