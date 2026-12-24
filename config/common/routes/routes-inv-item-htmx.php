<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\InvItem\InvItemHtmxController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;

return [
    RoutePermission::invoiceGroup(
        new Route(
            pattern: '/invitemhtmx/addProduct',
            methods: [Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemHtmxController::class, 'addProduct'])
                ->name('invitemhtmx/addProduct'),
        new Route(
            pattern: '/invitemhtmx/addTask',
            methods: [Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvItemHtmxController::class, 'addTask'])
                ->name('invitemhtmx/addTask'),
    ), // invoice
];
