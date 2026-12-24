<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Project\ProjectController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/project[/page/{page:\d+}]')
                ->name('project/index')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProjectController::class, 'index']),
        new Route('/project/add', [Method::GET, Method::POST])
                ->name('project/add')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProjectController::class, 'add']),
        new Route('/project/edit/{id}', [Method::GET, Method::POST])
                ->name('project/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProjectController::class, 'edit']),
        new Route('/project/delete/{id}', [Method::GET, Method::POST])
                ->name('project/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProjectController::class, 'delete']),
        new Route('/project/view/{id}', [Method::GET, Method::POST])
                ->name('project/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProjectController::class, 'view']),
    ), // invoice
];
