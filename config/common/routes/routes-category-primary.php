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
        new Route(
            pattern: '/categoryprimary/add',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([CategoryPrimaryController::class, 'add'])
            ->name('categoryprimary/add'),

        // Edit
        new Route(
            pattern: '/categoryprimary/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([CategoryPrimaryController::class, 'edit'])
            ->name('categoryprimary/edit'),
        new Route(
            pattern: '/categoryprimary/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CategoryPrimaryController::class, 'delete'])
                ->name('categoryprimary/delete'),
        new Route(
            pattern: '/categoryprimary/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CategoryPrimaryController::class, 'view'])
                ->name('categoryprimary/view'),
    ), // invoice
];
