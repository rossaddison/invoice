<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Dwelling\DwellingController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;

return [
    RoutePermission::invoiceGroup(
        Route::get('/dwelling[/page/{page:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'index'])
                ->name('dwelling/index'),
        Route::methods([Method::GET, Method::POST], '/dwelling/add')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'add'])
                ->name('dwelling/add'),
        Route::methods([Method::GET, Method::POST], '/dwelling/edit/{id}')
                ->name('dwelling/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'edit']),
        Route::methods([Method::GET, Method::POST], '/dwelling/delete/{id}')
                ->name('dwelling/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'delete']),
        // The page after the Dwelling Generator: link each new dwelling to a client (one dwelling per client).
        Route::methods([Method::GET, Method::POST], '/dwelling/link-clients')
                ->name('dwelling/linkClients')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'linkClients']),
        // The invoice index card's GPS button (HomeCare): an admin at a pull point posts the phone's reading.
        Route::post('/dwelling/set-gps')
                ->name('dwelling/setGps')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'setGps']),
        Route::methods([Method::GET, Method::POST], '/dwelling/view/{id}')
                ->name('dwelling/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'view']),
    ), // invoice
];
