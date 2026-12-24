<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\CompanyPrivate\CompanyPrivateController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/companyprivate')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CompanyPrivateController::class, 'index'])
                ->name('companyprivate/index'),
        new Route(
            pattern: '/companyprivate/add',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CompanyPrivateController::class, 'add'])
                ->name('companyprivate/add'),
        new Route(
            pattern: '/companyprivate/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('companyprivate/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CompanyPrivateController::class, 'edit']),
        new Route(
            pattern: '/companyprivate/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('companyprivate/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CompanyPrivateController::class, 'delete']),
        new Route(
            pattern: '/companyprivate/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('companyprivate/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CompanyPrivateController::class, 'view']),
    ), // invoice
];
