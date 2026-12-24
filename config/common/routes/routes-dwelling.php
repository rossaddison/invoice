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
        new Route(
            pattern: '/dwelling/add',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'add'])
                ->name('dwelling/add'),
        new Route(
            pattern: '/dwelling/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('dwelling/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'edit']),
        new Route(
            pattern: '/dwelling/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('dwelling/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'delete']),
        // The page after the Dwelling Generator: link each new dwelling to a client (one dwelling per client).
        new Route(
            pattern: '/dwelling/link-clients',
            methods: [Method::GET, Method::POST],
        )
                ->name('dwelling/linkClients')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'linkClients']),
        // The invoice index card's GPS button (HomeCare): an admin at a pull point posts the phone's reading.
        new Post('/dwelling/set-gps')
                ->name('dwelling/setGps')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'setGps']),
        new Route(
            pattern: '/dwelling/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('dwelling/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([DwellingController::class, 'view']),
    ), // invoice
];
