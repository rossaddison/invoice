<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Report\ReportController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/report')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ReportController::class, 'index'])
                ->name('report/index'),
        new Route('/sales_by_client_index', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ReportController::class, 'salesByClientIndex'])
                ->name('report/salesByClientIndex'),
        new Route('/sales_by_product_index', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ReportController::class, 'salesByProductIndex'])
                ->name('report/salesByProductIndex'),
        new Route('/sales_by_task_index', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ReportController::class, 'salesByTaskIndex'])
                ->name('report/salesByTaskIndex'),
        new Route('/sales_by_year_index', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ReportController::class, 'salesByYearIndex'])
                ->name('report/salesByYearIndex'),
        new Route('/invoice_aging_index', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ReportController::class, 'invoiceAgingIndex'])
                ->name('report/invoiceAgingIndex'),
        new Route('/payment_history_index', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ReportController::class, 'paymentHistoryIndex'])
                ->name('report/paymentHistoryIndex'),
        new Route('/sales_by_year', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ReportController::class, 'salesByYear'])
                ->name('report/salesByYear'),
    ), // invoice
];
