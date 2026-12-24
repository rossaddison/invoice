<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Import\ImportController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;

return [
    RoutePermission::invoiceGroup(
        new Route(
            pattern: '/import/index',
            methods: [Method::GET, Method::POST],
        )
                ->name('import/index')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ImportController::class, 'index']),
        new Route(
            pattern: '/import/testconnection',
            methods: [Method::GET, Method::POST],
        )
                ->name('import/testconnection')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ImportController::class, 'testConnection']),
        new Route(
            pattern: '/import/invoiceplane',
            methods: [Method::GET, Method::POST],
        )
                ->name('import/invoiceplane')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ImportController::class, 'invoiceplane']),
    ), // invoice
];
