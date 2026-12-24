<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Generator\GeneratorController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/generator')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorController::class, 'index'])
                ->name('generator/index'),
        new Route(
            pattern: '/generator/add',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorController::class, 'add'])
                ->name('generator/add'),
        new Route(
            pattern: '/generator/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorController::class, 'edit']),
        new Route(
            pattern: '/generator/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorController::class, 'delete']),
        new Route(
            pattern: '/generator/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorController::class, 'view']),
        new Route(
            pattern: '/generator/mapper/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/mapper')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorController::class, 'mapper']),
        new Route(
            pattern: '/generator/scope/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/scope')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorController::class, 'scope']),
        new Route(
            pattern: '/generator/_index_adv_paginator/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/_index_adv_paginator')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorController::class, '_index_adv_paginator']),
        new Route(
            pattern: '/generator/_index_adv_paginator_with_filter/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/_index_adv_paginator_with_filter')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorController::class,
                    '_index_adv_paginator_with_filter']),
        new Route(
            pattern: '/generator/quickViewSchema',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/quickViewSchema')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorController::class, 'quickViewSchema']),
    ), // invoice
];
