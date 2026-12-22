<?php

declare(strict_types=1);

namespace App\Invoice\Helpers\Peppol\Trait;

use App\Infrastructure\Persistence\{Inv\Inv, InvItem\InvItem,
    InvItemAllowanceCharge\InvItemAllowanceCharge, UnitPeppol\UnitPeppol};
use App\Invoice\ClientPeppol\ClientPeppolRepository as cpR;
use App\Invoice\Helpers\NumberHelper;
use App\Invoice\Helpers\Peppol\PeppolHelperInvDeps;
use App\Invoice\InvItemAllowanceCharge\InvItemAllowanceChargeRepository as ACIIR;
use App\Invoice\InvItemAmount\InvItemAmountRepository as IIAR;
use App\Invoice\SalesOrderItem\SalesOrderItemRepository as SOIR;
use App\Invoice\UnitPeppol\UnitPeppolRepository as unpR;
use App\Invoice\Ubl\{InvoicePeriod, LegalMonetaryTotal, Schema};
use App\Invoice\Helpers\Peppol\Exception\{
    PeppolClientNotFoundException as ClientNf,
    PeppolProductUnitCodeNotFoundException as ProductUnitCodeNf,
    PeppolProductItemClassificationCodeSchemeIdNotFoundException as PICCSINf,
    PeppolSalesOrderItemPurchaseOrderItemNumberNotExistException as SOIPOINNe,
    PeppolSalesOrderItemPurchaseOrderLineNumberNotExistException as SOIPOLNNe,
    PeppolSalesOrderItemNotExistException as SOINe,
};

trait PeppolHelperInvoiceLineTrait
{
    /**
     * Pure computation, no throws — extracted from PeppolHelper::
     * generateInvoicePeppolUblXmlTempFile() only for that method's own
     * line count (php:S138). Lives here, not on PeppolHelper itself, to
     * avoid trading that for php:S1448 (PeppolHelper's own 20-method
     * ceiling) instead — the same reasoning every other
     * PeppolHelper*Trait in this directory already exists for. Grouped
     * with this trait's own buildInvoiceLinesArray() below since both
     * aggregate the same per-line item totals, just at different levels
     * (per-line vs. whole-document).
     */
    /**
     * @param array{
     *     allowances: float,
     *     charges: float,
     *     allowanceVat: float,
     *     chargeVat: float
     * }|null $documentTotals see documentLevelTotals(), none when null
     */
    private function buildLegalMonetaryTotal(
        int $invoiceId,
        PeppolHelperInvDeps $inv,
        ?array $documentTotals = null,
    ): LegalMonetaryTotal {
        $numberhelper = new NumberHelper($this->s);
        $totals_of_line_items_array =
            $numberhelper->invCalculateTotalsofItemTotals($invoiceId, $inv->iiR, $inv->iiaR);

        // The lineExtensionAmount must reconcile with the taxExclusiveAmount
        // $lineExtensionAmount = sum of all line item line extension amounts
        /** @var float $subtotal */
        $subtotal = $totals_of_line_items_array['subtotal'];
        /** @var float $discountValue */
        $discountValue = $totals_of_line_items_array['discount'];
        $lineExtensionAmount = $subtotal
                                    - $discountValue;
        // The document level allowances and charges are in the document
        // totals, with their VAT: what the customer pays includes them.
        $document = $documentTotals ?? [
            'allowances' => 0.00,
            'charges' => 0.00,
            'allowanceVat' => 0.00,
            'chargeVat' => 0.00,
        ];
        $taxExclusiveAmount = $lineExtensionAmount
            - $document['allowances'] + $document['charges'];
        $taxInclusiveAmount = $taxExclusiveAmount
            + $this->inv_amount->getItemTaxTotal()
            + $document['chargeVat'] - $document['allowanceVat'];
        $payableAmount = $taxInclusiveAmount;

        return new LegalMonetaryTotal(
            $lineExtensionAmount,
            $taxExclusiveAmount,
            $taxInclusiveAmount,
            $document['allowances'],
            $document['charges'],
            $payableAmount,
            $this->s->getSetting(self::SETTING_PEPPOL_DOCUMENT_CURRENCY),
            $this->s,
        );
    }

    /**
     * @param Inv $invoice
     * @param InvoicePeriod $invoice_period
     * @param IIAR $iiaR
     * @param cpR $cpR
     * @param SOIR $soiR
     * @param ACIIR $aciiR
     * @param unpR $unpR
     * @throws ProductUnitCodeNf
     * @throws SOIPOINNe
     * @throws ClientNf
     * @return array
     */
    private function buildInvoiceLinesArray(
        Inv $invoice,
        InvoicePeriod $invoice_period,
        IIAR $iiaR,
        cpR $cpR,
        SOIR $soiR,
        ACIIR $aciiR,
        unpR $unpR
    ): array {
        $client = $invoice->getClient();
        if (!$client) {
            throw new ClientNf($this->t);
        }
        $client_peppol = $cpR->repoClientPeppolLoadedquery($client->reqId());
        if (!$client_peppol) {
            throw new ClientNf($this->t);
        }
        $invoiceLines = [];
        $b = Schema::CBC;
        $a = Schema::CAC;
        // A credit note uses <cac:CreditNoteLine>/<cbc:CreditedQuantity>
        // instead of <cac:InvoiceLine>/<cbc:InvoicedQuantity> (same UBL
        // shape otherwise). See PeppolHelper::isCreditNote().
        $isCreditNote = $this->isCreditNote($invoice);
        $lineTag = $isCreditNote ? 'CreditNoteLine' : 'InvoiceLine';
        $quantityTag = $isCreditNote ? 'CreditedQuantity' : 'InvoicedQuantity';
        /** @var InvItem $item */
        foreach ($invoice->getItems() as $item) {
            [$peppol_po_itemid, $peppol_po_lineid] = $this->validateInvItem($item, $soiR);
            $item_id = $item->reqId();
            $inv_item_amount = $this->getInvItemAmount($item_id, $iiaR);
            if (!isset($inv_item_amount)) {
                continue;
            }
            // The line's net: quantity times price, plus its charges and
            // less its allowances, less its discount (BR-24, BR-CO-10).
            $sub_total = ($inv_item_amount->getSubtotal() ?? 0.00)
                - ($inv_item_amount->getDiscount() ?? 0.00);
            $convert_sub_total = $this->s->currencyConverter($sub_total);
            $unit_peppol_id = $item->getProduct()?->getUnitPeppolId();
            if (null === $unit_peppol_id) {
                continue;
            }
            $unit_peppol = $unpR->repoUnitPeppolLoadedquery($unit_peppol_id);
            if (null === $unit_peppol) {
                continue;
            }
            $price = $item->getPrice() ?? 0.00;
            $discount = $item->getDiscountAmount() ?? 0.00;
            $optionals = $this->buildOptionalInvoiceLineElements(
                $item,
                $peppol_po_lineid,
                $peppol_po_itemid
            );
            $lineNote = $optionals['lineNote'];
            $itemDesc = $optionals['itemDesc'];
            $originCountry = $optionals['originCountry'];
            $orderLineRef = $optionals['orderLineRef'];
            $buyersItemId = $optionals['buyersItemId'];
            $invoiceLines[$item_id] = [
                'name' => "{$a}{$lineTag}",
                'value' => [
                    ['name' => "{$b}ID", 'value' => (string) $item_id],
                    ...$lineNote,
                    [
                        'name' => "{$b}{$quantityTag}",
                        'value' => (string) $item->getQuantity(),
                        'attributes' => ['unitCode' => $unit_peppol->getCode()],
                    ],
                    [
                        'name' => "{$b}LineExtensionAmount",
                        'value' => $convert_sub_total,
                        'attributes' => ['currencyID' => $this->documentCurrency],
                    ],
                    ['name' => "{$b}AccountingCost", 'value' =>
                        $client_peppol->getAccountingCost()],
                    [
                        'name' => "{$a}InvoicePeriod",
                        'value' => [
                            ['name' => "{$b}StartDate", 'value' =>
                                $invoice_period->getStartDate()],
                            ['name' => "{$b}EndDate", 'value' =>
                                $invoice_period->getEndDate()],
                        ],
                    ],
                    ...$orderLineRef,
                    $this->lineDocumentReference($invoice),
                    $this->itemLineACs($aciiR, $item_id),
                    $this->buildInvoiceLineItemElement(
                        $item,
                        $itemDesc,
                        $buyersItemId,
                        $originCountry
                    ),
                    $this->buildInvoiceLinePriceElement(
                        $unit_peppol,
                        $price,
                        $discount
                    ),
                ],
            ];
        }
        return $invoiceLines;
    }

    /** @return array{0: ?string, 1: ?string} */
    private function validateInvItem(InvItem $item, SOIR $soiR): array
    {
        $product = $item->getProduct();
        if (null !== $product && $product->getUnitPeppolId() <= 0) {
            throw new ProductUnitCodeNf($this->t, $product);
        }
        $peppol_po_itemid = $this->peppolPoItemid($item, $soiR);
        if (null == $peppol_po_itemid && $item->getSoItemId() > 0) {
            throw new SOIPOINNe($this->t);
        }
        $peppol_po_lineid = $this->peppolPoLineid($item, $soiR);
        if (null == $peppol_po_lineid && $item->getSoItemId() > 0) {
            throw new SOIPOLNNe($this->t);
        }
        $listid = $product?->getProductIccListid();
        if (null == $listid && null !== $product) {
            throw new PICCSINf($this->t, $product);
        }
        return [$peppol_po_itemid, $peppol_po_lineid];
    }

    /**
     * @psalm-return array{lineNote: array, itemDesc: array, originCountry: array, orderLineRef: array, buyersItemId: array}
     */
    private function buildOptionalInvoiceLineElements(
        InvItem $item,
        ?string $peppol_po_lineid,
        ?string $peppol_po_itemid,
    ): array {
        $a = Schema::CAC;
        $b = Schema::CBC;
        $lineDesc = $item->getDescription() ?? '';
        $lineNote = $lineDesc !== ''
            ? [['name' => "{$b}Note", 'value' => $lineDesc]]
            : [];
        $itemDesc = $lineDesc !== ''
            ? [['name' => "{$b}Description", 'value' => $lineDesc]]
            : [];
        $originCode = $item->getProduct()?->getProductCountryOfOriginCode() ?? '';
        $originCountry = $originCode !== ''
            ? [['name' => "{$a}OriginCountry",
                'value' => [['name' => "{$b}IdentificationCode",
                             'value' => $originCode]]]]
            : [];
        $orderLineRef = ($peppol_po_lineid !== null && $peppol_po_lineid !== '')
            ? [['name' => "{$a}OrderLineReference",
                'value' => [['name' => "{$b}LineID",
                             'value' => $peppol_po_lineid]]]]
            : [];
        $buyersItemId = ($peppol_po_itemid !== null && $peppol_po_itemid !== '')
            ? [['name' => "{$a}BuyersItemIdentification",
                'value' => [['name' => "{$b}ID",
                             'value' => $peppol_po_itemid]]]]
            : [];
        return [
            'lineNote' => $lineNote,
            'itemDesc' => $itemDesc,
            'originCountry' => $originCountry,
            'orderLineRef' => $orderLineRef,
            'buyersItemId' => $buyersItemId,
        ];
    }

    private function buildInvoiceLineItemElement(
        InvItem $item,
        array $itemDesc,
        array $buyersItemId,
        array $originCountry,
    ): array {
        $a = Schema::CAC;
        $b = Schema::CBC;
        // Both were previously always spliced in, even with a blank/absent
        // ID -- unlike orderLineRef/buyersItemId just above, which already
        // use this same "build [] when absent, spread it in" pattern.
        // Emitting <cac:SellersItemIdentification><cbc:ID></cbc:ID>...
        // with no real value is rejected by real Peppol validation
        // (PEPPOL-EN16931-R008, found 2026-08-31 via the real HTTP Peppol
        // route's validator).
        $sellersItemId = $item->getProduct()?->getProductSku();
        $sellersItemIdentification = ($sellersItemId !== null && $sellersItemId !== '')
            ? [[
                'name' => "{$a}SellersItemIdentification",
                'value' => [
                    ['name' => "{$b}ID", 'value' => $sellersItemId],
                ],
            ]]
            : [];
        $standardItemId = $item->getProduct()?->getProductSiiId();
        $standardItemIdentification = ($standardItemId !== null && $standardItemId !== '')
            ? [[
                'name' => "{$a}StandardItemIdentification",
                'value' => [
                    [
                        'name' => "{$b}ID",
                        'value' => $standardItemId,
                        'attributes' => [
                            'schemeID' =>
                                $item->getProduct()?->getProductSiiSchemeid(),
                        ],
                    ],
                ],
            ]]
            : [];
        return [
                            'name' => "{$a}Item",
                            'value' => [
                                ...$itemDesc,
                                [
                                    'name' => "{$b}Name",
                                    'value' => $item->getName()
                                ],
                                ...$buyersItemId,
                                ...$sellersItemIdentification,
                                ...$standardItemIdentification,
                                ...$originCountry,
                                [
                                    'name' => "{$a}CommodityClassification",
                                    'value' => [
                                        [
                                            'name' => "{$b}ItemClassificationCode",
                                            'value' =>
                                    $item->getProduct()?->getProductIccId(),
                                            'attributes' => [
                                                'listID' =>
                                    $item->getProduct()?->getProductIccListid(),
                                                'listVersionID' =>
                            $item->getProduct()?->getProductIccListversionid(),
                                            ],
                                        ],
                                    ],
                                ],
                                [
                                    'name' => "{$a}ClassifiedTaxCategory",
                                    'value' => [
                                        [
                                            'name' => "{$b}ID",
                                            'value' =>
            $item->getTaxRate()?->getPeppolTaxRateCode()
                                        ],
                                        [
                                            'name' => "{$b}Percent",
                                            'value' =>
            $item->getTaxRate()?->getTaxRatePercent()
                                        ],
                                        [
                                            'name' => "{$a}TaxScheme",
                                            'value' => [
                                                [
                                                    'name' => "{$b}ID",
                                                    'value' => self::TAX_CATEGORY_VAT
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                            [
                                'name' => "{$a}AdditionalItemProperty",
                                'value' => [
                                    [
                                        'name' => "{$b}Name",
                                        'value' =>
            $item->getProduct()?->getProductAdditionalItemPropertyName()
                                    ],
                                    [
                                        'name' => "{$b}Value",
                                        'value' =>
            $item->getProduct()?->getProductAdditionalItemPropertyValue()
                                    ],
                                ],
                            ],
        ];
    }

    private function buildInvoiceLinePriceElement(
        UnitPeppol $unit_peppol,
        float $price,
        float $discount,
    ): array {
        $a = Schema::CAC;
        $b = Schema::CBC;
        return [
                            'name' => "{$a}Price",
                            'value' => [
                                [
                                    'name' => "{$b}PriceAmount",
                                    // The net price: the gross price
                                    // less the discount shown below.
                                    'value' => $this->s->currencyConverter(
                                        $price - $discount
                                    ),
                                    'attributes' => [
                                        'currencyID' =>
                                        $this->documentCurrency
                                    ]
                                ],
                                [
                                    'name' => "{$b}BaseQuantity",
                                    // The price is per one unit, never
                                    // per the (signed) line quantity.
                                    'value' => 1,
                                    'attributes' => [
                                        'unitCode' => $unit_peppol->getCode()
                                    ]
                                ],
                                [
                                    'name' => "{$a}AllowanceCharge",
                                    'value' => [
                                        [
                                            'name' => "{$b}ChargeIndicator",
                                            'value' => 'false'
                                        ],
                                        [
                                            'name' => "{$b}Amount",
                                            'value' =>
                                        $this->s->currencyConverter($discount),
                                            'attributes' => [
                                                'currencyID' =>
            $this->documentCurrency
                                            ]
                                        ],
                                        [
                                            'name' => "{$b}BaseAmount",
                                            'value' =>
            $this->s->currencyConverter($price), 'attributes' => [
                                            'currencyID' =>
            $this->documentCurrency]
                                        ],
                                    ],
                                ],
                            ],
        ];
    }

    /**
     * This invoice line's own DocumentReference back to the parent invoice
     * -- same id as PeppolHelper::additionalDocumentReference()'s own
     * self-reference (see invoiceReferenceId()'s docblock there). Extracted
     * alongside itemLineACs()/buildInvoiceLineItemElement()/
     * buildInvoiceLinePriceElement() below to keep
     * buildInvoiceLinesArray()'s own Cognitive Complexity comfortably
     * under SonarQube's threshold (php:S3776) -- this block used to embed
     * a nested ternary inline (php:S3358).
     */
    private function lineDocumentReference(Inv $invoice): array
    {
        return [
            'name' => Schema::CAC . 'DocumentReference',
            'value' => [
                ['name' => Schema::CBC . 'ID', 'value' => $this->invoiceReferenceId($invoice)],
                ['name' => Schema::CBC . 'DocumentTypeCode', 'value' => '130'],
            ],
        ];
    }

    private function itemLineACs(ACIIR $aciiR, int $itemId): array
    {
        $aciis = $aciiR->repoInvItemquery($itemId);
        $a = Schema::CAC;
        $b = Schema::CBC;
        $itemLine = [];
        /**
         * @var InvItemAllowanceCharge $acii
         */
        foreach ($aciis as $acii) {
            $template = $acii->getAllowanceCharge();
            // Only what the template really holds: a percentage or base
            // amount of 0 would have to give an amount of 0 (PEPPOL-R040).
            $multiplier = $template?->getMultiplierFactorNumeric() ?? 0;
            $baseAmount = $template?->getBaseAmount() ?? 0;
            $itemLine[] =
            [
                'name' =>
                "{$a}AllowanceCharge",
                'value' => [
                    ['name' =>
                        "{$b}ChargeIndicator",
                        'value' => $acii->getAllowanceCharge()?->getIdentifier()
                                                        == 0 ? 'false' : 'true'
                    ],
                    ['name' =>
                        "{$b}AllowanceChargeReasonCode",
                        'value' => $acii->getAllowanceCharge()?->getReasonCode()],
                    ['name' =>
                        "{$b}AllowanceChargeReason",
                        'value' => $acii->getAllowanceCharge()?->getReason()],
                    ...($multiplier > 0 ? [['name' =>
                        "{$b}MultiplierFactorNumeric",
                        'value' => $multiplier]] : []),
                    [
                        'name' => "{$b}Amount",
                        'value' => $this->s->currencyConverter($acii->getAmount()),
                        'attributes' => [
                            'currencyID' =>
                                $this->documentCurrency
                        ]
                    ],
                    ...($baseAmount > 0 ? [[
                        'name' => "{$b}BaseAmount",
                        'value' => $this->s->currencyConverter($baseAmount),
                        'attributes' => [
                            'currencyID' =>
                                $this->documentCurrency
                        ]
                    ]] : []),
                ],
            ];
        }
        return $itemLine;
    }

    /**
     * Retrieve the Client/Customer's purchase order item id
     * @param InvItem $item
     * @param SOIR $soiR
     * @throws SOIPOINNe
     * @throws SOINe
     * @return string|null
     */
    private function peppolPoItemid(InvItem $item, SOIR $soiR): ?string
    {
        $sales_order_item_id = $item->getSoItemId();
        if ($sales_order_item_id > 0) {
            $sales_order_item = $soiR->repoSalesOrderItemquery($sales_order_item_id);
            if (null !== $sales_order_item) {
                $peppol_po_itemid = $sales_order_item->getPeppolPoItemid();
                if (null !== $peppol_po_itemid) {
                    return $peppol_po_itemid;
                }
                throw new SOIPOINNe($this->t);
            } else {
                throw new SOINe($this->t);
            }
        }
        $itemid = $item->getPeppolPoItemid();
        return ($itemid !== '' && $itemid !== null) ? $itemid : null;
    }

    /**
     * Retrieve the Client/Customer's purchase order line id
     * @param InvItem $item
     * @param SOIR $soiR
     * @throws SOIPOLNNe
     * @throws SOINe
     * @return string|null
     */
    private function peppolPoLineid(InvItem $item, SOIR $soiR): ?string
    {
        $sales_order_item_id = $item->getSoItemId();
        if ($sales_order_item_id > 0) {
            $sales_order_item = $soiR->repoSalesOrderItemquery($sales_order_item_id);
            if (null !== $sales_order_item) {
                $peppol_po_lineid = $sales_order_item->getPeppolPoLineid();
                if (null !== $peppol_po_lineid) {
                    return $peppol_po_lineid;
                }
                throw new SOIPOLNNe($this->t);
            } else {
                throw new SOINe($this->t);
            }
        }
        $lineid = $item->getPeppolPoLineid();
        return ($lineid !== '' && $lineid !== null) ? $lineid : null;
    }
}
