<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\HomeCareRunImport\HomeCareRunImportController;
use App\Middleware\RoutePermission;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Post;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/homecarerunimport')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareRunImportController::class, 'index'])
                ->name('homecarerunimport/index'),
        new Post('/homecarerunimport/preview')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareRunImportController::class, 'preview'])
                ->name('homecarerunimport/preview'),
        new Post('/homecarerunimport/template')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareRunImportController::class, 'template'])
                ->name('homecarerunimport/template'),
        new Post('/homecarerunimport/upload')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareRunImportController::class, 'upload'])
                ->name('homecarerunimport/upload'),
        new Post('/homecarerunimport/save')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareRunImportController::class, 'save'])
                ->name('homecarerunimport/save'),
        new Post('/homecarerunimport/export')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareRunImportController::class, 'export'])
                ->name('homecarerunimport/export'),
    ), // invoice
];
