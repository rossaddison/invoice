<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Libraries;

use App\Invoice\Libraries\PeppolFinancialData;
use App\Invoice\Libraries\PeppolInvoiceDates;
use App\Invoice\Libraries\PeppolInvoiceHeader;
use App\Invoice\Libraries\PeppolInvoiceReferences;
use App\Invoice\Libraries\PeppolPaymentData;
use App\Invoice\Libraries\PeppolUblXml;
use App\Invoice\Company\CompanyRepository;
use App\Invoice\CompanyPrivate\CompanyPrivateRepository;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\Ubl\Address;
use App\Invoice\Ubl\AdditionalDocumentReference;
use App\Invoice\Ubl\Delivery;
use App\Invoice\Ubl\InvoicePeriod;
use App\Invoice\Ubl\LegalMonetaryTotal;
use App\Invoice\Ubl\OrderReference;
use App\Invoice\Ubl\Party;
use App\Invoice\Ubl\PaymentMeans;
use App\Invoice\Ubl\PaymentTerms;
use App\Invoice\Ubl\Schema;
use Cycle\ORM\Select;
use DateTime;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Data\Cycle\Writer\EntityWriter;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The header of the generated XML: a tax currency different from the
 * document currency is declared, and a credit note's header follows the
 * UBL CreditNote element order, an invoice's the Invoice order.
 */
#[Test]
final class PeppolUblXmlHeaderTest
{
    private function settings(): SettingRepository
    {
        /** @var Select<\App\Infrastructure\Persistence\Setting\Setting> $select */
        $select = m::mock(Select::class);
        $repository = new SettingRepository(
            $select,
            m::mock(EntityWriter::class),
            m::mock(TranslatorInterface::class),
            m::mock(CompanyRepository::class),
            m::mock(CompanyPrivateRepository::class),
        );
        $repository->settingsArray = [
            'peppol_document_currency' => 'EUR',
            'currency_code_from' => 'EUR',
            'peppol_debug_with_emojis' => '0',
        ];
        return $repository;
    }

    private function party(): Party
    {
        $translator = m::mock(TranslatorInterface::class);
        $translator->allows('translate')->andReturnArg(0);
        return new Party(
            $translator,
            'Virtual Ltd',
            null,
            null,
            new Address(null, null, null, null, null, null, null),
            null,
            null,
            null,
            null,
            '9999:12345',
            'EM',
        );
    }

    private function xml(string $taxCurrency, bool $isCreditNote): string
    {
        $s = $this->settings();
        $header = new PeppolInvoiceHeader(
            'urn:fdc:peppol.eu:2017:poacc:billing:01:1.0',
            123,
            new PeppolInvoiceDates(
                new DateTime('2026-01-01'),
                new DateTime('2026-01-31'),
                new DateTime('2026-01-01'),
                new InvoicePeriod('2026-01-01', '2026-01-31', ''),
            ),
            'Test note',
            null,
            'buyer-ref',
            new PeppolInvoiceReferences(
                new OrderReference(null, null),
                null,
                true,
                null,
                $isCreditNote,
            ),
        );
        $financial = new PeppolFinancialData(
            [],
            ['supp_tax_cc_tax_amount' => 0.00, 'supp_tax_cc' => $taxCurrency],
            [],
            new LegalMonetaryTotal(
                100.00,
                100.00,
                120.00,
                0.00,
                0.00,
                120.00,
                'EUR',
                $s,
            ),
            [
                ['name' => Schema::CAC . 'InvoiceLine', 'value' => [
                    ['name' => Schema::CBC . 'ID', 'value' => '1'],
                ]],
            ],
        );
        $party = $this->party();
        $ubl = new PeppolUblXml($s);
        return $ubl->output($ubl->xml(
            $header,
            new AdditionalDocumentReference('INV123', null, 'Invoice PDF', []),
            $party,
            $party,
            new Delivery(null, [], null, null),
            new PeppolPaymentData(
                new PaymentMeans(null, ''),
                new PaymentTerms(null),
            ),
            $financial,
        ));
    }

    public function aDifferentTaxCurrencyIsDeclared(): void
    {
        $xml = $this->xml('GBP', false);

        // The second TaxTotal, in GBP, is only valid with this element.
        Assert::true(
            str_contains($xml, '<cbc:TaxCurrencyCode>GBP</cbc:TaxCurrencyCode>'),
        );
        Assert::same(substr_count($xml, '<cac:TaxTotal>'), 2);
    }

    public function noTaxCurrencyIsDeclaredWhenItIsTheDocumentCurrency(): void
    {
        $xml = $this->xml('EUR', false);

        Assert::false(str_contains($xml, 'TaxCurrencyCode'));
        Assert::same(substr_count($xml, '<cac:TaxTotal>'), 1);
    }

    public function aCreditNoteHeaderFollowsTheUblCreditNoteSequence(): void
    {
        $xml = $this->xml('EUR', true);

        // A UBL CreditNote has no DueDate and its TaxPointDate comes before
        // the type code (the Peppol credit note example does too).
        Assert::false(str_contains($xml, '<cbc:DueDate>'));
        Assert::false(str_contains($xml, 'InvoiceTypeCode'));
        Assert::true(
            (int) strpos($xml, 'TaxPointDate')
            < (int) strpos($xml, 'CreditNoteTypeCode'),
        );
    }

    public function anInvoiceHeaderKeepsItsDueDateAndTypeCodeFirst(): void
    {
        $xml = $this->xml('EUR', false);

        Assert::true(str_contains($xml, '<cbc:DueDate>'));
        Assert::true(
            (int) strpos($xml, '<cbc:InvoiceTypeCode>')
            < (int) strpos($xml, 'TaxPointDate'),
        );
    }
}
