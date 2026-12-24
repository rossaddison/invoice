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
        new Route('/paymentmethod/add', [Method::GET, Method::POST])
                ->name('paymentmethod/add')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentMethodController::class, 'add']),
        new Route('/paymentmethod/edit/{id}', [Method::GET, Method::POST])
                ->name('paymentmethod/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentMethodController::class, 'edit']),
        new Route('/paymentmethod/delete/{id}', [Method::GET, Method::POST])
                ->name('paymentmethod/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentMethodController::class, 'delete']),
        new Route('/paymentmethod/view/{id}', [Method::GET, Method::POST])
                ->name('paymentmethod/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentMethodController::class, 'view']),
    ), // invoice
];
