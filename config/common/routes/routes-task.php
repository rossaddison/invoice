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
        new Route('/task/add', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaskController::class, 'add'])
                ->name('task/add'),
        new Route('/task/selection_inv', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaskController::class, 'selectionInv'])
                ->name('task/selectionInv'),
        new Route('/task/selection_quote', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaskController::class, 'selectionQuote'])
                ->name('task/selectionQuote'),
        new Route('/task/edit/{id}', [Method::GET, Method::POST])
                ->name('task/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaskController::class, 'edit']),
        new Route('/task/delete/{id}', [Method::GET, Method::POST])
                ->name('task/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaskController::class, 'delete']),
        new Route('/task/view/{id}', [Method::GET, Method::POST])
                ->name('task/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TaskController::class, 'view']),
    ), // invoice
];
