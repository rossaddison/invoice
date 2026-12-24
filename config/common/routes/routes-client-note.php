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
        new Route('/clientnote/view/{id}', [Method::GET, Method::POST])
            ->name('clientnote/view')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([ClientNoteController::class, 'view']),
        new Get('/clientnote')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientNoteController::class, 'index'])
                ->name('clientnote/index'),
        new Route('/clientnote/add', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientNoteController::class, 'add'])
                ->name('clientnote/add'),
        new Route('/clientnote/edit/{id}', [Method::GET, Method::POST])
                ->name('clientnote/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientNoteController::class, 'edit']),
        new Route('/clientnote/delete/{id}', [Method::GET, Method::POST])
                ->name('clientnote/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ClientNoteController::class, 'delete']),
    ), // invoice
];
