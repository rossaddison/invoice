<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Generator\GeneratorCodeController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;

return [
    RoutePermission::invoiceGroup(
        new Route(
            pattern: '/generator/entity/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/entity')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'entity']),
        new Route(
            pattern: '/generator/repo/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/repo')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'repo']),
        new Route(
            pattern: '/generator/service/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/service')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'service']),
        new Route(
            pattern: '/generator/controller/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/controller')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'controller']),
        new Route(
            pattern: '/generator/form/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/form')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'form']),
        new Route(
            pattern: '/generator/_index/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/_index')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'generatorIndex']),
        new Route(
            pattern: '/generator/_form/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/_form')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'generatorForm']),
        new Route(
            pattern: '/generator/_view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/_view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'generatorView']),
        new Route(
            pattern: '/generator/_route/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generator/_route')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'generatorRoute']),
    ), // invoice
];
