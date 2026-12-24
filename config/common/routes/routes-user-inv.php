<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\UserInv\UserInvController;
use App\Invoice\UserInv\UserInvTelegramController;
use App\Middleware\RateLimiter;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

// Two shape-identical route families below (each differing only in
// path/name/action) -- extracted rather than repeated, per this repo's
// own stated priority on reducing SonarQube string/code duplication
// (see CLAUDE.md). $adminUserInvRoute: the admin userinv/* CRUD/role
// actions, gated by EDIT_INV. $guestUserInvRoute: the observer's own
// self-service actions (view/edit their own UserInv row, list-size and
// sticky-navbar/grid-header preferences), gated by EDIT_USER_INV instead
// -- an observer manages their own preferences, not the admin userinv/*
// CRUD screens.
$adminUserInvRoute = static fn(string $path, string $name, string $action): Route =>
    new Route(
        pattern: $path,
        methods: [Method::GET, Method::POST],
    )
        ->name($name)
        ->middleware(RoutePermission::check(Permissions::EDIT_INV))
        ->action([UserInvController::class, $action]);

$guestUserInvRoute = static fn(string $path, string $name, string $action): Route =>
    new Route(
        pattern: $path,
        methods: [Method::GET, Method::POST],
    )
        ->name($name)
        ->middleware(RoutePermission::check(Permissions::EDIT_USER_INV))
        ->action([UserInvController::class, $action]);

// The profile page's Telegram link and unlink: same permission, their own controller.
$guestTelegramRoute = static fn(string $path, string $name, string $action): Route =>
    new Route(
        pattern: $path,
        methods: [Method::GET, Method::POST],
    )
        ->name($name)
        ->middleware(RoutePermission::check(Permissions::EDIT_USER_INV))
        ->action([UserInvTelegramController::class, $action]);

return [
    RoutePermission::invoiceGroup(

        // UserInv
        new Get('/userinv[/page/{page:\d+}[/active/{active}]]')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([UserInvController::class, 'index'])
            ->name('userinv/index'),

        // Add
        new Route(
            pattern: '/userinv/add',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([UserInvController::class, 'add'])
            ->name('userinv/add'),

        // Edit
        new Route(
            pattern: '/userinv/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
            ->name('userinv/edit')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([UserInvController::class, 'edit']),

        // Guest self-service -- see App\Invoice\UserInv\UserInvController::
        // guest()/guestlimit()/guestStickyNavbar()/guestStickyGridHeader().
        $guestUserInvRoute('/userinv/guest', 'userinv/guest', 'guest'),
        // Telegram: link by a one-time t.me token (the webhook stores the chat id), and unlink.
        $guestTelegramRoute('/userinv/guest/telegram-link', 'userinv/guestTelegramLink', 'link'),
        $guestTelegramRoute('/userinv/guest/telegram-unlink', 'userinv/guestTelegramUnlink', 'unlink'),
        $guestUserInvRoute(
            '/userinv/guestlimit/{userinv_id}/{limit}/{origin}',
            'userinv/guestlimit',
            'guestlimit',
        ),
        $guestUserInvRoute(
            '/userinv/gueststickynavbar/{userinv_id}/{value}/{origin}',
            'userinv/guestStickyNavbar',
            'guestStickyNavbar',
        ),
        $guestUserInvRoute(
            '/userinv/gueststickygridheader/{userinv_id}/{value}/{origin}',
            'userinv/guestStickyGridHeader',
            'guestStickyGridHeader',
        ),

        // Admin userinv/* CRUD and role-assignment actions.
        $adminUserInvRoute('/userinv/client/{id}', 'userinv/client', 'client'),
        $adminUserInvRoute('/userinv/delete/{id}', 'userinv/delete', 'delete'),
        $adminUserInvRoute('/userinv/view/{id}', 'userinv/view', 'view'),
        $adminUserInvRoute('/userinv/accountant/{user_id}', 'userinv/accountant', 'assignAccountantRole'),
        $adminUserInvRoute('/userinv/revoke/{user_id}', 'userinv/revoke', 'revokeAllRoles'),
        $adminUserInvRoute('/userinv/observer/{user_id}', 'userinv/observer', 'assignObserverRole'),
        $adminUserInvRoute('/userinv/sync-rbac-link/{user_id}', 'userinv/sync-rbac-link', 'syncRbacLink'),
        $adminUserInvRoute('/userinv/admin/{user_id}', 'userinv/admin', 'assignAdminRole'),
        $adminUserInvRoute('/userinv/worker/{user_id}', 'userinv/worker', 'assignWorkerRole'),
    ), // invoice

    // Not under RoutePermission::invoiceGroup(): a brand-new invitee clicking
    // this emailed link has no app session yet. Secured by the masked,
    // time-limited token in the URL itself, not RBAC — the group's
    // Authentication middleware would otherwise reject every call before
    // the token is ever checked.
    new Route(
        pattern: '/userinv/signup/{language}/{token}/{tokenType}',
        methods: [Method::GET, Method::POST],
    )
        // Throttled on GET too (the emailed link is a GET): 10 per 60 s per real IP, 120 across everyone.
        ->middleware(RateLimiter::globalAnyMethod(120))
        ->middleware(RateLimiter::perIpAnyMethod(10, 'userinv_signup_confirm'))
        ->name('userinv/signup')
        ->action([UserInvController::class, 'signup']),
];
