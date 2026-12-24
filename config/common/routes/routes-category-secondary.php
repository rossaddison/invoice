<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\CategorySecondary\CategorySecondaryController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/categorysecondary[/page/{page:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CategorySecondaryController::class, 'index'])
                ->name('categorysecondary/index'),

        // Add
        new Route('/categorysecondary/add', [Method::GET, Method::POST])
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([CategorySecondaryController::class, 'add'])
            ->name('categorysecondary/add'),

        // Edit
        new Route('/categorysecondary/edit/{id}', [Method::GET, Method::POST])
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([CategorySecondaryController::class, 'edit'])
            ->name('categorysecondary/edit'),
        new Route('/categorysecondary/delete/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CategorySecondaryController::class, 'delete'])
                ->name('categorysecondary/delete'),
        new Route('/categorysecondary/view/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CategorySecondaryController::class, 'view'])
                ->name('categorysecondary/view'),
    ), // invoice
];
