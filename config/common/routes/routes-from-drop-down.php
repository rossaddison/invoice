<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\FromDropDown\FromDropDownController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/from')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([FromDropDownController::class, 'index'])
                ->name('from/index'),
        new Route(
            pattern: '/from/add',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([FromDropDownController::class, 'add'])
                ->name('from/add'),
        new Route(
            pattern: '/from/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('from/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([FromDropDownController::class, 'edit']),
        new Route(
            pattern: '/from/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('from/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([FromDropDownController::class, 'delete']),
        new Route(
            pattern: '/from/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('from/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([FromDropDownController::class, 'view']),
    ), // invoice
];
