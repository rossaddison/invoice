<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Generator\GeneratorCodeController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;

return [
    RoutePermission::invoiceGroup(
        new Route('/generator/entity/{id}', [Method::GET, Method::POST])
                ->name('generator/entity')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'entity']),
        new Route('/generator/repo/{id}', [Method::GET, Method::POST])
                ->name('generator/repo')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'repo']),
        new Route('/generator/service/{id}', [Method::GET, Method::POST])
                ->name('generator/service')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'service']),
        new Route('/generator/controller/{id}', [Method::GET, Method::POST])
                ->name('generator/controller')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'controller']),
        new Route('/generator/form/{id}', [Method::GET, Method::POST])
                ->name('generator/form')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'form']),
        new Route('/generator/_index/{id}', [Method::GET, Method::POST])
                ->name('generator/_index')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'generatorIndex']),
        new Route('/generator/_form/{id}', [Method::GET, Method::POST])
                ->name('generator/_form')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'generatorForm']),
        new Route('/generator/_view/{id}', [Method::GET, Method::POST])
                ->name('generator/_view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'generatorView']),
        new Route('/generator/_route/{id}', [Method::GET, Method::POST])
                ->name('generator/_route')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorCodeController::class, 'generatorRoute']),
    ), // invoice
];
