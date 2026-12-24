<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\PaymentMethod\PaymentMethodController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/paymentmethod')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentMethodController::class, 'index'])
                ->name('paymentmethod/index'),
        new Route(
            pattern: '/paymentmethod/add',
            methods: [Method::GET, Method::POST],
        )
                ->name('paymentmethod/add')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentMethodController::class, 'add']),
        new Route(
            pattern: '/paymentmethod/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('paymentmethod/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentMethodController::class, 'edit']),
        new Route(
            pattern: '/paymentmethod/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('paymentmethod/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentMethodController::class, 'delete']),
        new Route(
            pattern: '/paymentmethod/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('paymentmethod/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentMethodController::class, 'view']),
    ), // invoice
];
