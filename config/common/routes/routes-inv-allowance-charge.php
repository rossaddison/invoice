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
        new Route('/invallowancecharge/add/{inv_id}', [Method::GET, Method::POST])
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([InvAllowanceChargeController::class, 'add'])
            ->name('invallowancecharge/add'),

        // Edit
        new Route('/invallowancecharge/edit/{id}', [Method::GET, Method::POST])
            ->name('invallowancecharge/edit')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([InvAllowanceChargeController::class, 'edit']),
        new Route('/invallowancecharge/delete/{id}', [Method::GET, Method::POST])
                ->name('invallowancecharge/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvAllowanceChargeController::class, 'delete']),
        new Route('/invallowancecharge/view/{id}', [Method::GET, Method::POST])
                ->name('invallowancecharge/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvAllowanceChargeController::class, 'view']),
    ), // invoice
];
