<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\ClientPeppol\ClientPeppolController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/clientpeppol')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientPeppolController::class, 'index'])
                ->name('clientpeppol/index'),

        // Add
        new Route(
            pattern: '/clientpeppol/add/{client_id}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_CLIENT_PEPPOL))
            ->action([ClientPeppolController::class, 'add'])
            ->name('clientpeppol/add'),

        // Edit
        new Route(
            pattern: '/clientpeppol/edit/{client_id}',
            methods: [Method::GET, Method::POST],
        )
            ->name('clientpeppol/edit')
            ->middleware(RoutePermission::check(Permissions::EDIT_CLIENT_PEPPOL))
            ->action([ClientPeppolController::class, 'edit']),
        new Route(
            pattern: '/clientpeppol/delete/{client_id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('clientpeppol/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_CLIENT_PEPPOL))
                ->action([ClientPeppolController::class, 'delete']),
        new Route(
            pattern: '/clientpeppol/view/{client_id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('clientpeppol/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_CLIENT_PEPPOL))
                ->action([ClientPeppolController::class, 'view']),
    ), // invoice
];
