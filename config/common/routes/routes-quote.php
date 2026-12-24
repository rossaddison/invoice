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
        new Route(
            pattern: '/quote/pdf/{include}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([QuoteController::class, 'pdf'])
                ->name('quote/pdf'),
        // Staff only: it takes the quote id, client and group from the request with no ownership check, and
        // the button that calls it (QuoteToolbar) is shown only to edit.inv. VIEW_INV let any observer
        // create sales orders from any quote.
        new Route(
            pattern: '/quote/quoteToSoConfirm',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'quoteToSoConfirm'])
                ->name('quote/quoteToSoConfirm'),
        new Route(
            pattern: '/quote/view/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('quote/view')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([QuoteController::class, 'view']),

        // The individual must have been give the url on the email sent and also
        // have been assigned the observer role under resources/rbac/items by using
        // assignRole command at command prompt
        new Route(
            pattern: '/quote/urlKey/{url_key}',
            methods: [Method::GET, Method::POST],
        )
            ->name('quote/urlKey')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([QuoteController::class, 'urlKey']),

        // The individual that is sent the quote approves with/without a purchase
        // order number
        new Route(
            pattern: '/quote/approve',
            methods: [Method::GET, Method::POST],
        )
            ->name('quote/approve')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([QuoteController::class, 'approve']),

        // The individual that is sent the quote rejects it.
        new Route(
            pattern: '/quote/reject/{url_key}',
            methods: [Method::GET, Method::POST],
        )
            ->name('quote/reject')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([QuoteController::class, 'reject']),
        new Route(
            pattern: '/quote/add/{origin}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'add'])
                ->name('quote/add'),
        new Route(
            pattern: '/quote/emailStage0/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'emailStage0'])
                ->name('quote/emailStage0'),
        new Route(
            pattern: '/quote/emailStage2/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'emailStage2'])
                ->name('quote/emailStage2'),
        new Get('/quote[/page/{page:\d+}[/status/{status:\d+}]]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'index'])
                ->name('quote/index'),
        new Route(
            pattern: '/quote/saveCustom',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'saveCustom'])
                ->name('quote/saveCustom'),
        new Route(
            pattern: '/quote/saveQuoteTaxRate',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'saveQuoteTaxRate'])
                ->name('quote/saveQuoteTaxRate'),
        new Route(
            pattern: '/quote/changeStatus',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'changeStatus'])
                ->name('quote/changeStatus'),
        new Route(
            pattern: '/quote/deleteQuoteTaxRate/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'deleteQuoteTaxRate'])
                ->name('quote/deleteQuoteTaxRate'),
        new Route(
            pattern: '/quote/deleteQuoteItem/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'deleteQuoteItem'])
                ->name('quote/deleteQuoteItem'),
        new Route(
            pattern: '/quote/pdfDashboardIncludeCf/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([QuoteController::class, 'pdfDashboardIncludeCf'])
                ->name('quote/pdfDashboardIncludeCf'),
        new Route(
            pattern: '/quote/pdfDashboardExcludeCf/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([QuoteController::class, 'pdfDashboardExcludeCf'])
                ->name('quote/pdfDashboardExcludeCf'),
        new Route(
            pattern: '/quote/modalcreate',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'modalcreate'])
                ->name('quote/modalcreate'),
        new Route(
            pattern: '/quote/confirm',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'confirm'])
                ->name('quote/confirm'),
        new Route(
            pattern: '/quote/createConfirm',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'createConfirm'])
                ->name('quote/createConfirm'),
        new Route(
            pattern: '/quote/quoteToInvoiceConfirm',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'quoteToInvoiceConfirm'])
                ->name('quote/quoteToInvoiceConfirm'),
        new Route(
            pattern: '/quote/quoteToQuoteConfirm',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'quoteToQuoteConfirm'])
                ->name('quote/quoteToQuoteConfirm'),
        new Route(
            pattern: '/quote/modalChangeClient',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'modalChangeClient'])
                ->name('quote/modalChangeClient'),
        new Route(
            pattern: '/quote/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('quote/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'edit']),
        new Route(
            pattern: '/quote/test',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'test'])
                ->name('quote/test'),
        new Route(
            pattern: '/quote/save',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'save'])
                ->name('quote/save'),
        new Route(
            pattern: '/quote/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('quote/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'delete']),
        new Route(
            pattern: '/quote/generateQuotePdf/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->name('quote/generateQuotePdf')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([QuoteController::class, 'generateQuotePdf']),
    ), // invoice
];
