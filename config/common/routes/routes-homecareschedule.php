<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\HomeCareSchedule\HomeCareScheduleController;
use App\Invoice\HomeCareSchedule\RunCodesAction;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Post;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/homecareschedule')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareScheduleController::class, 'index'])
                ->name('homecareschedule/index'),
        new Post('/homecareschedule/preview')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareScheduleController::class, 'preview'])
                ->name('homecareschedule/preview'),
        new Post('/homecareschedule/save')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareScheduleController::class, 'save'])
                ->name('homecareschedule/save'),
        new Route(
            pattern: '/homecareschedule/day',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareScheduleController::class, 'day'])
                ->name('homecareschedule/day'),
        new Post('/homecareschedule/clear')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([HomeCareScheduleController::class, 'clear'])
                ->name('homecareschedule/clear'),
        new Get('/homecareschedule/codes')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action(RunCodesAction::class)
                ->name('homecareschedule/codes'),
    ), // invoice
];
