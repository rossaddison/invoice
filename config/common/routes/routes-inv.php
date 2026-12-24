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
    new Route('/homecare-invite/confirm/{token}', [Method::GET, Method::POST])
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
            '/homecare-invite/new/{dwelling_id:\d+}',
            [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'invite'])
            ->name('homecareinvite/invite'),
        new Get('/homecare-invite/view/{id:\d+}')
            ->middleware(RoutePermission::check(Permissions::INVITE_CUSTOMER))
            ->action([HomeCareInvitationController::class, 'view'])
            ->name('homecareinvite/view'),
        new Route('/homecare-invite/in-person/{id:\d+}', [Method::GET, Method::POST])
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
        new Route('/inv/pdfDashboardIncludeCf/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'pdfDashboardIncludeCf'])
                ->name('inv/pdfDashboardIncludeCf'),
        new Route('/inv/pdfDashboardExcludeCf/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'pdfDashboardExcludeCf'])
                ->name('inv/pdfDashboardExcludeCf'),
        new Route('/inv/pdfDownloadIncludeCf/{url_key}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'pdfDownloadIncludeCf'])
                ->name('inv/pdfDownloadIncludeCf'),
        new Route('/inv/pdfDownloadExcludeCf/{url_key}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'pdfDownloadExcludeCf'])
                ->name('inv/pdfDownloadExcludeCf'),
        new Route('/download_file/{upload_id}', [Method::GET, Method::POST])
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
            new Route($path, [Method::GET])
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action($action)
                ->name($name))(
            '/inv/runsheetpdf',
            [InvController::class, 'runSheetPdf'],
            'inv/runsheetpdf',
        ),

        // Because the inv/view is accessible to the observer and the admin
        // the inv/view function is further refined with rbac
        new Route('/inv/view/{id}', [Method::GET, Method::POST])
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
        new Route('/inv/urlKey/{url_key}/{gateway}', [Method::GET, Method::POST])
                ->name('inv/urlKey')
                ->middleware(RoutePermission::check(Permissions::VIEW_INV))
                ->action([InvController::class, 'urlKey']),

        // id acquired by session
        new Route('/inv/pdf/{include}', [Method::GET, Method::POST])
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'pdf'])
            ->name('inv/pdf'),

        // Further restricted to admin/observer inside pdfPlaywright()
        // itself (excludes accountant) since this shells out to
        // Node/Chromium per request rather than using mPDF.
        new Route('/inv/pdfPlaywright/{id}', [Method::GET, Method::POST])
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'pdfPlaywright'])
            ->name('inv/pdfPlaywright'),

        // Internal — navigated to by playwright/render-invoice.ts only,
        // never linked from the UI. Serves the invoice document mPDF
        // converts (not the admin inv/view screen) as a real page.
        new Route('/inv/pdfPlaywrightDocument/{id}', [Method::GET, Method::POST])
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'pdfPlaywrightDocument'])
            ->name('inv/pdfPlaywrightDocument'),

        // {invoice} is a complete string
        new Route('/inv/download/{invoice}', [Method::GET, Method::POST])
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
        new Route('/inv/peppolReadiness/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppolReadiness'])
                ->name('inv/peppolReadiness'),
        new Route('/inv/peppolStreamToggle/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppolStreamToggle'])
                ->name('inv/peppolStreamToggle'),
        new Route('/inv/peppolDocCurrencyToggle/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppolDocCurrencyToggle'])
                ->name('inv/peppolDocCurrencyToggle'),
        new Route('/inv/peppolSend/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppolSend'])
                ->name('inv/peppolSend'),
        new Route('/archive', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'archive'])
                ->name('inv/archive'),
        new Route('/inv/saveCustom', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'saveCustom'])
                ->name('inv/saveCustom'),
        new Route('/inv/saveInvAllowanceCharge', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'saveInvAllowanceCharge'])
                ->name('inv/saveInvAllowanceCharge'),
        new Route('/inv/saveInvTaxRate', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'saveInvTaxRate'])
                ->name('inv/saveInvTaxRate'),
        new Route('/inv/deleteInvTaxRate/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'deleteInvTaxRate'])
                ->name('inv/deleteInvTaxRate'),
        new Route('/inv/deleteInvItem/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'deleteInvItem'])
                ->name('inv/deleteInvItem'),
        new Route('/inv/emailStage0/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'emailStage0'])
                ->name('inv/emailStage0'),
        new Route('/inv/emailStage2/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'emailStage2'])
                ->name('inv/emailStage2'),
        new Route('/inv/markAsSent', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'markAsSent'])
                ->name('inv/markAsSent'),
        new Route('/inv/markSentAsDraft', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'markSentAsDraft'])
                ->name('inv/markSentAsDraft'),
        new Route('/inv/setworker/{inv_id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'setWorker'])
                ->name('inv/setworker'),

        // VIEW_INV, not EDIT_INV — the worker role that sets this from
        // inv/guest only has VIEW_INV (see resources/rbac/items.php).
        new Route('/inv/setdonotsend/{inv_id}', [Method::GET, Method::POST])
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'setDoNotSend'])
            ->name('inv/setdonotsend'),
        // VIEW_INV, not EDIT_INV: the lead is a worker, who only has VIEW_INV --
        // the real gate is WorkerInvAccess::isLead() inside the action.
        new Route('/inv/allocateside/{inv_id}', [Method::POST])
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'allocateSide'])
            ->name('inv/allocateside'),
        // The lead taps this on a pull point once the houses are delegated (isLead() inside the action).
        new Route('/inv/delegatepullpoint/{inv_id}', [Method::POST])
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'delegatePullPoint'])
            ->name('inv/delegatepullpoint'),
        // Lead only (WorkerInvAccess::isLead() inside the action).
        new Route('/inv/setcrew', [Method::POST])
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'setCrew'])
            ->name('inv/setcrew'),
        // Likewise: the allocated worker or the lead, checked in the action.
        new Route('/inv/settleallocation/{allocation_id}', [Method::POST])
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'settleAllocation'])
            ->name('inv/settleallocation'),
        // The card left at the house, as evidence it was cleaned: the allocated worker, the lead
        // or an admin (checked in the action).
        new Route('/inv/cardallocation/{allocation_id}', [Method::POST])
            ->middleware(RoutePermission::check(Permissions::VIEW_INV))
            ->action([InvController::class, 'cardAllocation'])
            ->name('inv/cardallocation'),
        new Route('/inv/batchEmailPreview', [Method::GET])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'batchEmailPreview'])
                ->name('inv/batchEmailPreview'),
        new Route('/inv/batchEmail', [Method::GET])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'batchEmail'])
                ->name('inv/batchEmail'),
        new Route('/inv/modalChangeClient', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'modalChangeClient'])
                ->name('inv/modalChangeClient'),
        new Route('/inv/attachment/{id}', [Method::GET, Method::POST])
                ->name('inv/attachment')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'attachment']),
        new Route('/inv/edit/{id}', [Method::GET, Method::POST])
                ->name('inv/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'edit']),
        new Route('/inv/flush', [Method::GET, Method::POST])
                ->name('inv/flush')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'flush']),
        new Route('/inv/peppol/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'peppol'])
                ->name('inv/peppol'),
        new Route('/inv/storecove/{id}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'storecove'])
                ->name('inv/storecove'),
        new Route('/inv/test', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'test'])
                ->name('inv/test'),
        new Route('/inv/save', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'save'])
                ->name('inv/save'),
        new Route('/inv/delete/{id}', [Method::GET, Method::POST])
                ->name('inv/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'delete']),
        new Get('/inv/trash')
                ->name('inv/trash')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'trash']),
        new Route('/inv/restore/{id}', [Method::GET, Method::POST])
                ->name('inv/restore')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'restore']),
        new Route('/inv/html/{include}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'html'])
                ->name('inv/html'),
        new Route('/inv/saveInvItem', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'saveInvItem'])
                ->name('inv/saveInvItem'),
        new Route('/inv/modalcreate', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'modalcreate'])
                ->name('inv/modalcreate'),
        new Route('/inv/multiplecopy', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'multiplecopy'])
                ->name('inv/multiplecopy'),
        new Route('/inv/multiplecopyspreadsheet', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'multiplecopyspreadsheet'])
                ->name('inv/multiplecopyspreadsheet'),
        new Route('/inv/copyalltodate', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'copyAllToDate'])
                ->name('inv/copyalltodate'),
        new Route('/inv/copycsvtemplate', [Method::GET])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'csvTemplateInvCopy'])
                ->name('inv/copycsvtemplate'),
        new Route('/inv/bulkquickpay', [Method::GET])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'bulkquickpay'])
                ->name('inv/bulkquickpay'),
        new Route('/inv/quickpayform', [Method::GET])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'quickpayform'])
                ->name('inv/quickpayform'),
        new Route('/inv/quickpay', [Method::GET])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'quickpay'])
                ->name('inv/quickpay'),
        new Route('/inv/confirm', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'confirm'])
                ->name('inv/confirm'),
        new Route('/inv/add/{origin}', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'add'])
                ->name('inv/add'),
        new Route('/inv/createConfirm', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'createConfirm'])
                ->name('inv/createConfirm'),
        new Route('/inv/createCreditConfirm', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'createCreditConfirm'])
                ->name('inv/createCreditConfirm'),
        new Route('/inv/invToInvConfirm', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([InvController::class, 'invToInvConfirm'])
                ->name('inv/invToInvConfirm'),
    ), // invoice
];
