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
        new Route(
            pattern: '/productclient/add',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([ProductClientController::class, 'add'])
            ->name('productclient/add'),
        new Route(
            pattern: '/productclient/associate-multiple',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductClientController::class, 'associateMultiple'])
                ->name('productclient/associate-multiple'),
        new Route(
            pattern: '/productclient/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('productclient/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductClientController::class, 'edit']),
        new Route(
            pattern: '/productclient/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('productclient/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductClientController::class, 'delete']),
        new Route(
            pattern: '/productclient/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('productclient/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductClientController::class, 'view']),
    ), // invoice
];
