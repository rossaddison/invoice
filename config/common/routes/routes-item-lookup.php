<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\ItemLookup\ItemLookupController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/itemlookup')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ItemLookupController::class, 'index'])
                ->name('itemlookup/index'),
        new Route('/itemlookup/add', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ItemLookupController::class, 'add'])
                ->name('itemlookup/add'),
        new Route('/itemlookup/edit/{id}', [Method::GET, Method::POST])
                ->name('itemlookup/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ItemLookupController::class, 'edit']),
        new Route('/itemlookup/delete/{id}', [Method::GET, Method::POST])
                ->name('itemlookup/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ItemLookupController::class, 'delete']),
        new Route('/itemlookup/view/{id}', [Method::GET, Method::POST])
                ->name('itemlookup/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ItemLookupController::class, 'view']),
    ), // invoice
];
