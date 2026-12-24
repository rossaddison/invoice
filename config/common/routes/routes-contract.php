<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Contract\ContractController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Route('/contract/view/{id}', [Method::GET, Method::POST])
                ->name('contract/view')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([ContractController::class, 'view']),
        new Get('/contract')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ContractController::class, 'index'])
                ->name('contract/index'),
        new Route('/contract/add/{client_id}', [Method::GET, Method::POST])
                ->name('contract/add')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ContractController::class, 'add']),
        new Route('/contract/edit/{id}', [Method::GET, Method::POST])
                ->name('contract/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ContractController::class, 'edit']),
        new Route('/contract/delete/{id}', [Method::GET, Method::POST])
                ->name('contract/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ContractController::class, 'delete']),
    ), // invoice
];
