<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\HomeCareRunSheet\HomeCareRunSheetController;
use App\Middleware\RoutePermission;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Post;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/homecarerunsheet')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareRunSheetController::class, 'index'])
                ->name('homecarerunsheet/index'),
        new Post('/homecarerunsheet/export')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareRunSheetController::class, 'export'])
                ->name('homecarerunsheet/export'),
        new Get('/homecarerunsheet/review/{id:\d+}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareRunSheetController::class, 'review'])
                ->name('homecarerunsheet/review'),
        new Get('/homecarerunsheet/download/{id:\d+}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareRunSheetController::class, 'downloadSpreadsheet'])
                ->name('homecarerunsheet/download'),
        new Post('/homecarerunsheet/upload/{id:\d+}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareRunSheetController::class, 'uploadScan'])
                ->name('homecarerunsheet/upload'),
        new Post('/homecarerunsheet/save/{id:\d+}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareRunSheetController::class, 'save'])
                ->name('homecarerunsheet/save'),
        new Post('/homecarerunsheet/apply/{id:\d+}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareRunSheetController::class, 'apply'])
                ->name('homecarerunsheet/apply'),
    ), // invoice
];
