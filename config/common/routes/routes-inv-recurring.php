<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\InvRecurring\InvRecurringController;
use App\Middleware\RoutePermission;
use Yiisoft\Auth\Middleware\Authentication;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(

        // InvRecurring
        new Get('/invrecurring')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([InvRecurringController::class, 'index'])
            ->name('invrecurring/index'),

        // Add
        new Route(
            pattern: '/invrecurring/add/{inv_id}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([InvRecurringController::class, 'add'])
            ->name('invrecurring/add'),

        // Create via inv.js create_recurring_confirm
        new Route(
            pattern: '/invrecurring/multiple',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([InvRecurringController::class, 'multiple'])
            ->name('invrecurring/multiple'),
        new Route(
            pattern: '/invrecurring/getRecurStartDate',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvRecurringController::class, 'getRecurStartDate'])
                ->name('invrecurring/getRecurStartDate'),

        // Edit
        new Route(
            pattern: '/invrecurring/start/{id}',
            methods: [Method::GET, Method::POST],
        )
            ->name('invrecurring/start')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([InvRecurringController::class, 'start']),
        new Route(
            pattern: '/invrecurring/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('invrecurring/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvRecurringController::class, 'delete']),
        new Route(
            pattern: '/invrecurring/stop/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('invrecurring/stop')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvRecurringController::class, 'stop']),
        new Route(
            pattern: '/invrecurring/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('invrecurring/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvRecurringController::class, 'view']),
        new Route(
            pattern: '/invrecurring/create-from-productclient/{client_id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('invrecurring/create-from-productclient')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvRecurringController::class, 'createFromProductClient']),
    ), // invoice

    // Not under RoutePermission::invoiceGroup(): called by an external
    // scheduled cron job with no app session, so session-based RBAC
    // (RoutePermission::check()) doesn't apply here at all — there's no
    // logged-in user to check a permission against. This is the one route
    // in the app where Yiisoft\Auth\Middleware\Authentication is actually
    // the right tool: a program, not a person, making a single standalone
    // request. See config/web/di/cron-auth.php for the AuthenticatorInterface
    // binding this middleware needs to be constructible at all, and
    // docs/INVRECURRING_CRON_BEARER_AUTH_AUGUST_2026.md for the full
    // before/after story (this route used to check a `cron_key` query
    // parameter by hand, with no real HTTP semantics on failure).
    new Get('/invrecurring/cron')
        ->middleware(Authentication::class)
        ->action([InvRecurringController::class, 'cron'])
        ->name('invrecurring/cron'),
];
