<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\DeliveryLocation\DeliveryLocationController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Route(
            pattern: '/del/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('del/view')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([DeliveryLocationController::class, 'view']),
        new Get('/del[/page/{page:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DeliveryLocationController::class, 'index'])
                ->name('del/index'),
        new Route(
            pattern: '/del/add/{client_id}[/{origin}/{origin_id}/{action}]',
            methods: [Method::GET, Method::POST],
        )
                ->name('del/add')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DeliveryLocationController::class, 'add']),

        // arguments eg. {id},[query parameters to build a varying return url
        // i.e. {origin}, {origin_id}, {action}]
        new Route(
            pattern: '/del/edit/{id}[/{origin}/{origin_id}/{action}]',
            methods: [Method::GET, Method::POST],
        )
            ->name('del/edit')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([DeliveryLocationController::class, 'edit']),
        new Route(
            pattern: '/del/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('del/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DeliveryLocationController::class, 'delete']),
    ), // invoice
];
