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
        new Route('/customfield/add', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomFieldController::class, 'add'])
                ->name('customfield/add'),
        new Route('/customfield/edit/{id}', [Method::GET, Method::POST])
                ->name('customfield/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomFieldController::class, 'edit']),
        new Route('/customfield/delete/{id}', [Method::GET, Method::POST])
                ->name('customfield/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomFieldController::class, 'delete']),
        new Route('/customfield/view/{id}', [Method::GET, Method::POST])
                ->name('customfield/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CustomFieldController::class, 'view']),
    ), // invoice
];
