<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\UnitPeppol\UnitPeppolController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(

        // UnitPeppol
        new Get('/unitpeppol')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([UnitPeppolController::class, 'index'])
            ->name('unitpeppol/index'),

        // Add
        new Route('/unitpeppol/add', [Method::GET, Method::POST])
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([UnitPeppolController::class, 'add'])
            ->name('unitpeppol/add'),

        // Edit
        new Route('/unitpeppol/edit/{id}', [Method::GET, Method::POST])
            ->name('unitpeppol/edit')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([UnitPeppolController::class, 'edit']),
        new Route('/unitpeppol/delete/{id}', [Method::GET, Method::POST])
                ->name('unitpeppol/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UnitPeppolController::class, 'delete']),
        new Route('/unitpeppol/view/{id}', [Method::GET, Method::POST])
                ->name('unitpeppol/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UnitPeppolController::class, 'view']),
    ), // invoice
];
