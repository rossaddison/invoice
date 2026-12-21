<?php

declare(strict_types=1);

namespace App\Invoice\Setting;

use App\Infrastructure\Persistence\Setting\Setting;
use App\Invoice\InvItem\InvItemRepository;
use Yiisoft\Translator\TranslatorInterface;

/**
 * VAT and non-VAT documents must not share a database (see the VAT warning
 * on the settings page): VAT registration drops document taxes and flags
 * some invoice items with belongs_to_vat_invoice.
 *
 * Once a VAT document exists, no document can be added without VAT
 * registration. A database that never held a VAT document is not affected,
 * so it can still move to VAT registration.
 *
 * Every new quote, sales order and invoice is saved through a service that
 * asks this guard first, and tells it just before the save. The first VAT document
 * saved leaves a setting behind; databases that held VAT invoices before
 * that setting existed are recognised by their flagged invoice items.
 */
final readonly class VatModeGuard
{
    public const string VAT_SETTING = 'enable_vat_registration';

    public const string CREATED_SETTING = 'vat_document_created';

    public function __construct(
        private SettingRepository $settings,
        private InvItemRepository $items,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * Ask before a new document is saved.
     *
     * @throws VatDocumentExistsException
     */
    public function assertNewDocumentAllowed(): void
    {
        if (!$this->withoutVatRegistration()) {
            return;
        }
        if ($this->vatDocumentExists()) {
            throw new VatDocumentExistsException(
                $this->translator->translate('vat.document.exists.no.non.vat'),
            );
        }
    }

    /**
     * Tell it as a new document is saved, just before the save: from now on
     * this database holds a VAT document, if it was made under VAT
     * registration.
     */
    public function recordNewDocument(): void
    {
        if ($this->withoutVatRegistration() || $this->markerSet()) {
            return;
        }
        $setting = $this->settings->withKey(self::CREATED_SETTING)
            ?? new Setting(setting_key: self::CREATED_SETTING);
        $setting->setSettingValue('1');
        $this->settings->save($setting);
        $this->settings->setSetting(self::CREATED_SETTING, '1');
    }

    /**
     * Only an explicit '0' is without VAT registration, as NumberHelper has
     * it: a setting that is not set counts as VAT registered there (no
     * document taxes), so a document saved then is a VAT document here too.
     */
    private function withoutVatRegistration(): bool
    {
        return $this->settings->getSetting(self::VAT_SETTING) === '0';
    }

    private function markerSet(): bool
    {
        return $this->settings->getSetting(self::CREATED_SETTING) === '1';
    }

    private function vatDocumentExists(): bool
    {
        return $this->markerSet() || $this->items->repoVatItemExists();
    }
}
