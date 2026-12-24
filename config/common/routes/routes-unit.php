<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Unit\UnitController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/unit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UnitController::class, 'index'])
                ->name('unit/index'),
        new Route(
            pattern: '/unit/add',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UnitController::class, 'add'])
                ->name('unit/add'),
        new Route(
            pattern: '/unit/edit/{unit_id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('unit/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UnitController::class, 'edit']),
        new Route(
            pattern: '/unit/delete/{unit_id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('unit/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UnitController::class, 'delete']),
        new Route(
            pattern: '/unit/view/{unit_id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('unit/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UnitController::class, 'view']),
    ), // invoice
];
