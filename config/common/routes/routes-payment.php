<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Payment\PaymentController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Route(
            pattern: '/payment/add',
            methods: [Method::GET, Method::POST],
        )
                ->name('payment/add')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentController::class, 'add']),
        new Route(
            pattern: '/payment/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('payment/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentController::class, 'edit']),
        new Route(
            pattern: '/payment/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('payment/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentController::class, 'delete']),
        new Route(
            pattern: '/payment/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('payment/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentController::class, 'view']),
        new Get('/payment[/page/{page:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_PAYMENT))
                ->action([PaymentController::class, 'index'])
                ->name('payment/index'),
        new Get('/user_client_payments[/page/{page:\d+}]')
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PaymentController::class, 'guest'])
                ->name('payment/guest'),
        new Get('/online_log[/page/{page:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_PAYMENT))
                ->action([PaymentController::class, 'onlineLog'])
                ->name('payment/onlineLog'),
        new Get('/guest_online_log[/page/{page:\d+}]')
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PaymentController::class, 'guestOnlineLog'])
                ->name('payment/guestOnlineLog'),
    ), // invoice
];
