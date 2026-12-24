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
        new Route('/company/add', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CompanyController::class, 'add'])
                ->name('company/add'),
        new Route('/company/edit/{id}', [Method::GET, Method::POST])
                ->name('company/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CompanyController::class, 'edit']),
        new Route('/company/delete/{id}', [Method::GET, Method::POST])
                ->name('company/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CompanyController::class, 'delete']),
        new Route('/company/view/{id}', [Method::GET, Method::POST])
                ->name('company/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CompanyController::class, 'view']),
    ), // invoice
];
