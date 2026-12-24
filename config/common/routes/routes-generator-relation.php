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
        new Route('/generatorrelation/add', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorRelationController::class, 'add'])
                ->name('generatorrelation/add'),
        new Route('/generatorrelation/edit/{id}', [Method::GET, Method::POST])
                ->name('generatorrelation/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorRelationController::class, 'edit']),
        new Route('/generatorrelation/delete/{id}', [Method::GET, Method::POST])
                ->name('generatorrelation/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorRelationController::class, 'delete']),
        new Route('/generatorrelation/view/{id}', [Method::GET, Method::POST])
                ->name('generatorrelation/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([GeneratorRelationController::class, 'view']),
    ), // invoice
];
