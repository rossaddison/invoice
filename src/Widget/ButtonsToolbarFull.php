<?php

declare(strict_types=1);

namespace App\Widget;

use App\Infrastructure\Persistence\Inv\Inv;
use App\Invoice\InvAmount\InvAmountRepository;
use App\Invoice\Setting\SettingRepository;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Span;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * ButtonsToolbarFull widget provides a comprehensive horizontal toolbar
 * with all available invoice actions organized into primary and advanced sections
 */
final readonly class ButtonsToolbarFull
{
    /**
     * @psalm-suppress PossiblyUnusedMethod
     * @param TranslatorInterface $translator
     * @param UrlGeneratorInterface $urlGenerator
     * @param SettingRepository $settingRepository
     */
    public function __construct(
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urlGenerator,
        private SettingRepository $settingRepository,
    ) {
    }

    /**
     * Generate comprehensive invoice actions toolbar with all features
     * @psalm-suppress UnusedParam $paymentView, $isRecurring
     */
    public function render(
        Inv $inv,
        InvAmountRepository $iaR,
        bool $invEdit = true,
        bool $read_only = false,
        string $vat = '0',
        bool $paymentCfExist = false,
        bool $canPlaywrightPdf = false,
    ): string {
        $invId = $inv->reqId();
        $primaryButtons = [];

        // View originating quote (if exists)
        if (($quoteId = $inv->getQuoteId()) > 0) {
            $primaryButtons[] = $this->createButton(
                'view-quote',
                $this->urlGenerator->generate(
                    'quote/view',
                    ['id' => $quoteId]
                ),
                'fa-file-text-o',
                'btn-info',
                $this->translator->translate('view')
                    . ' '
                    . $this->translator->translate('quote'),
            );
        }

        // Core primary actions
        if ($invEdit) {
            $primaryButtons[] = $this->createButton(
                'edit',
                $this->urlGenerator->generate('inv/edit', ['id' => $invId]),
                'fa-edit',
                'btn-primary',
                $this->translator->translate('edit'),
            );
        }

        // PDF Generation
        $pdfTitle = $this->translator->translate('download.pdf');

        $primaryButtons[] = $this->createModalButton(
            'pdf',
            '#inv-to-pdf',
            'bi-file-pdf',
            'btn-success',
            $pdfTitle,
        );

        // Email functionality
        if ($invEdit) {
            $primaryButtons[] = $this->createButton(
                'email',
                $this->urlGenerator->generate(
                    'inv/emailStage0',
                    ['id' => $invId]
                ),
                'fa-envelope',
                'btn-info',
                $this->translator->translate('send.email'),
            );
        }

        // Copy Invoice
        if ($invEdit) {
            $primaryButtons[] = $this->createModalButton(
                'copy',
                '#inv-to-inv',
                'fa-copy',
                'btn-secondary',
                $this->translator->translate('copy.invoice'),
            );
        }

        // Payment Entry
        $invAmount = $iaR->repoInvAmountcount($invId) > 0 ?
            $iaR->repoInvquery($invId) : null;
        if ($invAmount && $invAmount->getBalance() >= 0.00
            && $inv->reqStatusId() !== 1 && $invEdit) {
            $primaryButtons[] = $this->createButton(
                'payment',
                $this->urlGenerator->generate('payment/add'),
                'fa-credit-card',
                'btn-warning',
                $this->translator->translate('enter.payment'),
                [
                    'class' => 'invoice-add-payment',
                    'data-invoice-id' => Html::encode($invId),
                    'data-invoice-balance' =>
                        Html::encode($invAmount->getBalance()),
                    'data-invoice-payment-method' =>
                        Html::encode($inv->getPaymentMethod()),
                    'data-payment-cf-exist' => Html::encode($paymentCfExist),
                ],
            );
        }

        // Credit Invoice Creation
        if (($read_only === true || $inv->reqStatusId() >= 2)
                && $inv->reqStatusId() !== 12
                && $invEdit
                && !(int) $inv->getCreditinvoiceParentId() > 0) {
            $primaryButtons[] = $this->createModalButton(
                'credit',
                '#create-credit-inv',
                'fa-minus',
                'btn-danger',
                $this->translator->translate('create.credit.invoice'),
                ['data-invoice-id' => $invId],
            );
        }

        // Recurring Invoice
        if ($invEdit) {
            $primaryButtons[] = $this->createButton(
                'recurring',
                $this->urlGenerator->generate(
                    'invrecurring/add',
                    ['inv_id' => $invId]
                ),
                'fa-refresh',
                'btn-secondary',
                $this->translator->translate('create.recurring'),
            );
        }

        // Get advanced buttons
        $advancedButtons = $this->getAdvancedButtons(
            $inv,
            $invEdit,
            $vat,
            $canPlaywrightPdf
        );

        return $this->renderFullToolbar($primaryButtons, $advancedButtons, $inv);
    }

    private function getAdvancedButtons(
        Inv $inv,
        bool $invEdit,
        string $vat,
        bool $canPlaywrightPdf,
    ): array {
        $invId = $inv->reqId();
        $buttons = [];

        // Chromium-rendered PDF (Playwright) — better rendering fidelity
        // than mPDF, restricted to admin/observer since it shells out to
        // Node/Chromium per request; see PdfTrait::pdfPlaywright()
        if ($canPlaywrightPdf) {
            $buttons[] = $this->createButton(
                'pdf-playwright',
                $this->urlGenerator->generate('inv/pdfPlaywright', ['id' => $invId]),
                'bi-file-earmark-pdf',
                'btn-outline-success',
                $this->translator->translate('pdf.playwright'),
            );
        }

        // Tax and Allowance/Charge buttons
        if ($invEdit
            && $vat === '0'
            // Only allow adding if the invoice is in draft mode
            && $inv->reqStatusId() === 1) { // LooseEqualityComparison
            $buttons[] = $this->createModalButton(
                'add-tax',
                '#add-inv-tax',
                'bi-plus',
                'btn-outline-secondary',
                $this->translator->translate('add.invoice.tax'),
            );
        }

        if ($invEdit
            // Only allow adding if the invoice is in draft mode
            && $inv->reqStatusId() === 1) { // LooseEqualityComparison
            $buttons[] = $this->createModalButton(
                'allowance-charge',
                '#add-inv-allowance-charge',
                'bi-plus',
                'btn-outline-secondary',
                $this->translator->translate('allowance.or.charge.inv.add'),
            );
        }

        return [
            ...$buttons,
            ...$this->getPeppolButtons($inv, $invEdit),
            ...$this->getPdfPreviewButtons(),
            ...$this->getDeleteButtons($inv, $invEdit),
        ];
    }

    /**
     * PEPPOL action buttons when enabled for this invoice, or a single
     * disabled-indicator button (linking straight to the enable setting)
     * when the feature is off entirely.
     */
    private function getPeppolButtons(Inv $inv, bool $invEdit): array
    {
        $invId = $inv->reqId();
        $buttons = [];

        if ($invEdit && ($inv->getSoId() > 0)
            && $this->settingRepository->getSetting('enable_peppol') === '1') {
            $buttons[] = $this->createWindowButton(
                'peppol',
                $this->urlGenerator->generate('inv/peppol', ['id' => $invId]),
                'fa-window-restore',
                'btn-outline-info',
                $this->translator->translate('peppol'),
            );

            // Delivery location
            // Route: '/del/add/{client_id}[/{origin}/{origin_id}/{action}]')
            // Related logic: src/Service/WebControllerService
            $buttons[] = $this->createButton(
                'delivery-location',
                $this->urlGenerator->generate(
                    'del/add',
                    // Arguments
                    [
                        'client_id' => $inv->reqClientId(),
                    ],
                    // QueryParameters
                    [
                        'origin' => 'inv',
                        'origin_id' => $invId,
                        'action' => 'view',
                    ],
                    // Hash e.g. If the peppol document currency is empty return
                    // cursor to the actual input box
                    // Related logic: e.g. $this->webService->getRedirectResponse(
                    // 'setting/tabIndex',
                    // ARGUMENTS
                    // ['_language' => 'en'],
                    // QUERYPARAMETERS
                    // ['active' => $this->translator->translate(
                    //    'peppol.electronic.invoicing'),
                    // HASH
                    //'settings[peppol_document_currency]']);
                    ''
                ),
                'bi-plus',
                'btn-outline-info',
                $this->translator->translate('delivery.location.add'),
            );

            // PEPPOL toggle
            $peppolStreamToggle = $this->settingRepository->getSetting(
                'peppol_xml_stream'
            ) === '1';
            $buttons[] = $this->createButton(
                'peppol-toggle',
                $this->urlGenerator->generate(
                    'inv/peppolStreamToggle',
                    ['id' => $invId]
                ),
                $peppolStreamToggle ? 'fa-toggle-on' : 'fa-toggle-off',
                'btn-outline-info',
                $this->translator->translate('peppol.stream.toggle'),
            );

            // External validators
            $buttons[] = $this->createWindowButton(
                'ecosio-validator',
                'https://ecosio.com/en/peppol-e-invoice-xml-document-validator/',
                'bi-check-circle',
                'btn-outline-success',
                $this->translator->translate('peppol.ecosio.validator'),
            );

            $buttons[] = $this->createWindowButton(
                'storecove',
                $this->urlGenerator->generate('inv/storecove', ['id' => $invId]),
                'fa-eye',
                'btn-outline-info',
                $this->translator->translate('storecove.invoice.json.encoded'),
            );
        }

        // Peppol disabled indicator — links directly to the enable setting
        if ($this->settingRepository->getSetting('enable_peppol') !== '1') {
            $buttons[] = $this->createButton(
                'peppol-disabled',
                $this->urlGenerator->generate(
                    'setting/tabIndex',
                    [],
                    ['active' => 'peppol'],
                    'settings[enable_peppol]',
                ),
                'bi-reception-0',
                'btn-outline-secondary',
                'Peppol ❌',
            );
        }

        return $buttons;
    }

    /**
     * Modal-PDF toggle (or a link to enable it), the HTML preview modal,
     * and the Chrome PDF Viewer extension install link.
     *
     * Payment gateways were deliberately removed from here — pay-now
     * buttons should only appear in the options dropdown menu, not the
     * toolbar.
     */
    private function getPdfPreviewButtons(): array
    {
        $buttons = [];

        if ($this->settingRepository->getSetting('pdf_stream_inv') === '1') {
            $buttons[] = $this->createModalButton(
                'modal-pdf',
                '#inv-to-modal-pdf',
                'fa-desktop',
                'btn-outline-success',
                $this->translator->translate('pdf.modal') . ' ✅',
            );
        } else {
            $buttons[] = $this->createButton(
                'modal-pdf-settings',
                $this->urlGenerator->generate(
                    'setting/tabIndex',
                    [],
                    ['active' => 'invoices'],
                    'settings[pdf_stream_inv]'
                ),
                'fa-desktop',
                'btn-outline-secondary',
                $this->translator->translate('pdf.modal') . ' ❌',
            );
        }

        $buttons[] = $this->createModalButton(
            'html-preview',
            '#inv-to-html',
            'fa-code',
            'btn-outline-secondary',
            'Html Preview',
        );

        $buttons[] = $this->createWindowButton(
            'chrome-pdf-viewer',
            'https://chromewebstore.google.com/detail/pdf-viewer/oemmndcbldboiebfnladdacbdfmadadm?pli=1',
            'fa-chrome',
            'btn-outline-primary',
            $this->translator->translate('install.pdf.viewer.extension'),
        );

        return $buttons;
    }

    private function getDeleteButtons(Inv $inv, bool $invEdit): array
    {
        if (!$this->canDeleteInvoice($inv, $invEdit)) {
            return [];
        }

        return [
            $this->createModalButton(
                'delete-invoice',
                '#delete-inv',
                'bi-trash',
                'btn-outline-danger',
                $this->translator->translate('delete'),
            ),
            $this->createModalButton(
                'delete-items',
                '#delete-items',
                'bi-trash',
                'btn-outline-danger',
                $this->translator->translate('delete')
                    . ' '
                    . $this->translator->translate('item'),
            ),
        ];
    }

    private function canDeleteInvoice(Inv $inv, bool $invEdit): bool
    {
        return $inv->reqStatusId() === 1
                && $this->settingRepository->getSetting(
                    'enable_invoice_deletion'
                ) === '1'
                && $inv->getIsReadOnly() === false
                && $inv->getSoId() <= 0
                && $invEdit;
    }

    private function createButton(
        string $id,
        string $href,
        string $icon,
        string $btnClass,
        string $title,
        array $attributes = [],
    ): array {
        return [
            'type' => 'link',
            'id' => $id,
            'href' => $href,
            'icon' => $icon,
            'class' => $btnClass,
            'title' => $title,
            'attributes' => $attributes,
        ];
    }

    private function createModalButton(
        string $id,
        string $target,
        string $icon,
        string $btnClass,
        string $title,
        array $attributes = [],
    ): array {
        $attributes['data-bs-toggle'] = 'modal';
        $attributes['data-bs-target'] = $target;
        return [
            'type' => 'modal',
            'id' => $id,
            'href' => $target,
            'icon' => $icon,
            'class' => $btnClass,
            'title' => $title,
            'attributes' => $attributes,
        ];
    }

    private function createWindowButton(
        string $id,
        string $href,
        string $icon,
        string $btnClass,
        string $title,
    ): array {
        return [
            'type' => 'window',
            'id' => $id,
            'href' => $href,
            'icon' => $icon,
            'class' => $btnClass,
            'title' => $title,
        ];
    }

    private function renderFullToolbar(
        array $primaryButtons,
        array $advancedButtons,
        Inv $inv
    ): string {
        $string = Html::openTag('div', [
            'class' => 'invoice-actions-toolbar-full',
            'style' =>
                'margin: 8px 0; padding: 8px 12px; background:'
                . ' linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); '
                . ' border: 1px solid #dee2e6; border-radius: 6px;'
                . ' box-shadow: 0 1px 3px rgba(0,0,0,0.1); display: '
                . ' flex; align-items: center; gap: 12px; flex-wrap: wrap;',
        ]);

        /**
         * @var array $button
         */
        foreach ($primaryButtons as $button) {
            $string .= $this->renderButton($button);
        }

        // Status indicators inline
        $string .= $this->renderInlineStatusIndicators($inv);

        // Divider
        if (!empty($advancedButtons)) {
            $string .= Html::openTag('div', [
                'style' =>
                'height: 20px; width: 1px; background: #dee2e6; margin: 0 4px;',
            ]);
            $string .= Html::closeTag('div');
        }

        /**
         * @var array $button
         */
        foreach ($advancedButtons as $button) {
            $string .= $this->renderButton($button);
        }

        $string .= Html::closeTag('div'); // main toolbar
        return $string;
    }

    private function renderButton(array $button): string
    {
        $link =  new A()
            ->id('toolbar-full-' . (string) $button['id'])
            ->addClass('btn', (string) $button['class'], 'btn-sm')
            ->attribute('title', (string) $button['title'])
            ->content('<i class="bi ' . Html::encode((string) $button['icon'])
                    . '"></i> ' . Html::encode($button['title']));

        // Add additional attributes
        if (isset($button['attributes'])) {
            /**
             * @var string $key
             * @var string $value
             */
            foreach ($button['attributes'] as $key => $value) {
                $link = $link->attribute($key, $value);
            }
        }

        // Handle different button types
        switch ($button['type']) {
            case 'modal':
                $link = $link->href((string) $button['href']);
                break;
            case 'window':
                // A real link that opens in a new tab. It used to be href="#" with an inline
                // onclick="window.open(...)", which the Content-Security-Policy refuses (script-src has no
                // 'unsafe-inline'), so the Peppol, Storecove JSON, Ecosio validator and Chromium PDF buttons did nothing.
                $link = $link->href((string) $button['href'])
                           ->attribute('target', '_blank')
                           ->attribute('rel', 'noopener noreferrer');
                break;
            case 'link':
            default:
                $link = $link->href((string) $button['href']);
                break;
        }

        return $link->encode(false)->render(); // Allow HTML content for icon
    }

    private function renderInlineStatusIndicators(Inv $inv): string
    {
        $string = '';

        if ($inv->getIsReadOnly() === true) {
            $string .=  new Span()
                ->addClass('badge bg-danger')
                ->attribute('style', 'font-size: 0.7rem; padding:'
                    . ' 3px 6px; border-radius: 10px; margin-right: 6px;')
                ->content('🔒 ' . $this->translator->translate('read.only'))
                ->render();
        }

        $statusClass = match ($inv->reqStatusId()) {
            1 => 'bg-secondary',
            2 => 'bg-info',
            3 => 'bg-warning',
            4 => 'bg-success',
            5 => 'bg-danger',
            default => 'bg-light',
        };

        $statusText = match ($inv->reqStatusId()) {
            1 => '📝 ' . $this->translator->translate('draft'),
            2 => '📤 ' . $this->translator->translate('sent'),
            3 => '👁 ' . $this->translator->translate('viewed'),
            4 => '✅ ' . $this->translator->translate('paid'),
            5 => '⚠️ ' . $this->translator->translate('overdue'),
            default => '❓ ' . $this->translator->translate('unknown'),
        };

        $string .=  new Span()
            ->addClass('badge ' . $statusClass)
            ->attribute(
                'style',
                'font-size: 0.7rem; padding: 3px 6px; border-radius: 10px;'
            )
            ->content($statusText)
            ->render();

        return $string;
    }
}
