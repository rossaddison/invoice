<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Task\TaskController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/task[/page/{page:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaskController::class, 'index'])
                ->name('task/index'),
        new Route(
            pattern: '/task/add',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaskController::class, 'add'])
                ->name('task/add'),
        new Route(
            pattern: '/task/selection_inv',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaskController::class, 'selectionInv'])
                ->name('task/selectionInv'),
        new Route(
            pattern: '/task/selection_quote',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaskController::class, 'selectionQuote'])
                ->name('task/selectionQuote'),
        new Route(
            pattern: '/task/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('task/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaskController::class, 'edit']),
        new Route(
            pattern: '/task/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('task/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaskController::class, 'delete']),
        new Route(
            pattern: '/task/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('task/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaskController::class, 'view']),
    ), // invoice
];
