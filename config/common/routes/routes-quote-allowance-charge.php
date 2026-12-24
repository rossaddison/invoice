<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\QuoteAllowanceCharge\QuoteAllowanceChargeController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(

        // QuoteAllowanceCharge
        new Get('/quoteallowancecharge[/page/{page:\d+}]')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([QuoteAllowanceChargeController::class, 'index'])
            ->name('quoteallowancecharge/index'),

        // Add
        new Route(
            '/quoteallowancecharge/add/{quote_id}',
            [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([QuoteAllowanceChargeController::class, 'add'])
            ->name('quoteallowancecharge/add'),

        // Edit
        new Route('/quoteallowancecharge/edit/{id}', [Method::GET, Method::POST])
            ->name('quoteallowancecharge/edit')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([QuoteAllowanceChargeController::class, 'edit']),
        new Route('/quoteallowancecharge/delete/{id}', [Method::GET, Method::POST])
                ->name('quoteallowancecharge/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteAllowanceChargeController::class, 'delete']),
        new Route('/quoteallowancecharge/view/{id}', [Method::GET, Method::POST])
                ->name('quoteallowancecharge/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteAllowanceChargeController::class, 'view']),
    ), // invoice
];
