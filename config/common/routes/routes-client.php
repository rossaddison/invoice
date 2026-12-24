<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Client\ClientController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/client[/page/{page:\d+}[/active/{active}]]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'index'])
                ->name('client/index'),
        new Route(
            pattern: '/client/add/{origin}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'add'])
                ->name('client/add'),
        new Route(
            pattern: '/edit-a-client/{id}/{origin}',
            methods: [Method::GET, Method::POST],
        )
                ->name('client/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'edit']),
        new Route(
            pattern: '/client/editSubmit',
            methods: [Method::GET, Method::POST],
        )
                ->name('client/editSubmit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'editSubmit']),
        new Route(
            pattern: '/client/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('client/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'delete']),
        new Route(
            pattern: '/client/guest',
            methods: [Method::GET, Method::POST],
        )
                ->name('client/guest')
                ->middleware(RoutePermission::check(Permissions::EDIT_CLIENT_PEPPOL))
                ->action([ClientController::class, 'guest']),
        new Route(
            pattern: '/client/saveClientNoteNew',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'saveClientNoteNew'])
                ->name('client/saveClientNoteNew'),
        new Route(
            pattern: '/client/deleteClientNote',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'deleteClientNote'])
                ->name('client/deleteClientNote'),
        new Route(
            pattern: '/client/loadClientNotes',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'loadClientNotes'])
                ->name('client/loadClientNotes'),
        new Route(
            pattern: '/client/view/{id}[/page/{page:\d+}[/status/{status}]]',
            methods: [Method::GET, Method::POST],
        )
                ->name('client/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'view']),

        // Lets staff print a client's home-care QR code on their
        // behalf (many customers are elderly and lack printer access)
        new Get('/client/printQrCode/{id:\d+}')
            ->name('client/printQrCode')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([ClientController::class, 'printQrCode']),
    ), // invoice
];
