<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Qa\QaController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/qa[/page/{page:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QaController::class, 'index'])
                ->name('qa/index'),
        new Route(
            pattern: '/qa/add',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QaController::class, 'add'])
                ->name('qa/add'),
        new Route(
            pattern: '/qa/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('qa/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QaController::class, 'edit']),
        new Route(
            pattern: '/qa/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('qa/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QaController::class, 'delete']),
        new Route(
            pattern: '/qa/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('qa/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QaController::class, 'view']),
    ), // invoice
];
