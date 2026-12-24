<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\GeneratorRelation\GeneratorRelationController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/generatorrelation')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorRelationController::class, 'index'])
                ->name('generatorrelation/index'),
        new Route(
            pattern: '/generatorrelation/add',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorRelationController::class, 'add'])
                ->name('generatorrelation/add'),
        new Route(
            pattern: '/generatorrelation/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generatorrelation/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorRelationController::class, 'edit']),
        new Route(
            pattern: '/generatorrelation/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generatorrelation/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorRelationController::class, 'delete']),
        new Route(
            pattern: '/generatorrelation/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('generatorrelation/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorRelationController::class, 'view']),
    ), // invoice
];
