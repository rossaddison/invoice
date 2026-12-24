<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\UserClient\UserClientController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;

return [
    RoutePermission::invoiceGroup(
        new Route(
            pattern: '/userclient/new/{user_id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UserClientController::class, 'new'])
                ->name('userclient/new'),
        new Route(
            pattern: '/userclient/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('userclient/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UserClientController::class, 'delete']),
    ), // invoice
];
