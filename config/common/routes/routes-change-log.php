<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\ChangeLog\ChangeLogController;
use App\Middleware\RoutePermission;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/changelog')
            ->middleware(RoutePermission::check(Permissions::EDIT_USER_INV))
            ->action([ChangeLogController::class, 'index'])
            ->name('changelog/index'),
    ),
];
