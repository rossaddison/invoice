<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Product\ProductController;
use App\Middleware\RoutePermission;
use Yiisoft\DataResponse\Middleware\JsonDataResponseMiddleware;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/product[/page/{page:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductController::class, 'index'])
                ->name('product/index'),
        new Get('/product/search')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductController::class, 'search'])
                ->name('product/search'),
        new Route('/product/test', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->middleware(JsonDataResponseMiddleware::class)
                ->action([ProductController::class, 'test'])
                ->name('product/test'),
        new Route('/product/add', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductController::class, 'add'])
                ->name('product/add'),
        new Route('/product/lookup', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductController::class, 'lookup'])
                ->name('product/lookup'),
        new Route('/product/edit/{id}', [Method::GET, Method::POST])
                ->name('product/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductController::class, 'edit']),
        new Route('/product/delete/{id}', [Method::GET, Method::POST])
                ->name('product/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductController::class, 'delete']),
        new Route('/product/view/{id}', [Method::GET, Method::POST])
                ->name('product/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductController::class, 'view']),
    ), // invoice
];
