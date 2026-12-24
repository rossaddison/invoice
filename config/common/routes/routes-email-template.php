<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\EmailTemplate\EmailTemplateController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/emailtemplate')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([EmailTemplateController::class, 'index'])
                ->name('emailtemplate/index'),
        new Route('/emailtemplate/addInvoice', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([EmailTemplateController::class, 'addInvoice'])
                ->name('emailtemplate/addInvoice'),
        new Route(
            '/emailtemplate/editInvoice/{email_template_id}',
            [Method::GET, Method::POST],
        )
                ->name('emailtemplate/editInvoice')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([EmailTemplateController::class, 'editInvoice']),
        new Route('/emailtemplate/addQuote', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([EmailTemplateController::class, 'addQuote'])
                ->name('emailtemplate/addQuote'),
        new Route(
            '/emailtemplate/editQuote/{email_template_id}',
            [Method::GET, Method::POST],
        )
                ->name('emailtemplate/editQuote')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([EmailTemplateController::class, 'editQuote']),
        new Route(
            '/emailtemplate/delete/{email_template_id}',
            [Method::GET, Method::POST],
        )
                ->name('emailtemplate/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([EmailTemplateController::class, 'delete']),
        new Route(
            '/emailtemplate/getContent/{email_template_id}',
            [Method::GET, Method::POST],
        )
                ->name('emailtemplate/getContent')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([EmailTemplateController::class, 'getContent']),
        new Get('/emailtemplate/bodyPreview')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([EmailTemplateController::class, 'bodyPreview'])
                ->name('emailtemplate/bodyPreview'),
        new Route(
            '/emailtemplate/preview/{email_template_id}',
            [Method::GET, Method::POST],
        )
                ->name('emailtemplate/preview')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([EmailTemplateController::class, 'preview']),
        new Route(
            '/emailtemplate/view/{email_template_id}',
            [Method::GET, Method::POST],
        )
                ->name('emailtemplate/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([EmailTemplateController::class, 'view']),
    ), // invoice
];
