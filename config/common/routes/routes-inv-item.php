<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\InvItem\InvItemController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;

return [
    RoutePermission::invoiceGroup(
        new Route('/invitem/view/{id}', [Method::GET, Method::POST])
                ->name('invitem/view')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvItemController::class, 'view']),
        new Route('/invitem/addProduct', [Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemController::class, 'addProduct'])
                ->name('invitem/addProduct'),
        new Route('/invitem/addTask', [Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemController::class, 'addTask'])
                ->name('invitem/addTask'),
        new Route('/invitem/editProduct/{id}', [Method::GET, Method::POST])
                ->name('invitem/editProduct')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemController::class, 'editProduct']),
        new Route('/invitem/editTask/{id}', [Method::GET, Method::POST])
                ->name('invitem/editTask')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemController::class, 'editTask']),
        new Route('/invitem/delete/{id}', [Method::GET, Method::POST])
                ->name('invitem/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemController::class, 'delete']),
        new Route('/invitem/multiple', [Method::GET, Method::POST])
                ->name('invitem/multiple')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemController::class, 'multiple']),
    ), // invoice
];
