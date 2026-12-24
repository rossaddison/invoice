<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Worker\WorkerController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/worker')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([WorkerController::class, 'index'])
                ->name('worker/index'),
        new Route('/worker/add', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([WorkerController::class, 'add'])
                ->name('worker/add'),
        new Route('/worker/edit/{worker_id}', [Method::GET, Method::POST])
                ->name('worker/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([WorkerController::class, 'edit']),
        new Route('/worker/delete/{worker_id}', [Method::GET, Method::POST])
                ->name('worker/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([WorkerController::class, 'delete']),
        new Route('/worker/view/{worker_id}', [Method::GET, Method::POST])
                ->name('worker/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([WorkerController::class, 'view']),
    ), // invoice
];
