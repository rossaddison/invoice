<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\ProductClient\ProductClientController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;

return [
    RoutePermission::invoiceGroup(

        // ProductClient
        new Route('/productclient/add', [Method::GET, Method::POST])
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([ProductClientController::class, 'add'])
            ->name('productclient/add'),
        new Route('/productclient/associate-multiple', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductClientController::class, 'associateMultiple'])
                ->name('productclient/associate-multiple'),
        new Route('/productclient/edit/{id}', [Method::GET, Method::POST])
                ->name('productclient/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductClientController::class, 'edit']),
        new Route('/productclient/delete/{id}', [Method::GET, Method::POST])
                ->name('productclient/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductClientController::class, 'delete']),
        new Route('/productclient/view/{id}', [Method::GET, Method::POST])
                ->name('productclient/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductClientController::class, 'view']),
    ), // invoice
];
