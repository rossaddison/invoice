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
            pattern: '/quoteallowancecharge/add/{quote_id}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([QuoteAllowanceChargeController::class, 'add'])
            ->name('quoteallowancecharge/add'),

        // Edit
        new Route(
            pattern: '/quoteallowancecharge/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
            ->name('quoteallowancecharge/edit')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([QuoteAllowanceChargeController::class, 'edit']),
        new Route(
            pattern: '/quoteallowancecharge/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('quoteallowancecharge/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteAllowanceChargeController::class, 'delete']),
        new Route(
            pattern: '/quoteallowancecharge/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('quoteallowancecharge/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteAllowanceChargeController::class, 'view']),
    ), // invoice
];
