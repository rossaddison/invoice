<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\QuoteItemAllowanceCharge\QuoteItemAllowanceChargeController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(

        // QuoteItemAllowanceCharge
        new Get('/quoteitemallowancecharge')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([QuoteItemAllowanceChargeController::class, 'index'])
            ->name('quoteitemallowancecharge/index'),

        // Add
        new Route(
            pattern: '/quoteitemallowancecharge/add/{quote_item_id}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([QuoteItemAllowanceChargeController::class, 'add'])
            ->name('quoteitemallowancecharge/add'),

        // Edit
        new Route(
            pattern: '/quoteitemallowancecharge/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([QuoteItemAllowanceChargeController::class, 'edit'])
            ->name('quoteitemallowancecharge/edit'),
        new Route(
            pattern: '/quoteitemallowancecharge/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('quoteitemallowancecharge/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemAllowanceChargeController::class, 'delete']),
        new Route(
            pattern: '/quoteitemallowancecharge/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('quoteitemallowancecharge/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemAllowanceChargeController::class, 'view']),
    ), // invoice
];
