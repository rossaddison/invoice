<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\InvAllowanceCharge\InvAllowanceChargeController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(

        // InvAllowanceCharge
        new Get('/invallowancecharge[/page/{page:\d+}]')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([InvAllowanceChargeController::class, 'index'])
            ->name('invallowancecharge/index'),

        // Add
        new Route(
            pattern: '/invallowancecharge/add/{inv_id}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([InvAllowanceChargeController::class, 'add'])
            ->name('invallowancecharge/add'),

        // Edit
        new Route(
            pattern: '/invallowancecharge/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
            ->name('invallowancecharge/edit')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([InvAllowanceChargeController::class, 'edit']),
        new Route(
            pattern: '/invallowancecharge/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('invallowancecharge/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvAllowanceChargeController::class, 'delete']),
        new Route(
            pattern: '/invallowancecharge/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('invallowancecharge/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvAllowanceChargeController::class, 'view']),
    ), // invoice
];
