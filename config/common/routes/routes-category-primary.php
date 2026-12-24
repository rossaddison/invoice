<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\CategoryPrimary\CategoryPrimaryController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/categoryprimary[/page/{page:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CategoryPrimaryController::class, 'index'])
                ->name('categoryprimary/index'),

        // Add
        new Route('/categoryprimary/add', [Method::GET, Method::POST])
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([CategoryPrimaryController::class, 'add'])
            ->name('categoryprimary/add'),

        // Edit
        new Route('/categoryprimary/edit/{id}', [Method::GET, Method::POST])
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([CategoryPrimaryController::class, 'edit'])
            ->name('categoryprimary/edit'),
        new Route('/categoryprimary/delete/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CategoryPrimaryController::class, 'delete'])
                ->name('categoryprimary/delete'),
        new Route('/categoryprimary/view/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CategoryPrimaryController::class, 'view'])
                ->name('categoryprimary/view'),
    ), // invoice
];
