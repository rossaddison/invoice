<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Merchant\MerchantController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/merchant')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([MerchantController::class, 'index'])
                ->name('merchant/index'),
        new Route(
            pattern: '/merchant/add',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([MerchantController::class, 'add'])
                ->name('merchant/add'),
        new Route(
            pattern: '/merchant/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('merchant/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([MerchantController::class, 'edit']),
        new Route(
            pattern: '/merchant/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('merchant/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([MerchantController::class, 'delete']),
        new Route(
            pattern: '/merchant/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('merchant/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([MerchantController::class, 'view']),
    ), // invoice
];
