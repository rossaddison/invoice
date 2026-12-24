<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\CommonErrors\CommonErrorsController;
use App\Middleware\RoutePermission;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/commonerrors/index')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([CommonErrorsController::class, 'index'])
                ->name('commonerrors/index'),
    ), // invoice
];
