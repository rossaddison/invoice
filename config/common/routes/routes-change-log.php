<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\ChangeLog\ChangeLogController;
use App\Middleware\RoutePermission;
use Yiisoft\Router\Route\Get;
use Yiisoft\Router\Route\Post;

return [
    RoutePermission::invoiceGroup(
        new Get('/changelog')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([ChangeLogController::class, 'index'])
            ->name('changelog/index'),
        new Get('/changelog/revert/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([ChangeLogController::class, 'revertForm'])
            ->name('changelog/revertForm'),
        new Post('/changelog/revert/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([ChangeLogController::class, 'revert'])
            ->name('changelog/revert'),
    ),
];
