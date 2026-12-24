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
            '/upload/add[/{origin}/{origin_id}/{action}]',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UploadController::class, 'add'])
                ->name('upload/add'),
        new Route(
            '/upload/edit/{id}[/{origin}/{origin_id}/{action}]',
            [Method::GET, Method::POST],
        )
                ->name('upload/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UploadController::class, 'edit']),
        new Route(
            '/upload/delete/{id}[/{origin}/{origin_id}/{action}]',
            [Method::GET, Method::POST],
        )
                ->name('upload/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UploadController::class, 'delete']),
        new Route(
            '/upload/view/{id}[/{origin}/{origin_id}/{action}]',
            [Method::GET, Method::POST],
        )
                ->name('upload/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([UploadController::class, 'view']),
    ), // invoice
];
