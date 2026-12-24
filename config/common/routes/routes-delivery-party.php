<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\DeliveryParty\DeliveryPartyController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/deliveryparty')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DeliveryPartyController::class, 'index'])
                ->name('deliveryparty/index'),

        // Add
        new Route(
            pattern: '/deliveryparty/add',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([DeliveryPartyController::class, 'add'])
            ->name('deliveryparty/add'),

        // Edit
        new Route(
            pattern: '/deliveryparty/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
            ->name('deliveryparty/edit')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([DeliveryPartyController::class, 'edit']),
        new Route(
            pattern: '/deliveryparty/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('deliveryparty/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DeliveryPartyController::class, 'delete']),
        new Route(
            pattern: '/deliveryparty/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('deliveryparty/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DeliveryPartyController::class, 'view']),
    ), // invoice
];
