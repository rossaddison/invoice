<?php

declare(strict_types=1);

namespace App\Invoice\Ubl;

// Sabre
use Sabre\Xml\Writer;
use Sabre\Xml\XmlSerializable;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\Helpers\CurrencyHelper;
use DateTime;
use InvalidArgumentException;

class Invoice implements XmlSerializable
{
    // http://www.datypic.com/sc/ubl24/t-ns53_InvoiceType.html
    private ?string $UBLVersionID = '2.4';
    private ?string $customizationID = 'urn:cen.eu:en16931:2017#compliant#urn:'
        . 'fdc:peppol.eu:2017:poacc:billing:3.0';
    protected ?int $invoiceTypeCode = InvoiceTypeCode::INVOICE;
    private string $documentCurrencyCode = 'EUR';

    public function __construct(
        private readonly SettingRepository $sR,
        private readonly ?string $profileID,
        private readonly ?string $id,
        private readonly DateTime $issueDate,
        private readonly ?DateTime $dueDate,
        private readonly ?string $note,
        private readonly ?DateTime $taxPointDate,
        private readonly ?string $accountingCostCode,
        private readonly ?string $buyerReference,
        private readonly ?InvoicePeriod $invoicePeriod,
        private readonly ?OrderReference $orderReference,
        private readonly ?ContractDocumentReference $contractDocumentReference,
        private readonly ?AdditionalDocumentReference $additionalDocumentReference,
        private readonly ?Party $accountingSupplierParty,
        private readonly ?Party $accountingCustomerParty,
        private readonly ?Delivery $delivery,
        private readonly ?PaymentMeans $paymentMeans,
        private readonly ?PaymentTerms $paymentTerms,
        private readonly array $allowanceCharges,
        private readonly array $taxAmounts,
        private readonly array $taxSubTotal,
        private readonly ?LegalMonetaryTotal $legalMonetaryTotal,
        protected array $invoiceLines,
        private readonly ?bool $isCopyIndicator,
        private readonly ?string $supplierAssignedAccountID
    ) {
    }

    /**
     * @return string|null
     */
    public function getUBLVersionID(): ?string
    {
        return $this->UBLVersionID;
    }

    /**
     * Related logic: http://www.schemacentral.com Business Document Standards
     * @param string|null $ublVersionID
     * eg. '2.1', '2.2', '2.3', '2.4'
     * @return Invoice
     */
    public function setUBLVersionID(?string $ublVersionID): self
    {
        $this->UBLVersionID = $ublVersionID;
        return $this;
    }

    /**
     * @return Invoice
     */
    public function setDocumentCurrencyCode(): self
    {
        /**
         * Amounts in the xml document are shown either in the
         * Sender's or the Receiver's currency. Default: Sender's
         */
        $this->documentCurrencyCode =
                $this->sR->getSetting('peppol_document_currency');
        return $this;
    }

    public function getDocumentCurrencyCode(): string
    {
        return $this->documentCurrencyCode;
    }

    /**
     * The validate function that is called during xml writing to validate the
     * data of the object.
     *
     * @throws InvalidArgumentException An error with information about
     * required data that is missing to write the XML
     */
    public function validate(): void
    {
        $mI = 'Missing invoice';
        if ($this->id === null) {
            throw new InvalidArgumentException($mI . ' id');
        }

        if ($this->note === null) {
            throw new InvalidArgumentException($mI . ' note');
        }

        if ($this->invoiceTypeCode === null) {
            throw new InvalidArgumentException($mI . ' invoiceTypeCode');
        }

        if ($this->accountingSupplierParty === null) {
            throw new InvalidArgumentException($mI . ' accountingSupplierParty');
        }

        if ($this->accountingCustomerParty === null) {
            throw new InvalidArgumentException($mI . ' accountingCustomerParty');
        }

        if (empty($this->invoiceLines)) {
            throw new InvalidArgumentException($mI . ' lines');
        }

        if ($this->legalMonetaryTotal === null) {
            throw new InvalidArgumentException($mI . ' LegalMonetaryTotal');
        }
    }

    /**
     * @param Writer $writer
     */
    #[\Override]
    public function xmlSerialize(Writer $writer): void
    {
        $this->validate();
        $this->writeHeaderFields($writer);
        $this->writeReferenceFields($writer);
        $this->writePartyAndPaymentFields($writer);
        $this->writeTaxAndTotals($writer);
    }

    /**
     * Writes mandatory CBC header fields: IDs, dates, type code, currency.
     *
     * [UBL-CR-004] CopyIndicator must not appear — omitted intentionally.
     */
    private function writeHeaderFields(Writer $writer): void
    {
        $writer->write([
            Schema::CBC . 'UBLVersionID'    => $this->UBLVersionID,
            Schema::CBC . 'CustomizationID' => $this->customizationID,
        ]);

        if ($this->profileID !== null) {
            $writer->write([Schema::CBC . 'ProfileID' => $this->profileID]);
        }

        $writer->write([Schema::CBC . 'ID' => $this->id]);

        $writer->write([
            Schema::CBC . 'IssueDate' => $this->issueDate->format('Y-m-d'),
        ]);

        // The UBL sequences differ. Invoice: IssueDate, DueDate,
        // InvoiceTypeCode, Note, TaxPointDate. CreditNote: IssueDate,
        // TaxPointDate, CreditNoteTypeCode, Note, and no DueDate at all.
        if ($this->isCreditNote()) {
            $this->writeTaxPointDate($writer);
            $writer->write([
                Schema::CBC . 'CreditNoteTypeCode' => $this->invoiceTypeCode,
            ]);
            $this->writeNote($writer);
        } else {
            if ($this->dueDate !== null) {
                $writer->write([
                    Schema::CBC . 'DueDate' => $this->dueDate->format('Y-m-d'),
                ]);
            }
            $writer->write([
                Schema::CBC . 'InvoiceTypeCode' => $this->invoiceTypeCode,
            ]);
            $this->writeNote($writer);
            $this->writeTaxPointDate($writer);
        }

        $currencyCode = $this->getDocumentCurrencyCode();
        $writer->write([
            Schema::CBC . 'DocumentCurrencyCode' =>
                // LooseEqualityComparison
                $this->sR->getSetting('peppol_debug_with_emojis') === '1'
                    ? '➡' . $currencyCode . '➡'
                    : $currencyCode,
        ]);
        // The second, supplier currency TaxTotal written with the tax totals
        // is only valid when this says which currency it is (R054).
        /** @var array{supp_tax_cc?: string} $tst */
        $tst = $this->taxAmounts;
        $taxCurrencyCode = $tst['supp_tax_cc'] ?? '';
        if ($taxCurrencyCode !== '' && $taxCurrencyCode !== $currencyCode) {
            $writer->write([
                Schema::CBC . 'TaxCurrencyCode' => $taxCurrencyCode,
            ]);
        }
    }

    protected function isCreditNote(): bool
    {
        return false;
    }

    private function writeNote(Writer $writer): void
    {
        if ($this->note !== null) {
            $writer->write([Schema::CBC . 'Note' => $this->note]);
        }
    }

    private function writeTaxPointDate(Writer $writer): void
    {
        if ($this->taxPointDate !== null) {
            $writer->write([
                Schema::CBC . 'TaxPointDate' =>
                    $this->taxPointDate->format('Y-m-d'),
            ]);
        }
    }

    /**
     * Writes optional reference fields: BuyerReference, InvoicePeriod,
     * OrderReference, ContractDocumentReference, AdditionalDocumentReference.
     *
     * [UBL-CR-010] AccountingCostCode must not appear — omitted intentionally.
     * [UBL-CR-114] AdditionalDocumentReference/DocumentType must not appear.
     */
    private function writeReferenceFields(Writer $writer): void
    {
        if ($this->buyerReference !== null) {
            $writer->write([Schema::CBC . 'BuyerReference' => $this->buyerReference]);
        }

        if ($this->invoicePeriod !== null) {
            $writer->write([Schema::CAC . 'InvoicePeriod' => $this->invoicePeriod]);
        }

        if ($this->orderReference !== null) {
            $writer->write([Schema::CAC . 'OrderReference' => $this->orderReference]);
        }

        if ($this->contractDocumentReference !== null) {
            $writer->write([
                Schema::CAC . 'ContractDocumentReference' => $this->contractDocumentReference,
            ]);
        }

        if ($this->additionalDocumentReference !== null) {
            $writer->write([
                Schema::CAC . 'AdditionalDocumentReference' => $this->additionalDocumentReference,
            ]);
        }
    }

    /**
     * Writes supplier/customer parties, delivery, payment means, payment terms,
     * and allowance charges.
     *
     * [UBL-CR-202] AccountingCustomerParty/SupplierAssignedAccountID must not
     * appear — omitted intentionally.
     */
    private function writePartyAndPaymentFields(Writer $writer): void
    {
        $writer->write([
            Schema::CAC . 'AccountingSupplierParty' => [
                Schema::CAC . 'Party' => $this->accountingSupplierParty,
            ],
            Schema::CAC . 'AccountingCustomerParty' => [
                Schema::CAC . 'Party' => $this->accountingCustomerParty,
            ],
        ]);

        if ($this->delivery !== null) {
            $writer->write([Schema::CAC . 'Delivery' => $this->delivery]);
        }

        if ($this->paymentMeans !== null) {
            $writer->write([Schema::CAC . 'PaymentMeans' => $this->paymentMeans]);
        }

        if ($this->paymentTerms !== null) {
            $writer->write([Schema::CAC . 'PaymentTerms' => $this->paymentTerms]);
        }

        if (!empty($this->allowanceCharges)) {
            /** @var AllowanceCharge $allowanceCharge */
            foreach ($this->allowanceCharges as $allowanceCharge) {
                $writer->write([Schema::CAC . 'AllowanceCharge' => $allowanceCharge]);
            }
        }
    }

    /**
     * Writes TaxTotal (with sub-totals), LegalMonetaryTotal, and InvoiceLines.
     */
    private function writeTaxAndTotals(Writer $writer): void
    {
        $this->validate();
        /** @var array{supp_tax_cc_tax_amount: float, supp_tax_cc?: string} $tst */
        $tst = $this->taxAmounts;
        $suppTaxAmount = $tst['supp_tax_cc_tax_amount'] ?: 0.00;
        $suppCc = $tst['supp_tax_cc'] ?? '';

        // Peppol requires two separate <cac:TaxTotal> elements when the
        // supplementary/accounting tax currency differs from the document
        // currency -- only the document-currency one carries TaxSubtotal
        // (https://docs.peppol.eu/poacc/billing/3.0/syntax/ubl-invoice/cac-TaxTotal/),
        // and BR-CO-16 requires its own direct TaxAmount to equal the sum
        // of its TaxSubtotal amounts, in that same currency. Previously
        // both currencies were written as direct/nested children of ONE
        // <cac:TaxTotal>, using the supplementary currency for the direct
        // TaxAmount -- rejected by real Peppol validation
        // (PEPPOL-EN16931-R051, found 2026-08-31 via the real HTTP Peppol
        // route's validator, not just the console XML-generation check).
        if ($suppCc !== '' && $suppCc !== $this->documentCurrencyCode) {
            $writer->write([
                [
                    'name'  => Schema::CAC . 'TaxTotal',
                    'value' => [
                        [
                            'name'       => Schema::CBC . 'TaxAmount',
                            'value'      => number_format($suppTaxAmount, 2, '.', ''),
                            'attributes' => ['currencyID' => $suppCc],
                        ],
                    ],
                ],
            ]);
        }

        $docTaxAmount = 0.00;
        /** @var array{TaxAmount: float} $subtotal */
        foreach ($this->taxSubTotal as $subtotal) {
            $docTaxAmount += $subtotal['TaxAmount'] ?: 0.00;
        }
        $writer->write([
            [
                'name'  => Schema::CAC . 'TaxTotal',
                'value' => [
                    [
                        'name'       => Schema::CBC . 'TaxAmount',
                        'value'      => number_format($docTaxAmount, 2, '.', ''),
                        'attributes' => ['currencyID' => $this->documentCurrencyCode],
                    ],
                    [$this->buildTaxSubTotalsArray()],
                ],
            ],
        ]);

        $writer->write([
            Schema::CAC . 'LegalMonetaryTotal' => $this->legalMonetaryTotal,
        ]);

        /** @var array $invoiceLine */
        foreach ($this->invoiceLines as $invoiceLine) {
            $writer->write($invoiceLine);
        }
    }

    /*
     * Related logic: see PeppolHelper function buildTaxSubtotalArray
     * Take each Tax Category and build a tax sub total
     * @return array
     */
    public function buildTaxSubTotalsArray(): array
    {
        $merged_array = [];
        /**
         * @var array $value
         */
        foreach ($this->taxSubTotal as $value) {
            $tst = new TaxSubTotal($value, $this->sR);
            $merged_array[] = $tst->buildPreSerializedArray();
        }
        return $merged_array;
    }
}
