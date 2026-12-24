<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Company\CompanyController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/company')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CompanyController::class, 'index'])
                ->name('company/index'),
        new Route(
            pattern: '/company/add',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CompanyController::class, 'add'])
                ->name('company/add'),
        new Route(
            pattern: '/company/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('company/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CompanyController::class, 'edit']),
        new Route(
            pattern: '/company/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('company/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CompanyController::class, 'delete']),
        new Route(
            pattern: '/company/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('company/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CompanyController::class, 'view']),
    ), // invoice
];
