<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\ProductProperty\ProductPropertyController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(

        // ProductProperty
        new Get('/productproperty')
            ->name('productproperty/index')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([ProductPropertyController::class, 'index']),

        // Add
        new Route(
            pattern: '/productproperty/add/{product_id}',
            methods: [Method::GET, Method::POST],
        )
            ->name('productproperty/add')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([ProductPropertyController::class, 'add']),

        // Edit
        new Route(
            pattern: '/productproperty/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
            ->name('productproperty/edit')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([ProductPropertyController::class, 'edit']),
        new Route(
            pattern: '/productproperty/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('productproperty/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductPropertyController::class, 'delete']),
        new Route(
            pattern: '/productproperty/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('productproperty/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductPropertyController::class, 'view']),
    ), // invoice
];
