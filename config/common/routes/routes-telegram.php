<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Telegram\TelegramController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/telegram')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TelegramController::class, 'index'])
                ->name('telegram/index'),
        new Get('/telegram/deleteWebhook')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TelegramController::class, 'deleteWebhook'])
                ->name('telegram/deleteWebhook'),
        new Get('/telegram/getWebhookinfo')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TelegramController::class, 'getWebhookinfo'])
                ->name('telegram/getWebhookinfo'),
        new Get('/telegram/setWebhook')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TelegramController::class, 'setWebhook'])
                ->name('telegram/setWebhook'),
        new Get('/telegram/getUpdates')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TelegramController::class, 'getUpdates'])
                ->name('telegram/getUpdates'),
        new Get('/telegram/send-invoice/{inv_id:\d+}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TelegramController::class, 'sendInvoice'])
                ->name('telegram/sendInvoice'),
        new Get('/telegram/invoice-link/{inv_id:\d+}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TelegramController::class, 'createInvoiceLink'])
                ->name('telegram/invoiceLink'),
        new Get('/telegram/send-pdf/{inv_id:\d+}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TelegramController::class, 'sendPdf'])
                ->name('telegram/sendPdf'),
        new Get('/telegram/send-location')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TelegramController::class, 'sendLocation'])
                ->name('telegram/sendLocation'),
        new Get('/telegram/refund-stars/{payment_id:\d+}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([TelegramController::class, 'refundStars'])
                ->name('telegram/refundStars'),
    ), // invoice

    // Not under RoutePermission::invoiceGroup(): Telegram's servers must be
    // able to POST here with no app session. Secured by
    // X-Telegram-Bot-Api-Secret-Token header verification in the controller,
    // not RBAC — the group's Authentication middleware would otherwise
    // reject every call before that check ever runs.
    new Route(
        pattern: '/telegram/webhook',
        methods: [Method::GET, Method::POST],
    )
        ->action([TelegramController::class, 'webhook'])
        ->name('telegram/webhook'),
];
