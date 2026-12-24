<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Chain;

use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\ChainPeppol;
use Tests\Testo\Support\ChainRun;
use Tests\Testo\Support\ChainSeeds;

/**
 * Stage 6 of the chain: the Peppol UBL 2.4 document of the invoice and of
 * the credit note, built by the real PeppolHelper and checked by the real
 * PeppolValidator (EN16931 and Peppol Schematron rules), with VAT
 * registration on and off.
 *
 * The rules the app's document is known to break are listed in KNOWN and
 * reported as known divergence; any other finding fails the test, and so
 * does a known rule that stops being broken, so the list cannot go stale.
 */
#[Test]
final class Stage6PeppolTest
{
    private const float PENNY = 0.005;

    private const array SEEDS = [1, 2, 3];

    private const string UBL = 'urn:oasis:names:specification:ubl:schema:xsd:';

    /**
     * Rule => what is wrong with the document.
     *
     * @var array<string, string>
     */
    private const array KNOWN = [
        'BR-S-08' => 'a line charge or allowance carries VAT at its own '
            . 'rate, but Peppol taxes it at the line rate',
    ];

    /**
     * @return list<array{string, string, string, int}>
     *     seed, VAT setting, document, invoice id
     */
    private function documents(ChainRun $run, int $seed, string $vat): array
    {
        return [
            [(string) $seed, $vat, 'invoice', $run->invId],
            [(string) $seed, $vat, 'credit note', $run->creditId],
        ];
    }

    private function run(int $seed, string $vat): ChainRun
    {
        $run = new ChainRun($seed, null, $vat, $vat === '0');
        $run->execute();
        return $run;
    }

    /**
     * What the customer is asked to pay is what the invoice says, and each
     * document allowance or charge is a proper cac:AllowanceCharge element
     * with a true or false indicator and a VAT category.
     */
    public function thePayableAmountIsTheInvoiceTotalAndChargesAreElements(): void
    {
        $found = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            foreach (['1', '0'] as $vat) {
                $run = $this->run($seed, $vat);
                foreach ($this->documents($run, $seed, $vat) as $doc) {
                    [, , $kind, $id] = $doc;
                    $found = array_merge(
                        $found,
                        $this->differences($run, $seed, $vat, $kind, $id),
                    );
                }
            }
        }
        Assert::same([], $found);
    }

    /** @return list<string> */
    private function differences(
        ChainRun $run,
        int $seed,
        string $vat,
        string $kind,
        int $id,
    ): array {
        $where = sprintf('seed %d vat %s %s', $seed, $vat, $kind);
        $dom = new \DOMDocument();
        $xml = ChainPeppol::document($run, $id)['xml'];
        Assert::true($xml !== '' && $dom->loadXML($xml));
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace(
            'cbc',
            self::UBL . 'CommonBasicComponents-2',
        );
        $xpath->registerNamespace(
            'cac',
            self::UBL . 'CommonAggregateComponents-2',
        );
        $found = [];
        $nodes = $xpath->query(
            '//cac:LegalMonetaryTotal/cbc:PayableAmount',
        );
        $node = $nodes === false ? null : $nodes->item(0);
        $payable = $node instanceof \DOMElement
            ? (float) $node->textContent : 0.0;
        $amount = $run->world()->row(
            'SELECT total, tax_total FROM inv_amount WHERE inv_id = ' . $id,
        );
        $stored = (float) $amount['total'];
        // A Peppol document carries VAT only: an added tax (without VAT
        // registration) is in the invoice total but cannot be in the document.
        $added = (float) $amount['tax_total'];
        if (abs($added) > 0.005) {
            fwrite(STDOUT, sprintf(
                "::warning title=Known divergence::%s: added tax %.2f is not "
                . "in the Peppol document, which carries VAT only\n",
                $where,
                $added,
            ));
        }
        if (abs($payable - ($stored - $added)) > 0.01) {
            $found[] = sprintf(
                '%s payable %.2f, invoice total %.2f less added tax %.2f',
                $where,
                $payable,
                $stored,
                $added,
            );
        }
        $rows = (int) $run->world()->row(
            'SELECT COUNT(*) AS n FROM inv_allowance_charge WHERE inv_id = '
            . $id,
        )['n'];
        $elements = $xpath->query(
            '/*/cac:AllowanceCharge[cbc:ChargeIndicator = '
            . '"true" or cbc:ChargeIndicator = "false"][cbc:Amount]'
            . '[cac:TaxCategory/cac:TaxScheme/cbc:ID = "VAT"]',
        );
        $count = $elements === false ? 0 : $elements->length;
        if ($count !== $rows) {
            $found[] = sprintf(
                '%s %d document allowances and charges, %d elements',
                $where,
                $rows,
                $count,
            );
        }
        return $found;
    }

    public function everyFindingIsKnownAndEveryKnownRuleStillBroken(): void
    {
        $unknown = [];
        $seen = [];
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            foreach (['1', '0'] as $vat) {
                $run = $this->run($seed, $vat);
                foreach ($this->documents($run, $seed, $vat) as $doc) {
                    [$seedName, $mode, $kind, $id] = $doc;
                    $document = ChainPeppol::document($run, $id);
                    $errors = $document['errors'];
                    // A rule that was not checked is not a rule that passed.
                    foreach ($document['warnings'] as $warning) {
                        if (str_contains($warning, 'not checked')) {
                            $unknown[] = sprintf(
                                'seed %s vat %s %s: %s',
                                $seedName,
                                $mode,
                                $kind,
                                $warning,
                            );
                        }
                    }
                    foreach (array_unique($errors) as $error) {
                        $rule = explode(' ', $error)[0];
                        if (isset(self::KNOWN[$rule])) {
                            $seen[$rule][] = sprintf(
                                'seed %s vat %s %s',
                                $seedName,
                                $mode,
                                $kind,
                            );
                            continue;
                        }
                        $unknown[] = sprintf(
                            'seed %s vat %s %s: %s',
                            $seedName,
                            $mode,
                            $kind,
                            $error,
                        );
                    }
                }
            }
        }
        foreach ($seen as $rule => $where) {
            fwrite(STDOUT, sprintf(
                "::warning title=Known divergence::%s: %s (%d documents, "
                . "first %s)\n",
                $rule,
                self::KNOWN[$rule],
                count($where),
                $where[0],
            ));
        }
        Assert::same([], $unknown);
        // Whether a known rule is still broken is only decided by the fixed
        // seeds: a few other seeds need not happen to break it.
        if (ChainSeeds::from(self::SEEDS) === self::SEEDS) {
            Assert::same(
                [],
                array_values(
                    array_diff(array_keys(self::KNOWN), array_keys($seen))
                ),
            );
        }
    }
    /**
     * Two tax rate records alike in category and percent are one VAT
     * breakdown, not two.
     */
    public function equalRatesInSeparateRecordsAreOneBreakdown(): void
    {
        $run = $this->run(1, '1');
        ChainPeppol::prepare($run);
        $world = $run->world();
        // Make two of the invoice's rate records alike in category and
        // percent: one breakdown is wanted, not two.
        $rates = [];
        foreach ($world->rows(
            'SELECT DISTINCT tax_rate_id FROM inv_item WHERE inv_id = '
            . $run->invId . ' ORDER BY tax_rate_id',
        ) as $row) {
            $rates[] = (int) (is_scalar($row['tax_rate_id'])
                ? $row['tax_rate_id'] : 0);
        }
        Assert::true(count($rates) >= 2);
        $world->execute(
            'UPDATE tax_rate SET peppol_tax_rate_code = (SELECT '
            . 'peppol_tax_rate_code FROM tax_rate WHERE id = ' . $rates[0]
            . '), tax_rate_percent = (SELECT tax_rate_percent FROM tax_rate '
            . 'WHERE id = ' . $rates[0] . ') WHERE id = ' . $rates[1],
        );
        $world->reset();
        $xml = ChainPeppol::document($run, $run->invId)['xml'];
        $dom = new \DOMDocument();
        $dom->loadXML($xml === '' ? '<x/>' : $xml);
        $xpath = new \DOMXPath($dom);
        $ns = ['cac' => 'CommonAggregateComponents-2',
            'cbc' => 'CommonBasicComponents-2'];
        foreach ($ns as $prefix => $name) {
            $xpath->registerNamespace($prefix, self::UBL . $name);
        }
        $pairs = [];
        $subtotals = $xpath->query(
            '/*/cac:TaxTotal/cac:TaxSubtotal/cac:TaxCategory',
        );
        foreach ($subtotals === false ? [] : $subtotals as $category) {
            if (!$category instanceof \DOMElement) {
                continue;
            }
            $id = $xpath->evaluate('string(cbc:ID)', $category);
            $percent = $xpath->evaluate('number(cbc:Percent)', $category);
            $pairs[] = (is_scalar($id) ? (string) $id : '')
                . '|' . (is_scalar($percent) ? (string) $percent : '');
        }
        Assert::true($pairs !== []);
        Assert::same(array_values(array_unique($pairs)), $pairs);
    }
}
