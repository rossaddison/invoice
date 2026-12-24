<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\QuoteItem\QuoteItemController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/quoteitem')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'index'])
                ->name('quoteitem/index'),
        new Route(
            pattern: '/quoteitem/addProduct',
            methods: [Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'addProduct'])
                ->name('quoteitem/addProduct'),
        new Route(
            pattern: '/quoteitem/addTask',
            methods: [Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'addTask'])
                ->name('quoteitem/addTask'),
        new Route(
            pattern: '/quoteitem/editProduct/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('quoteitem/editProduct')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'editProduct']),
        new Route(
            pattern: '/quoteitem/editTask/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('quoteitem/editTask')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'editTask']),
        new Route(
            pattern: '/quoteitem/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('quoteitem/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'delete']),
        new Route(
            pattern: '/quoteitem/multiple',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'multiple'])
                ->name('quoteitem/deleteMultiple'),
        new Route(
            pattern: '/quoteitem/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('quoteitem/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'view']),
    ), // invoice
];
