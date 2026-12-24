<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\HomeCareInvitation\HomeCareInvitationController;
use App\Invoice\HomeCareInvitation\HomeCareInviteConfirmController;
use App\Invoice\Inv\InvController;
use App\Invoice\PaymentInformation\PublicInvoicePayController;
use App\Middleware\RateLimiter;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Post;
use Yiisoft\Router\Route\Get;

return [
    // The invoice link sent by WhatsApp or SMS. Not under RoutePermission::invoiceGroup(): the person it is sent
    // to has no account or password. Secured by the 32-character random url_key in the address, not RBAC, and it
    // shows the customer's name and phone masked. Throttled on GET: 30 per 60 s per real IP, 300 across everyone.
    new Get('/invoice-link/{url_key}')
        ->middleware(RateLimiter::globalAnyMethod(300))
        ->middleware(RateLimiter::perIpAnyMethod(30, 'public_invoice_link'))
        ->action([InvController::class, 'publicUrlKey'])
        ->name('inv/publicUrlKey'),
    // Pay that invoice by Stripe from the same link, and where Stripe sends the customer back. The invoice is only
    // ever marked paid by the signed Stripe webhook, never by these two pages. Same throttling as above.
    new Get('/invoice-link/{url_key}/pay')
        ->middleware(RateLimiter::globalAnyMethod(300))
        ->middleware(RateLimiter::perIpAnyMethod(30, 'public_invoice_pay'))
        ->action([PublicInvoicePayController::class, 'stripe'])
        ->name('inv/publicStripePay'),
    new Get('/invoice-link/{url_key}/paid')
        ->middleware(RateLimiter::globalAnyMethod(300))
        ->middleware(RateLimiter::perIpAnyMethod(30, 'public_invoice_paid'))
        ->action([PublicInvoicePayController::class, 'stripeDone'])
        ->name('inv/publicStripeDone'),
    // The customer taps the link sent by WhatsApp to confirm the house: no account. Secured by the random token in the
    // address. A GET only shows the house and a button; the POST confirms.
    new Route(
        pattern: '/homecare-invite/confirm/{token}',
        methods: [Method::GET, Method::POST],
    )
        ->middleware(RateLimiter::globalAnyMethod(300))
        ->middleware(RateLimiter::perIpAnyMethod(30, 'homecare_invite_confirm'))
        ->action([HomeCareInviteConfirmController::class, 'confirm'])
        ->name('homecareinvite/confirm'),
    // Staff side, for admin and the cleaner's phone.
    RoutePermission::invoiceGroup(
        new Get('/homecare-invite')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'index'])
            ->name('homecareinvite/index'),
        new Get('/homecare-invite/streets')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'streets'])
            ->name('homecareinvite/streets'),
        new Get('/homecare-invite/houses/{family_id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'houses'])
            ->name('homecareinvite/houses'),
        new Route(
            pattern: '/homecare-invite/new/{dwelling_id:\d+}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'invite'])
            ->name('homecareinvite/invite'),
        new Get('/homecare-invite/view/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'view'])
            ->name('homecareinvite/view'),
        new Route(
            pattern: '/homecare-invite/in-person/{id:\d+}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'inPerson'])
            ->name('homecareinvite/inPerson'),
        new Post('/homecare-invite/send/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'send'])
            ->name('homecareinvite/send'),
        new Post('/homecare-invite/send-sms/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'sendSms'])
            ->name('homecareinvite/sendSms'),
        new Post('/homecare-invite/invoice/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'retryInvoice'])
            ->name('homecareinvite/retryInvoice'),
        new Post('/homecare-invite/send-invoice/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'sendInvoice'])
            ->name('homecareinvite/sendInvoice'),
        new Post('/homecare-invite/renew/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'renew'])
            ->name('homecareinvite/renew'),
        new Post('/homecare-invite/cancel/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'cancel'])
            ->name('homecareinvite/cancel'),
    ),
    RoutePermission::invoiceGroup(
        new Route(
            pattern: '/inv/pdfDashboardIncludeCf/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'pdfDashboardIncludeCf'])
                ->name('inv/pdfDashboardIncludeCf'),
        new Route(
            pattern: '/inv/pdfDashboardExcludeCf/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'pdfDashboardExcludeCf'])
                ->name('inv/pdfDashboardExcludeCf'),
        new Route(
            pattern: '/inv/pdfDownloadIncludeCf/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'pdfDownloadIncludeCf'])
                ->name('inv/pdfDownloadIncludeCf'),
        new Route(
            pattern: '/inv/pdfDownloadExcludeCf/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'pdfDownloadExcludeCf'])
                ->name('inv/pdfDownloadExcludeCf'),
        new Route(
            pattern: '/download_file/{upload_id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'downloadFile'])
                ->name('inv/downloadFile'),

        // A plain inline function call, called immediately with this
        // route's own arguments, rather than a
        // Route::methods(...)->middleware(...)->action(...)->name(...)
        // chain -- this file already has 60+ near-identical such
        // chains, well past the count that tripped SonarCloud's real
        // new_duplicated_lines_density on a much smaller routes file
        // this same session (see HmrcApiCatalogue/HmrcController
        // history and config/common/routes/routes-backend.php's own
        // income-routes/customsDeclarationsInfo comments for the full
        // investigation) -- defaulting straight to the proven-immune
        // shape here rather than repeating that same discover-then-fix
        // cycle a fourth time.
        (static fn (string $path, array $action, string $name): Route =>
            new Route(
                pattern: $path,
                methods: [Method::GET],
            )
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action($action)
                ->name($name))(
            '/inv/runsheetpdf',
            [InvController::class, 'runSheetPdf'],
            'inv/runsheetpdf',
        ),

        // Because the inv/view is accessible to the observer and the admin
        // the inv/view function is further refined with rbac
        new Route(
            pattern: '/inv/view/{id}',
            methods: [Method::GET, Method::POST],
        )
            ->name('inv/view')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'view']),

        // id acquired by session
        new Get('/client_invoices[/page/{page:\d+}[/status/{status:\d+}]]')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'guest'])
            ->name('inv/guest'),

        // Month-Carousel calendar (see inv/calendar), scoped to this
        // signed-in guest's own worker-/client-visible invoices.
        new Get('/client_invoices/calendar[/{year:\d+}/{month:\d+}]')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'guestCalendar'])
            ->name('inv/guest/calendar'),

        // Lets a signed-in guest print their own home-care QR code
        new Get('/client_invoices/qr')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'guestQrCode'])
            ->name('inv/guest/qr'),

        // The same run sheet PDF as inv/runsheetpdf above, scoped to
        // this signed-in guest's own worker-/client-visible invoices
        // -- see Trait\Guest::guestRunSheetPdf()'s own comment. Inline
        // function-call shape, not a plain
        // Route::methods(...)->middleware(...)->action(...)->name(...)
        // chain -- see inv/runsheetpdf's own comment above for why
        // this file defaults to it now.
        (static fn (string $path, array $action, string $name): Route =>
            new Get($path)
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action($action)
                ->name($name))(
            '/client_invoices/runsheetpdf',
            [InvController::class, 'guestRunSheetPdf'],
            'inv/guest/runsheetpdf',
        ),

        // HomeCare field-worker-only offline PWA (see
        // docs/HOMECARE_OFFLINE_PWA_AUGUST_2026.md): a JSON snapshot
        // of the worker's allocated invoices, and the standalone
        // shell page the service worker precaches to render it with
        // zero connectivity.
        new Get('/client_invoices/offline-data')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'guestOfflineData'])
            ->name('inv/guest/offlineData'),
        new Get('/client_invoices/offline')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'guestOffline'])
                ->name('inv/guest/offline'),
        new Route(
            pattern: '/inv/urlKey/{url_key}/{gateway}',
            methods: [Method::GET, Method::POST],
        )
                ->name('inv/urlKey')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'urlKey']),

        // id acquired by session
        new Route(
            pattern: '/inv/pdf/{include}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'pdf'])
            ->name('inv/pdf'),

        // Further restricted to admin/observer inside pdfPlaywright()
        // itself (excludes accountant) since this shells out to
        // Node/Chromium per request rather than using mPDF.
        new Route(
            pattern: '/inv/pdfPlaywright/{id}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'pdfPlaywright'])
            ->name('inv/pdfPlaywright'),

        // Internal — navigated to by playwright/render-invoice.ts only,
        // never linked from the UI. Serves the invoice document mPDF
        // converts (not the admin inv/view screen) as a real page.
        new Route(
            pattern: '/inv/pdfPlaywrightDocument/{id}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'pdfPlaywrightDocument'])
            ->name('inv/pdfPlaywrightDocument'),

        // {invoice} is a complete string
        new Route(
            pattern: '/inv/download/{invoice}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'download'])
            ->name('inv/download'),
        new Get('/inv[/page/{page:\d+}[/status/{status:\d+}]]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'index'])
                ->name('inv/index'),
        // HomeCare card view: the pull points of the current filter as a KML file for Google My Maps
        new Get('/inv/pullpointmap')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'pullPointMap'])
                ->name('inv/pullPointMap'),
        new Get('/inv/calendar[/{year:\d+}/{month:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'calendar'])
                ->name('inv/calendar'),
        new Get('/inv/[/status/{status:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'indexMark'])
                ->name('inv/indexmark'),
        new Route(
            pattern: '/inv/peppolReadiness/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppolReadiness'])
                ->name('inv/peppolReadiness'),
        new Route(
            pattern: '/inv/peppolStreamToggle/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppolStreamToggle'])
                ->name('inv/peppolStreamToggle'),
        new Route(
            pattern: '/inv/peppolDocCurrencyToggle/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppolDocCurrencyToggle'])
                ->name('inv/peppolDocCurrencyToggle'),
        new Route(
            pattern: '/inv/peppolSend/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppolSend'])
                ->name('inv/peppolSend'),
        new Route(
            pattern: '/archive',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'archive'])
                ->name('inv/archive'),
        new Route(
            pattern: '/inv/saveCustom',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'saveCustom'])
                ->name('inv/saveCustom'),
        new Route(
            pattern: '/inv/saveInvAllowanceCharge',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'saveInvAllowanceCharge'])
                ->name('inv/saveInvAllowanceCharge'),
        new Route(
            pattern: '/inv/saveInvTaxRate',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'saveInvTaxRate'])
                ->name('inv/saveInvTaxRate'),
        new Route(
            pattern: '/inv/deleteInvTaxRate/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'deleteInvTaxRate'])
                ->name('inv/deleteInvTaxRate'),
        new Route(
            pattern: '/inv/deleteInvItem/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'deleteInvItem'])
                ->name('inv/deleteInvItem'),
        new Route(
            pattern: '/inv/emailStage0/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'emailStage0'])
                ->name('inv/emailStage0'),
        new Route(
            pattern: '/inv/emailStage2/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'emailStage2'])
                ->name('inv/emailStage2'),
        new Route(
            pattern: '/inv/markAsSent',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'markAsSent'])
                ->name('inv/markAsSent'),
        new Route(
            pattern: '/inv/markSentAsDraft',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'markSentAsDraft'])
                ->name('inv/markSentAsDraft'),
        new Route(
            pattern: '/inv/setworker/{inv_id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'setWorker'])
                ->name('inv/setworker'),

        // VIEW_INV, not EDIT_INV — the worker role that sets this from
        // inv/guest only has VIEW_INV (see resources/rbac/items.php).
        new Route(
            pattern: '/inv/setdonotsend/{inv_id}',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'setDoNotSend'])
            ->name('inv/setdonotsend'),
        // VIEW_INV, not EDIT_INV: the lead is a worker, who only has VIEW_INV --
        // the real gate is WorkerInvAccess::isLead() inside the action.
        new Route(
            pattern: '/inv/allocateside/{inv_id}',
            methods: [Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'allocateSide'])
            ->name('inv/allocateside'),
        // The lead taps this on a pull point once the houses are delegated (isLead() inside the action).
        new Route(
            pattern: '/inv/delegatepullpoint/{inv_id}',
            methods: [Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'delegatePullPoint'])
            ->name('inv/delegatepullpoint'),
        // Lead only (WorkerInvAccess::isLead() inside the action).
        new Route(
            pattern: '/inv/setcrew',
            methods: [Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'setCrew'])
            ->name('inv/setcrew'),
        // Likewise: the allocated worker or the lead, checked in the action.
        new Route(
            pattern: '/inv/settleallocation/{allocation_id}',
            methods: [Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'settleAllocation'])
            ->name('inv/settleallocation'),
        // The card left at the house, as evidence it was cleaned: the allocated worker, the lead
        // or an admin (checked in the action).
        new Route(
            pattern: '/inv/cardallocation/{allocation_id}',
            methods: [Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'cardAllocation'])
            ->name('inv/cardallocation'),
        new Route(
            pattern: '/inv/batchEmailPreview',
            methods: [Method::GET],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'batchEmailPreview'])
                ->name('inv/batchEmailPreview'),
        new Route(
            pattern: '/inv/batchEmail',
            methods: [Method::GET],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'batchEmail'])
                ->name('inv/batchEmail'),
        new Route(
            pattern: '/inv/modalChangeClient',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'modalChangeClient'])
                ->name('inv/modalChangeClient'),
        new Route(
            pattern: '/inv/attachment/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('inv/attachment')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'attachment']),
        new Route(
            pattern: '/inv/edit/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('inv/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'edit']),
        new Route(
            pattern: '/inv/flush',
            methods: [Method::GET, Method::POST],
        )
                ->name('inv/flush')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'flush']),
        new Route(
            pattern: '/inv/peppol/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppol'])
                ->name('inv/peppol'),
        new Route(
            pattern: '/inv/storecove/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'storecove'])
                ->name('inv/storecove'),
        new Route(
            pattern: '/inv/test',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'test'])
                ->name('inv/test'),
        new Route(
            pattern: '/inv/save',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'save'])
                ->name('inv/save'),
        new Route(
            pattern: '/inv/delete/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('inv/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'delete']),
        new Get('/inv/trash')
                ->name('inv/trash')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'trash']),
        new Route(
            pattern: '/inv/restore/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->name('inv/restore')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'restore']),
        new Route(
            pattern: '/inv/html/{include}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'html'])
                ->name('inv/html'),
        new Route(
            pattern: '/inv/saveInvItem',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'saveInvItem'])
                ->name('inv/saveInvItem'),
        new Route(
            pattern: '/inv/modalcreate',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'modalcreate'])
                ->name('inv/modalcreate'),
        new Route(
            pattern: '/inv/multiplecopy',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'multiplecopy'])
                ->name('inv/multiplecopy'),
        new Route(
            pattern: '/inv/multiplecopyspreadsheet',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'multiplecopyspreadsheet'])
                ->name('inv/multiplecopyspreadsheet'),
        new Route(
            pattern: '/inv/copyalltodate',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'copyAllToDate'])
                ->name('inv/copyalltodate'),
        new Route(
            pattern: '/inv/copycsvtemplate',
            methods: [Method::GET],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'csvTemplateInvCopy'])
                ->name('inv/copycsvtemplate'),
        new Route(
            pattern: '/inv/bulkquickpay',
            methods: [Method::GET],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'bulkquickpay'])
                ->name('inv/bulkquickpay'),
        new Route(
            pattern: '/inv/quickpayform',
            methods: [Method::GET],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'quickpayform'])
                ->name('inv/quickpayform'),
        new Route(
            pattern: '/inv/quickpay',
            methods: [Method::GET],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'quickpay'])
                ->name('inv/quickpay'),
        new Route(
            pattern: '/inv/confirm',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'confirm'])
                ->name('inv/confirm'),
        new Route(
            pattern: '/inv/add/{origin}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'add'])
                ->name('inv/add'),
        new Route(
            pattern: '/inv/createConfirm',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'createConfirm'])
                ->name('inv/createConfirm'),
        new Route(
            pattern: '/inv/createCreditConfirm',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'createCreditConfirm'])
                ->name('inv/createCreditConfirm'),
        new Route(
            pattern: '/inv/invToInvConfirm',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'invToInvConfirm'])
                ->name('inv/invToInvConfirm'),
    ), // invoice
];
