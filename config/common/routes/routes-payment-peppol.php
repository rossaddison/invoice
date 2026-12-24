<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\PaymentPeppol\PaymentPeppolController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        // Add
        new Route(
            pattern: '/paymentpeppol/add/{inv_id}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([PaymentPeppolController::class, 'add'])
            ->name('paymentpeppol/add'),
        new Get('/paymentpeppol')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentPeppolController::class, 'index'])
                ->name('paymentpeppol/index'),

        // Edit
        new Route(
            pattern: '/paymentpeppol/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
            ->name('paymentpeppol/edit')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([PaymentPeppolController::class, 'edit']),
        new Route(
            pattern: '/paymentpeppol/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('paymentpeppol/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentPeppolController::class, 'delete']),
        new Route(
            pattern: '/paymentpeppol/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('paymentpeppol/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PaymentPeppolController::class, 'view']),
    ), // invoice
];
