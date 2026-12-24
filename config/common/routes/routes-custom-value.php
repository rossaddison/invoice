<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\CustomValue\CustomValueController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/customvalue')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomValueController::class, 'index'])
                ->name('customvalue/index'),
        new Route(
            pattern: '/customvalue/field/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomValueController::class, 'field'])
                ->name('customvalue/field'),
        new Route(
            pattern: '/customvalue/new/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomValueController::class, 'new'])
                ->name('customvalue/new'),
        new Route(
            pattern: '/customvalue/add',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomValueController::class, 'add'])
                ->name('customvalue/add'),
        new Route(
            pattern: '/customvalue/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('customvalue/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomValueController::class, 'edit']),
        new Route(
            pattern: '/customvalue/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('customvalue/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomValueController::class, 'delete']),
        new Route(
            pattern: '/customvalue/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('customvalue/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomValueController::class, 'view']),
    ), // invoice
];
