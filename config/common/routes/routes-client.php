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
        new Route('/client/add/{origin}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'add'])
                ->name('client/add'),
        new Route('/edit-a-client/{id}/{origin}', [Method::GET, Method::POST])
                ->name('client/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'edit']),
        new Route('/client/editSubmit', [Method::GET, Method::POST])
                ->name('client/editSubmit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'editSubmit']),
        new Route('/client/delete/{id}', [Method::GET, Method::POST])
                ->name('client/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'delete']),
        new Route('/client/guest', [Method::GET, Method::POST])
                ->name('client/guest')
                ->middleware(RoutePermission::check(Permissions::EDIT_CLIENT_PEPPOL))
                ->action([ClientController::class, 'guest']),
        new Route('/client/saveClientNoteNew', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'saveClientNoteNew'])
                ->name('client/saveClientNoteNew'),
        new Route('/client/deleteClientNote', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'deleteClientNote'])
                ->name('client/deleteClientNote'),
        new Route('/client/loadClientNotes', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientController::class, 'loadClientNotes'])
                ->name('client/loadClientNotes'),
        new Route(
            '/client/view/{id}[/page/{page:\d+}[/status/{status}]]',
            [Method::GET, Method::POST],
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
