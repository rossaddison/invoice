<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Quote\QuoteController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/client_quotes[/page/{page:\d+}[/status/{status:\d+}]]')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([QuoteController::class, 'guest'])
                ->name('quote/guest'),
        new Route('/quote/pdf/{include}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([QuoteController::class, 'pdf'])
                ->name('quote/pdf'),
        // Staff only: it takes the quote id, client and group from the request with no ownership check, and
        // the button that calls it (QuoteToolbar) is shown only to edit.inv. VIEW_INV let any observer
        // create sales orders from any quote.
        new Route('/quote/quoteToSoConfirm', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'quoteToSoConfirm'])
                ->name('quote/quoteToSoConfirm'),
        new Route('/quote/view/{id}', [Method::GET, Method::POST])
                ->name('quote/view')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([QuoteController::class, 'view']),

        // The individual must have been give the url on the email sent and also
        // have been assigned the observer role under resources/rbac/items by using
        // assignRole command at command prompt
        new Route('/quote/urlKey/{url_key}', [Method::GET, Method::POST])
            ->name('quote/urlKey')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([QuoteController::class, 'urlKey']),

        // The individual that is sent the quote approves with/without a purchase
        // order number
        new Route('/quote/approve', [Method::GET, Method::POST])
            ->name('quote/approve')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([QuoteController::class, 'approve']),

        // The individual that is sent the quote rejects it.
        new Route('/quote/reject/{url_key}', [Method::GET, Method::POST])
            ->name('quote/reject')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([QuoteController::class, 'reject']),
        new Route('/quote/add/{origin}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'add'])
                ->name('quote/add'),
        new Route('/quote/emailStage0/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'emailStage0'])
                ->name('quote/emailStage0'),
        new Route('/quote/emailStage2/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'emailStage2'])
                ->name('quote/emailStage2'),
        new Get('/quote[/page/{page:\d+}[/status/{status:\d+}]]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'index'])
                ->name('quote/index'),
        new Route('/quote/saveCustom', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'saveCustom'])
                ->name('quote/saveCustom'),
        new Route('/quote/saveQuoteTaxRate', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'saveQuoteTaxRate'])
                ->name('quote/saveQuoteTaxRate'),
        new Route('/quote/changeStatus', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'changeStatus'])
                ->name('quote/changeStatus'),
        new Route('/quote/deleteQuoteTaxRate/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'deleteQuoteTaxRate'])
                ->name('quote/deleteQuoteTaxRate'),
        new Route('/quote/deleteQuoteItem/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'deleteQuoteItem'])
                ->name('quote/deleteQuoteItem'),
        new Route('/quote/pdfDashboardIncludeCf/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([QuoteController::class, 'pdfDashboardIncludeCf'])
                ->name('quote/pdfDashboardIncludeCf'),
        new Route('/quote/pdfDashboardExcludeCf/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([QuoteController::class, 'pdfDashboardExcludeCf'])
                ->name('quote/pdfDashboardExcludeCf'),
        new Route('/quote/modalcreate', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'modalcreate'])
                ->name('quote/modalcreate'),
        new Route('/quote/confirm', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'confirm'])
                ->name('quote/confirm'),
        new Route('/quote/createConfirm', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'createConfirm'])
                ->name('quote/createConfirm'),
        new Route('/quote/quoteToInvoiceConfirm', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'quoteToInvoiceConfirm'])
                ->name('quote/quoteToInvoiceConfirm'),
        new Route('/quote/quoteToQuoteConfirm', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'quoteToQuoteConfirm'])
                ->name('quote/quoteToQuoteConfirm'),
        new Route('/quote/modalChangeClient', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'modalChangeClient'])
                ->name('quote/modalChangeClient'),
        new Route('/quote/edit/{id}', [Method::GET, Method::POST])
                ->name('quote/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'edit']),
        new Route('/quote/test', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'test'])
                ->name('quote/test'),
        new Route('/quote/save', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'save'])
                ->name('quote/save'),
        new Route('/quote/delete/{id}', [Method::GET, Method::POST])
                ->name('quote/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'delete']),
        new Route('/quote/generateQuotePdf/{url_key}', [Method::GET, Method::POST])
                ->name('quote/generateQuotePdf')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'generateQuotePdf']),
    ), // invoice
];
