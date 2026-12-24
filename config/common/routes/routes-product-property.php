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
        new Route('/productproperty/add/{product_id}', [Method::GET, Method::POST])
            ->name('productproperty/add')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([ProductPropertyController::class, 'add']),

        // Edit
        new Route('/productproperty/edit/{id}', [Method::GET, Method::POST])
            ->name('productproperty/edit')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([ProductPropertyController::class, 'edit']),
        new Route('/productproperty/delete/{id}', [Method::GET, Method::POST])
                ->name('productproperty/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductPropertyController::class, 'delete']),
        new Route('/productproperty/view/{id}', [Method::GET, Method::POST])
                ->name('productproperty/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductPropertyController::class, 'view']),
    ), // invoice
];
