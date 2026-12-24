<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\TaxRate\TaxRateController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/taxrate')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaxRateController::class, 'index'])
                ->name('taxrate/index'),
        new Route('/taxrate/add', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaxRateController::class, 'add'])
                ->name('taxrate/add'),
        new Route('/taxrate/edit/{tax_rate_id}', [Method::GET, Method::POST])
                ->name('taxrate/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaxRateController::class, 'edit']),
        new Route('/taxrate/delete/{tax_rate_id}', [Method::GET, Method::POST])
                ->name('taxrate/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaxRateController::class, 'delete']),
        new Route('/taxrate/view/{tax_rate_id}', [Method::GET, Method::POST])
                ->name('taxrate/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaxRateController::class, 'view']),
    ), // invoice
];
