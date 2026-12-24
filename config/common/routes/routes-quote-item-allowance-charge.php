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
            '/quoteitemallowancecharge/add/{quote_item_id}',
            [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([QuoteItemAllowanceChargeController::class, 'add'])
            ->name('quoteitemallowancecharge/add'),

        // Edit
        new Route('/quoteitemallowancecharge/edit/{id}', [Method::GET, Method::POST])
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([QuoteItemAllowanceChargeController::class, 'edit'])
            ->name('quoteitemallowancecharge/edit'),
        new Route(
            '/quoteitemallowancecharge/delete/{id}',
            [Method::GET, Method::POST],
        )
                ->name('quoteitemallowancecharge/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemAllowanceChargeController::class, 'delete']),
        new Route('/quoteitemallowancecharge/view/{id}', [Method::GET, Method::POST])
                ->name('quoteitemallowancecharge/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemAllowanceChargeController::class, 'view']),
    ), // invoice
];
