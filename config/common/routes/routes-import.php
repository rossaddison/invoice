<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Import\ImportController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;

return [
    RoutePermission::invoiceGroup(
        new Route('/import/index', [Method::GET, Method::POST])
                ->name('import/index')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ImportController::class, 'index']),
        new Route('/import/testconnection', [Method::GET, Method::POST])
                ->name('import/testconnection')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ImportController::class, 'testConnection']),
        new Route('/import/invoiceplane', [Method::GET, Method::POST])
                ->name('import/invoiceplane')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ImportController::class, 'invoiceplane']),
    ), // invoice
];
