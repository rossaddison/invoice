<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\ClientNote\ClientNoteController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        // ************************************ pVI's *********************************
        new Route(
            pattern: '/clientnote/view/{id}',
            methods: [Method::GET, Method::POST],
        )
            ->name('clientnote/view')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([ClientNoteController::class, 'view']),
        new Get('/clientnote')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientNoteController::class, 'index'])
                ->name('clientnote/index'),
        new Route(
            pattern: '/clientnote/add',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientNoteController::class, 'add'])
                ->name('clientnote/add'),
        new Route(
            pattern: '/clientnote/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('clientnote/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientNoteController::class, 'edit']),
        new Route(
            pattern: '/clientnote/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('clientnote/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientNoteController::class, 'delete']),
    ), // invoice
];
