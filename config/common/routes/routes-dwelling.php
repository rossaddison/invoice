<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Dwelling\DwellingController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Post;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/dwelling[/page/{page:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'index'])
                ->name('dwelling/index'),
        new Route('/dwelling/add', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'add'])
                ->name('dwelling/add'),
        new Route('/dwelling/edit/{id}', [Method::GET, Method::POST])
                ->name('dwelling/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'edit']),
        new Route('/dwelling/delete/{id}', [Method::GET, Method::POST])
                ->name('dwelling/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'delete']),
        // The page after the Dwelling Generator: link each new dwelling to a client (one dwelling per client).
        new Route('/dwelling/link-clients', [Method::GET, Method::POST])
                ->name('dwelling/linkClients')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'linkClients']),
        // The invoice index card's GPS button (HomeCare): an admin at a pull point posts the phone's reading.
        new Post('/dwelling/set-gps')
                ->name('dwelling/setGps')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'setGps']),
        // The list's Active and Inactive buttons: set the ticked dwellings active, or inactive and noted Cancelled.
        new Post('/dwelling/set-active')
                ->name('dwelling/setActive')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'setActive']),
        new Route('/dwelling/view/{id}', [Method::GET, Method::POST])
                ->name('dwelling/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'view']),
    ), // invoice
];
