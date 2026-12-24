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
        new Route(
            pattern: '/project/add',
            methods: [Method::GET, Method::POST],
        )
                ->name('project/add')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProjectController::class, 'add']),
        new Route(
            pattern: '/project/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('project/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProjectController::class, 'edit']),
        new Route(
            pattern: '/project/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('project/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProjectController::class, 'delete']),
        new Route(
            pattern: '/project/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('project/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProjectController::class, 'view']),
    ), // invoice
];
