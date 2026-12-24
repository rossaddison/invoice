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
        new Route('/quoteitem/addProduct', [Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'addProduct'])
                ->name('quoteitem/addProduct'),
        new Route('/quoteitem/addTask', [Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'addTask'])
                ->name('quoteitem/addTask'),
        new Route('/quoteitem/editProduct/{id}', [Method::GET, Method::POST])
                ->name('quoteitem/editProduct')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'editProduct']),
        new Route('/quoteitem/editTask/{id}', [Method::GET, Method::POST])
                ->name('quoteitem/editTask')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'editTask']),
        new Route('/quoteitem/delete/{id}', [Method::GET, Method::POST])
                ->name('quoteitem/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'delete']),
        new Route('/quoteitem/multiple', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'multiple'])
                ->name('quoteitem/deleteMultiple'),
        new Route('/quoteitem/view/{id}', [Method::GET, Method::POST])
                ->name('quoteitem/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteItemController::class, 'view']),
    ), // invoice
];
