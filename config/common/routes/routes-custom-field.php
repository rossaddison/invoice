<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\CustomField\CustomFieldController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/customfield[/page/{page:\d+}]')
                ->name('customfield/index')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomFieldController::class, 'index']),
        new Route(
            pattern: '/customfield/add',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomFieldController::class, 'add'])
                ->name('customfield/add'),
        new Route(
            pattern: '/customfield/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('customfield/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomFieldController::class, 'edit']),
        new Route(
            pattern: '/customfield/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('customfield/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomFieldController::class, 'delete']),
        new Route(
            pattern: '/customfield/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('customfield/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomFieldController::class, 'view']),
    ), // invoice
];
