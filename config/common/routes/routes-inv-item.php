<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\InvItem\InvItemController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;

return [
    RoutePermission::invoiceGroup(
        new Route(
            pattern: '/invitem/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('invitem/view')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvItemController::class, 'view']),
        new Route(
            pattern: '/invitem/addProduct',
            methods: [Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemController::class, 'addProduct'])
                ->name('invitem/addProduct'),
        new Route(
            pattern: '/invitem/addTask',
            methods: [Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemController::class, 'addTask'])
                ->name('invitem/addTask'),
        new Route(
            pattern: '/invitem/editProduct/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('invitem/editProduct')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemController::class, 'editProduct']),
        new Route(
            pattern: '/invitem/editTask/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('invitem/editTask')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemController::class, 'editTask']),
        new Route(
            pattern: '/invitem/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('invitem/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemController::class, 'delete']),
        new Route(
            pattern: '/invitem/multiple',
            methods: [Method::GET, Method::POST],
        )
                ->name('invitem/multiple')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemController::class, 'multiple']),
    ), // invoice
];
