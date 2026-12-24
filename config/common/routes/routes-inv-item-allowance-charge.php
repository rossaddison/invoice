<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\InvItemAllowanceCharge\InvItemAllowanceChargeController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(

        // InvItemAllowanceCharge
        new Get('/invitemallowancecharge')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([InvItemAllowanceChargeController::class, 'index'])
            ->name('invitemallowancecharge/index'),

        // Add
        new Route(
            '/invitemallowancecharge/add/{inv_item_id}',
            [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([InvItemAllowanceChargeController::class, 'add'])
            ->name('invitemallowancecharge/add'),

        // Edit
        new Route('/invitemallowancecharge/edit/{id}', [Method::GET, Method::POST])
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([InvItemAllowanceChargeController::class, 'edit'])
            ->name('invitemallowancecharge/edit'),
        new Route('/invitemallowancecharge/delete/{id}', [Method::GET, Method::POST])
                ->name('invitemallowancecharge/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemAllowanceChargeController::class, 'delete']),
        new Route('/invitemallowancecharge/view/{id}', [Method::GET, Method::POST])
                ->name('invitemallowancecharge/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemAllowanceChargeController::class, 'view']),
    ), // invoice
];
