<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Upload\UploadController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/upload')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UploadController::class, 'index'])
                ->name('upload/index'),
        new Route(
            pattern: '/upload/add[/{origin}/{origin_id}/{action}]',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UploadController::class, 'add'])
                ->name('upload/add'),
        new Route(
            pattern: '/upload/edit/{id}[/{origin}/{origin_id}/{action}]',
            methods: [Method::GET, Method::POST],
        )
                ->name('upload/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UploadController::class, 'edit']),
        new Route(
            pattern: '/upload/delete/{id}[/{origin}/{origin_id}/{action}]',
            methods: [Method::GET, Method::POST],
        )
                ->name('upload/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UploadController::class, 'delete']),
        new Route(
            pattern: '/upload/view/{id}[/{origin}/{origin_id}/{action}]',
            methods: [Method::GET, Method::POST],
        )
                ->name('upload/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UploadController::class, 'view']),
    ), // invoice
];
