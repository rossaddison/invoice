<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\ProductImage\ProductImageController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/productimage')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductImageController::class, 'index'])
                ->name('productimage/index'),
        new Route(
            pattern: '/productimage/add/{product_id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductImageController::class, 'add'])
                ->name('productimage/add'),
        new Route(
            pattern: '/productimage/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('productimage/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductImageController::class, 'edit']),
        new Route(
            pattern: '/productimage/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('productimage/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductImageController::class, 'delete']),
        new Route(
            pattern: '/productimage/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('productimage/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductImageController::class, 'view']),
    ), // invoice
];
