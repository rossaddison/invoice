<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\InvSentLog\InvSentLogController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/invsentlog/guest')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvSentLogController::class, 'guest'])
                ->name('invsentlog/guest'),
        new Route(
            pattern: '/invsentlog/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('invsentlog/view')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvSentLogController::class, 'view']),
        new Get('/invsentlog')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvSentLogController::class, 'index'])
                ->name('invsentlog/index'),
    ), // invoice
];
