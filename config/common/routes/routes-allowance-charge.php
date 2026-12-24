<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\AllowanceCharge\AllowanceChargeController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/allowancecharge')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([AllowanceChargeController::class, 'index'])
                ->name('allowancecharge/index'),
        new Route(
            pattern: '/allowancecharge/addAllowance',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([AllowanceChargeController::class, 'addAllowance'])
                ->name('allowancecharge/addAllowance'),
        new Route(
            pattern: '/allowancecharge/addCharge',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([AllowanceChargeController::class, 'addCharge'])
                ->name('allowancecharge/addCharge'),
        new Route(
            pattern: '/allowancecharge/editAllowance/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('allowancecharge/editAllowance')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([AllowanceChargeController::class, 'editAllowance']),
        new Route(
            pattern: '/allowancecharge/editCharge/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('allowancecharge/editCharge')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([AllowanceChargeController::class, 'editCharge']),
        new Route(
            pattern: '/allowancecharge/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('allowancecharge/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([AllowanceChargeController::class, 'delete']),
        new Route(
            pattern: '/allowancecharge/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('allowancecharge/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([AllowanceChargeController::class, 'view']),
    ), // invoice
];
