<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Delivery\DeliveryController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/delivery')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DeliveryController::class, 'index'])
                ->name('delivery/index'),

        // Add
        new Route('/delivery/add/{inv_id}', [Method::GET, Method::POST])
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([DeliveryController::class, 'add'])
            ->name('delivery/add'),

        // Edit
        new Route('/delivery/edit/{id}', [Method::GET, Method::POST])
            ->name('delivery/edit')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([DeliveryController::class, 'edit']),
        new Route('/delivery/delete/{id}', [Method::GET, Method::POST])
                ->name('delivery/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DeliveryController::class, 'delete']),
        new Route('/delivery/view/{id}', [Method::GET, Method::POST])
                ->name('delivery/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DeliveryController::class, 'view']),
    ), // invoice
];
