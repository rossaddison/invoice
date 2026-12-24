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
        new Route('/allowancecharge/addAllowance', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([AllowanceChargeController::class, 'addAllowance'])
                ->name('allowancecharge/addAllowance'),
        new Route('/allowancecharge/addCharge', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([AllowanceChargeController::class, 'addCharge'])
                ->name('allowancecharge/addCharge'),
        new Route('/allowancecharge/editAllowance/{id}', [Method::GET, Method::POST])
                ->name('allowancecharge/editAllowance')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([AllowanceChargeController::class, 'editAllowance']),
        new Route('/allowancecharge/editCharge/{id}', [Method::GET, Method::POST])
                ->name('allowancecharge/editCharge')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([AllowanceChargeController::class, 'editCharge']),
        new Route('/allowancecharge/delete/{id}', [Method::GET, Method::POST])
                ->name('allowancecharge/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([AllowanceChargeController::class, 'delete']),
        new Route('/allowancecharge/view/{id}', [Method::GET, Method::POST])
                ->name('allowancecharge/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([AllowanceChargeController::class, 'view']),
    ), // invoice
];
