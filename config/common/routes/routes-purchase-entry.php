<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\PurchaseEntry\PurchaseEntryController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/entry')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PurchaseEntryController::class, 'index'])
                ->name('entry/index'),
        new Route('/entry/add', [Method::GET, Method::POST])
                ->name('entry/add')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PurchaseEntryController::class, 'add']),
        new Route('/entry/edit/{id}', [Method::GET, Method::POST])
                ->name('entry/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PurchaseEntryController::class, 'edit']),
        new Route('/entry/delete/{id}', [Method::GET, Method::POST])
                ->name('entry/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PurchaseEntryController::class, 'delete']),
        new Route('/entry/csv-import', [Method::GET, Method::POST])
                ->name('entry/csv-import')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PurchaseEntryController::class, 'csvImport']),
        new Get('/entry/csv-template')
                ->name('entry/csv-template')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PurchaseEntryController::class, 'csvTemplate']),
        new Get('/entry/view/{id}')
                ->name('entry/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PurchaseEntryController::class, 'view']),
        new Get('/entry/tax-year-locales')
                ->name('entry/tax-year-locales')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PurchaseEntryController::class, 'taxYearLocales']),
        new Route('/entry/apply-tax-year-locale', [Method::POST])
                ->name('entry/apply-tax-year-locale')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PurchaseEntryController::class, 'applyTaxYearLocale']),
    ), // invoice
];
