<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\SalesOrder\SalesOrderController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get(
            '/client_salesorders[/page/{page:\d+}[/status/{status:\d+}]]'
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([SalesOrderController::class, 'guest'])
                ->name('salesorder/guest'),
        new Route(
            pattern: '/salesorder/agreeToTerms/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->name('salesorder/agreeToTerms')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([SalesOrderController::class, 'agreeToTerms']),
        new Route(
            pattern: '/salesorder/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('salesorder/edit')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([SalesOrderController::class, 'edit']),
        new Route(
            pattern: '/salesorder/pdf/{include}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([SalesOrderController::class, 'pdf'])
                ->name('salesorder/pdf'),
        new Route(
            pattern: '/salesorder/reject/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->name('salesorder/reject')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([SalesOrderController::class, 'reject']),
        new Route(
            pattern: '/salesorder/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('salesorder/view')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([SalesOrderController::class, 'view']),
        new Route(
            pattern: '/salesorder/urlKey/{key}',
            methods: [Method::GET, Method::POST],
        )
                ->name('salesorder/urlKey')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([SalesOrderController::class, 'urlKey']),
        new Get('/salesorder[/page/{page:\d+}[/status/{status:\d+}]]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SalesOrderController::class, 'index'])
                ->name('salesorder/index'),
        new Route(
            pattern: '/salesorder/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('salesorder/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SalesOrderController::class, 'delete']),
        new Route(
            pattern: '/salesorder/soToInvoice/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('salesorder/soToInvoice')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SalesOrderController::class, 'soToInvoiceConfirm']),
        new Route(
            pattern: '/salesorder/soToInvoiceConfirm',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SalesOrderController::class, 'soToInvoiceConfirm'])
                ->name('salesorder/soToInvoiceConfirm'),
        new Route(
            pattern: '/salesorder/changeStatus',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SalesOrderController::class, 'changeStatus'])
                ->name('salesorder/changeStatus'),
        new Route(
            pattern: '/salesorder/sendOrderResponse/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('salesorder/sendOrderResponse')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SalesOrderController::class, 'sendOrderResponse']),
        new Get('/salesorder/previewOrderResponse/{id}')
                ->name('salesorder/previewOrderResponse')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SalesOrderController::class, 'previewOrderResponse']),
        new Route(
            pattern: '/salesorder/sendOrderResponsePerLine/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('salesorder/sendOrderResponsePerLine')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SalesOrderController::class, 'sendOrderResponsePerLine']),
        new Get('/salesorder/previewOrderResponsePerLine/{id}')
                ->name('salesorder/previewOrderResponsePerLine')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([SalesOrderController::class, 'previewOrderResponsePerLine']),
    ), // invoice
];
