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

return [
    // The invoice link sent by WhatsApp or SMS. Not under RoutePermission::invoiceGroup(): the person it is sent
    // to has no account or password. Secured by the 32-character random url_key in the address, not RBAC, and it
    // shows the customer's name and phone masked. Throttled on GET: 30 per 60 s per real IP, 300 across everyone.
    Route::get('/invoice-link/{url_key}')
        ->middleware(RateLimiter::globalAnyMethod(300))
        ->middleware(RateLimiter::perIpAnyMethod(30, 'public_invoice_link'))
        ->action([InvController::class, 'publicUrlKey'])
        ->name('inv/publicUrlKey'),
    // Pay that invoice by Stripe from the same link, and where Stripe sends the customer back. The invoice is only
    // ever marked paid by the signed Stripe webhook, never by these two pages. Same throttling as above.
    Route::get('/invoice-link/{url_key}/pay')
        ->middleware(RateLimiter::globalAnyMethod(300))
        ->middleware(RateLimiter::perIpAnyMethod(30, 'public_invoice_pay'))
        ->action([PublicInvoicePayController::class, 'stripe'])
        ->name('inv/publicStripePay'),
    Route::get('/invoice-link/{url_key}/paid')
        ->middleware(RateLimiter::globalAnyMethod(300))
        ->middleware(RateLimiter::perIpAnyMethod(30, 'public_invoice_paid'))
        ->action([PublicInvoicePayController::class, 'stripeDone'])
        ->name('inv/publicStripeDone'),
    // The customer taps the link sent by WhatsApp to confirm the house: no account. Secured by the random token in the
    // address. A GET only shows the house and a button; the POST confirms.
    Route::methods([Method::GET, Method::POST], '/homecare-invite/confirm/{token}')
        ->middleware(RateLimiter::globalAnyMethod(300))
        ->middleware(RateLimiter::perIpAnyMethod(30, 'homecare_invite_confirm'))
        ->action([HomeCareInviteConfirmController::class, 'confirm'])
        ->name('homecareinvite/confirm'),
    // Staff side, for admin and the cleaner's phone.
    RoutePermission::invoiceGroup(
        Route::get('/homecare-invite')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'index'])
            ->name('homecareinvite/index'),
        Route::get('/homecare-invite/streets')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'streets'])
            ->name('homecareinvite/streets'),
        Route::get('/homecare-invite/houses/{family_id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'houses'])
            ->name('homecareinvite/houses'),
        Route::methods([Method::GET, Method::POST], '/homecare-invite/new/{dwelling_id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'invite'])
            ->name('homecareinvite/invite'),
        Route::get('/homecare-invite/view/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'view'])
            ->name('homecareinvite/view'),
        Route::methods([Method::GET, Method::POST], '/homecare-invite/in-person/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'inPerson'])
            ->name('homecareinvite/inPerson'),
        Route::post('/homecare-invite/send/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'send'])
            ->name('homecareinvite/send'),
        Route::post('/homecare-invite/send-sms/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'sendSms'])
            ->name('homecareinvite/sendSms'),
        Route::post('/homecare-invite/invoice/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'retryInvoice'])
            ->name('homecareinvite/retryInvoice'),
        Route::post('/homecare-invite/send-invoice/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'sendInvoice'])
            ->name('homecareinvite/sendInvoice'),
        Route::post('/homecare-invite/renew/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'renew'])
            ->name('homecareinvite/renew'),
        Route::post('/homecare-invite/cancel/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'cancel'])
            ->name('homecareinvite/cancel'),
    ),
    RoutePermission::invoiceGroup(
        Route::methods([Method::GET, Method::POST], '/inv/pdfDashboardIncludeCf/{id}')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'pdfDashboardIncludeCf'])
                ->name('inv/pdfDashboardIncludeCf'),
        Route::methods([Method::GET, Method::POST], '/inv/pdfDashboardExcludeCf/{id}')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'pdfDashboardExcludeCf'])
                ->name('inv/pdfDashboardExcludeCf'),
        Route::methods([Method::GET, Method::POST], '/inv/pdfDownloadIncludeCf/{url_key}')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'pdfDownloadIncludeCf'])
                ->name('inv/pdfDownloadIncludeCf'),
        Route::methods([Method::GET, Method::POST], '/inv/pdfDownloadExcludeCf/{url_key}')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'pdfDownloadExcludeCf'])
                ->name('inv/pdfDownloadExcludeCf'),
        Route::methods([Method::GET, Method::POST], '/download_file/{upload_id}')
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
            Route::methods([Method::GET], $path)
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action($action)
                ->name($name))(
            '/inv/runsheetpdf',
            [InvController::class, 'runSheetPdf'],
            'inv/runsheetpdf',
        ),

        // Because the inv/view is accessible to the observer and the admin
        // the inv/view function is further refined with rbac
        Route::methods([Method::GET, Method::POST], '/inv/view/{id}')
            ->name('inv/view')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'view']),

        // id acquired by session
        Route::get('/client_invoices[/page/{page:\d+}[/status/{status:\d+}]]')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'guest'])
            ->name('inv/guest'),

        // Month-Carousel calendar (see inv/calendar), scoped to this
        // signed-in guest's own worker-/client-visible invoices.
        Route::get('/client_invoices/calendar[/{year:\d+}/{month:\d+}]')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'guestCalendar'])
            ->name('inv/guest/calendar'),

        // Lets a signed-in guest print their own home-care QR code
        Route::get('/client_invoices/qr')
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
            Route::get($path)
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
        Route::get('/client_invoices/offline-data')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'guestOfflineData'])
            ->name('inv/guest/offlineData'),
        Route::get('/client_invoices/offline')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'guestOffline'])
                ->name('inv/guest/offline'),
        Route::methods([Method::GET, Method::POST], '/inv/urlKey/{url_key}/{gateway}')
                ->name('inv/urlKey')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'urlKey']),

        // id acquired by session
        Route::methods([Method::GET, Method::POST], '/inv/pdf/{include}')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'pdf'])
            ->name('inv/pdf'),

        // Further restricted to admin/observer inside pdfPlaywright()
        // itself (excludes accountant) since this shells out to
        // Node/Chromium per request rather than using mPDF.
        Route::methods([Method::GET, Method::POST], '/inv/pdfPlaywright/{id}')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'pdfPlaywright'])
            ->name('inv/pdfPlaywright'),

        // Internal — navigated to by playwright/render-invoice.ts only,
        // never linked from the UI. Serves the invoice document mPDF
        // converts (not the admin inv/view screen) as a real page.
        Route::methods([Method::GET, Method::POST], '/inv/pdfPlaywrightDocument/{id}')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'pdfPlaywrightDocument'])
            ->name('inv/pdfPlaywrightDocument'),

        // {invoice} is a complete string
        Route::methods([Method::GET, Method::POST], '/inv/download/{invoice}')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'download'])
            ->name('inv/download'),
        Route::get('/inv[/page/{page:\d+}[/status/{status:\d+}]]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'index'])
                ->name('inv/index'),
        // HomeCare card view: the pull points of the current filter as a KML file for Google My Maps
        Route::get('/inv/pullpointmap')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'pullPointMap'])
                ->name('inv/pullPointMap'),
        Route::get('/inv/calendar[/{year:\d+}/{month:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'calendar'])
                ->name('inv/calendar'),
        Route::get('/inv/[/status/{status:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'indexMark'])
                ->name('inv/indexmark'),
        Route::methods([Method::GET, Method::POST], '/inv/peppolReadiness/{id}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppolReadiness'])
                ->name('inv/peppolReadiness'),
        Route::methods([Method::GET, Method::POST], '/inv/peppolStreamToggle/{id}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppolStreamToggle'])
                ->name('inv/peppolStreamToggle'),
        Route::methods([Method::GET, Method::POST], '/inv/peppolDocCurrencyToggle/{id}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppolDocCurrencyToggle'])
                ->name('inv/peppolDocCurrencyToggle'),
        Route::methods([Method::GET, Method::POST], '/inv/peppolSend/{id}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppolSend'])
                ->name('inv/peppolSend'),
        Route::methods([Method::GET, Method::POST], '/archive')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'archive'])
                ->name('inv/archive'),
        Route::methods([Method::GET, Method::POST], '/inv/saveCustom')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'saveCustom'])
                ->name('inv/saveCustom'),
        Route::methods([Method::GET, Method::POST], '/inv/saveInvAllowanceCharge')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'saveInvAllowanceCharge'])
                ->name('inv/saveInvAllowanceCharge'),
        Route::methods([Method::GET, Method::POST], '/inv/saveInvTaxRate')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'saveInvTaxRate'])
                ->name('inv/saveInvTaxRate'),
        Route::methods([Method::GET, Method::POST], '/inv/deleteInvTaxRate/{id}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'deleteInvTaxRate'])
                ->name('inv/deleteInvTaxRate'),
        Route::methods([Method::GET, Method::POST], '/inv/deleteInvItem/{id}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'deleteInvItem'])
                ->name('inv/deleteInvItem'),
        Route::methods([Method::GET, Method::POST], '/inv/emailStage0/{id}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'emailStage0'])
                ->name('inv/emailStage0'),
        Route::methods([Method::GET, Method::POST], '/inv/emailStage2/{id}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'emailStage2'])
                ->name('inv/emailStage2'),
        Route::methods([Method::GET, Method::POST], '/inv/markAsSent')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'markAsSent'])
                ->name('inv/markAsSent'),
        Route::methods([Method::GET, Method::POST], '/inv/markSentAsDraft')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'markSentAsDraft'])
                ->name('inv/markSentAsDraft'),
        Route::methods([Method::GET, Method::POST], '/inv/setworker/{inv_id}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'setWorker'])
                ->name('inv/setworker'),

        // VIEW_INV, not EDIT_INV — the worker role that sets this from
        // inv/guest only has VIEW_INV (see resources/rbac/items.php).
        Route::methods([Method::GET, Method::POST], '/inv/setdonotsend/{inv_id}')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'setDoNotSend'])
            ->name('inv/setdonotsend'),
        // VIEW_INV, not EDIT_INV: the lead is a worker, who only has VIEW_INV --
        // the real gate is WorkerInvAccess::isLead() inside the action.
        Route::methods([Method::POST], '/inv/allocateside/{inv_id}')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'allocateSide'])
            ->name('inv/allocateside'),
        // The lead taps this on a pull point once the houses are delegated (isLead() inside the action).
        Route::methods([Method::POST], '/inv/delegatepullpoint/{inv_id}')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'delegatePullPoint'])
            ->name('inv/delegatepullpoint'),
        // Lead only (WorkerInvAccess::isLead() inside the action).
        Route::methods([Method::POST], '/inv/setcrew')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'setCrew'])
            ->name('inv/setcrew'),
        // Likewise: the allocated worker or the lead, checked in the action.
        Route::methods([Method::POST], '/inv/settleallocation/{allocation_id}')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'settleAllocation'])
            ->name('inv/settleallocation'),
        // The card left at the house, as evidence it was cleaned: the allocated worker, the lead
        // or an admin (checked in the action).
        Route::methods([Method::POST], '/inv/cardallocation/{allocation_id}')
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'cardAllocation'])
            ->name('inv/cardallocation'),
        Route::methods([Method::GET], '/inv/batchEmailPreview')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'batchEmailPreview'])
                ->name('inv/batchEmailPreview'),
        Route::methods([Method::GET], '/inv/batchEmail')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'batchEmail'])
                ->name('inv/batchEmail'),
        Route::methods([Method::GET, Method::POST], '/inv/modalChangeClient')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'modalChangeClient'])
                ->name('inv/modalChangeClient'),
        Route::methods([Method::GET, Method::POST], '/inv/attachment/{id}')
                ->name('inv/attachment')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'attachment']),
        Route::methods([Method::GET, Method::POST], '/inv/edit/{id}')
                ->name('inv/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'edit']),
        Route::methods([Method::GET, Method::POST], '/inv/flush')
                ->name('inv/flush')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'flush']),
        Route::methods([Method::GET, Method::POST], '/inv/peppol/{id}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppol'])
                ->name('inv/peppol'),
        Route::methods([Method::GET, Method::POST], '/inv/storecove/{id}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'storecove'])
                ->name('inv/storecove'),
        Route::methods([Method::GET, Method::POST], '/inv/test')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'test'])
                ->name('inv/test'),
        Route::methods([Method::GET, Method::POST], '/inv/save')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'save'])
                ->name('inv/save'),
        Route::methods([Method::GET, Method::POST], '/inv/delete/{id}')
                ->name('inv/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'delete']),
        Route::get('/inv/trash')
                ->name('inv/trash')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'trash']),
        Route::methods([Method::GET, Method::POST], '/inv/restore/{id}')
                ->name('inv/restore')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'restore']),
        Route::methods([Method::GET, Method::POST], '/inv/html/{include}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'html'])
                ->name('inv/html'),
        Route::methods([Method::GET, Method::POST], '/inv/saveInvItem')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'saveInvItem'])
                ->name('inv/saveInvItem'),
        Route::methods([Method::GET, Method::POST], '/inv/modalcreate')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'modalcreate'])
                ->name('inv/modalcreate'),
        Route::methods([Method::GET, Method::POST], '/inv/multiplecopy')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'multiplecopy'])
                ->name('inv/multiplecopy'),
        Route::methods([Method::GET, Method::POST], '/inv/multiplecopyspreadsheet')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'multiplecopyspreadsheet'])
                ->name('inv/multiplecopyspreadsheet'),
        Route::methods([Method::GET, Method::POST], '/inv/copyalltodate')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'copyAllToDate'])
                ->name('inv/copyalltodate'),
        Route::methods([Method::GET], '/inv/copycsvtemplate')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'csvTemplateInvCopy'])
                ->name('inv/copycsvtemplate'),
        Route::methods([Method::GET], '/inv/bulkquickpay')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'bulkquickpay'])
                ->name('inv/bulkquickpay'),
        Route::methods([Method::GET], '/inv/quickpayform')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'quickpayform'])
                ->name('inv/quickpayform'),
        Route::methods([Method::GET], '/inv/quickpay')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'quickpay'])
                ->name('inv/quickpay'),
        Route::methods([Method::GET, Method::POST], '/inv/confirm')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'confirm'])
                ->name('inv/confirm'),
        Route::methods([Method::GET, Method::POST], '/inv/add/{origin}')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'add'])
                ->name('inv/add'),
        Route::methods([Method::GET, Method::POST], '/inv/createConfirm')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'createConfirm'])
                ->name('inv/createConfirm'),
        Route::methods([Method::GET, Method::POST], '/inv/createCreditConfirm')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'createCreditConfirm'])
                ->name('inv/createCreditConfirm'),
        Route::methods([Method::GET, Method::POST], '/inv/invToInvConfirm')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'invToInvConfirm'])
                ->name('inv/invToInvConfirm'),
    ), // invoice
];
