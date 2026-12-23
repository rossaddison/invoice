<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Chain;

use App\Infrastructure\Persistence\Inv\Inv;
use App\Invoice\Peppol\PeppolPreparer;
use App\Invoice\Peppol\PeppolReadiness;
use App\Invoice\Peppol\PeppolReadinessItem;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\ChainPeppol;
use Tests\Testo\Support\ChainRun;

/**
 * The Peppol readiness checklist agrees with the generator: an invoice the
 * generator builds a document for has nothing missing, and one without
 * Peppol set-up lists what it lacks, each with a link to fix it.
 */
#[Test]
final class Stage6ReadinessTest
{
    private function run(): ChainRun
    {
        $run = new ChainRun(1, null, '1', false);
        $run->execute();
        return $run;
    }

    /**
     * @return list<PeppolReadinessItem>
     */
    private function check(ChainRun $run): array
    {
        $world = $run->world();
        $world->save();
        $readiness = $world->get(PeppolReadiness::class);
        $inv = $world->load(Inv::class, $run->invId);
        return $readiness->check($inv);
    }

    /**
     * @param list<PeppolReadinessItem> $items
     * @return list<string>
     */
    private function failed(array $items): array
    {
        $keys = [];
        foreach ($items as $item) {
            if (!$item->ok) {
                $keys[] = $item->labelKey;
            }
        }
        return $keys;
    }

    public function anInvoiceTheGeneratorAcceptsHasNothingMissing(): void
    {
        $run = $this->run();
        ChainPeppol::prepare($run);
        $items = $this->check($run);
        Assert::same([], $this->failed($items));
        Assert::same(0, PeppolReadiness::problems($items));
    }

    public function anInvoiceWithoutPeppolSetupListsWhatItLacks(): void
    {
        $run = $this->run();
        $items = $this->check($run);
        $failed = $this->failed($items);
        Assert::true(in_array('peppol.readiness.note', $failed, true));
        Assert::true(PeppolReadiness::problems($items) > 0);
        foreach ($items as $item) {
            if (!$item->ok) {
                Assert::true($item->route !== null);
            }
        }
    }

    public function aBlankClientPeppolValueCountsAsMissing(): void
    {
        $run = $this->run();
        ChainPeppol::prepare($run);
        $world = $run->world();
        Assert::same([], $this->failed($this->check($run)));
        $world->execute(
            "UPDATE client_peppol SET endpointid = '   ' WHERE client_id = "
            . '(SELECT client_id FROM inv WHERE id = ' . $run->invId . ')',
        );
        $world->reset();

        Assert::same(
            ['client.peppol.endpointid'],
            $this->failed($this->check($run)),
        );
    }

    public function anAllowanceWithoutATaxCategoryIsListed(): void
    {
        $run = $this->run();
        ChainPeppol::prepare($run);
        $world = $run->world();
        $rows = $world->rows(
            'SELECT allowance_charge_id FROM inv_allowance_charge '
            . 'WHERE inv_id = ' . $run->invId,
        );
        Assert::true($rows !== []);
        Assert::false(in_array(
            'peppol.readiness.allowance.tax',
            $this->failed($this->check($run)),
            true,
        ));
        $world->execute(
            'UPDATE allowance_charge SET tax_rate_id = 0 WHERE id IN '
            . '(SELECT allowance_charge_id FROM inv_allowance_charge '
            . 'WHERE inv_id = ' . $run->invId . ')',
        );
        $world->reset();
        $items = $this->check($run);
        Assert::true(in_array(
            'peppol.readiness.allowance.tax',
            $this->failed($items),
            true,
        ));
        foreach ($items as $item) {
            if ($item->labelKey === 'peppol.readiness.allowance.tax') {
                // The template's own form carries the tax rate select.
                Assert::true(in_array($item->route, [
                    'allowancecharge/editAllowance',
                    'allowancecharge/editCharge',
                ], true));
                Assert::same($item->fragment, 'tax_rate_id');
            }
        }
    }

    public function thePreparerFillsWhatIsMissingAndTheDocumentValidates(): void
    {
        $run = $this->run();
        ChainPeppol::prepare($run);
        $world = $run->world();
        $world->execute('DELETE FROM client_peppol');
        $world->execute('UPDATE client SET postaladdress_id = NULL');
        $world->execute(
            "UPDATE inv SET note = '', client_po_number = '', "
            . "client_po_person = '', delivery_location_id = NULL",
        );
        $world->execute("UPDATE tax_rate SET peppol_tax_rate_code = ''");
        $world->reset();
        $preparer = $world->get(PeppolPreparer::class);
        $inv = $world->load(Inv::class, $run->invId);

        $planned = $preparer->prepare($inv, false);
        Assert::true($planned !== []);
        Assert::same(
            [],
            array_filter($planned, static fn (string $l): bool
                => !str_starts_with($l, 'WOULD ')),
        );
        Assert::true($this->failed($this->check($run)) !== []);

        $preparer->prepare($inv, true);
        $world->reset();

        $left = $this->failed($this->check($run));
        Assert::same($left, [], implode(',', $left));
        // BR-S-08 is the known line charge divergence (see Stage6PeppolTest).
        $errors = ChainPeppol::document($run, $run->invId)['errors'];
        $real = array_values(array_filter(
            $errors,
            static fn (string $e): bool => !str_starts_with($e, 'BR-S-08'),
        ));
        Assert::same($real, [], implode(' | ', $real));
    }
    public function aRetainedSchemeIsNotGivenAnIdentifierItWouldReject(): void
    {
        $run = $this->run();
        ChainPeppol::prepare($run);
        $world = $run->world();
        $world->execute(
            "UPDATE client_peppol SET endpointid = '', "
            . "endpointid_schemeid = '0208' WHERE client_id = "
            . '(SELECT client_id FROM inv WHERE id = ' . $run->invId . ')',
        );
        $world->reset();
        $preparer = $world->get(PeppolPreparer::class);
        $inv = $world->load(Inv::class, $run->invId);

        $lines = $preparer->prepare($inv, true);
        $world->reset();

        $cannot = array_values(array_filter(
            $lines,
            static fn (string $l): bool
                => str_starts_with($l, 'CANNOT FIX client.peppol.endpointid'),
        ));
        Assert::same(1, count($cannot), implode(' | ', $lines));
        $row = $world->rows(
            'SELECT endpointid, endpointid_schemeid FROM client_peppol '
            . 'WHERE client_id = (SELECT client_id FROM inv WHERE id = '
            . $run->invId . ')',
        )[0];
        Assert::same('', $row['endpointid']);
        Assert::same('0208', $row['endpointid_schemeid']);
    }

    public function aBlankIdentifierAndSchemeAreFilledAsAPair(): void
    {
        $run = $this->run();
        ChainPeppol::prepare($run);
        $world = $run->world();
        $world->execute(
            "UPDATE client_peppol SET endpointid = '', "
            . "endpointid_schemeid = '' WHERE client_id = "
            . '(SELECT client_id FROM inv WHERE id = ' . $run->invId . ')',
        );
        $world->reset();
        $preparer = $world->get(PeppolPreparer::class);
        $inv = $world->load(Inv::class, $run->invId);

        $preparer->prepare($inv, true);
        $world->reset();

        $row = $world->rows(
            'SELECT endpointid, endpointid_schemeid FROM client_peppol '
            . 'WHERE client_id = (SELECT client_id FROM inv WHERE id = '
            . $run->invId . ')',
        )[0];
        Assert::same('7300010000018', $row['endpointid']);
        Assert::same('0088', $row['endpointid_schemeid']);
    }
    public function everyFixLinkIsARegisteredRoute(): void
    {
        $registered = [];
        $files = glob(dirname(__DIR__, 4) . '/config/common/routes/*.php');
        foreach ($files === false ? [] : $files as $file) {
            preg_match_all(
                "/->name\('([^']+)'\)/",
                (string) file_get_contents($file),
                $found,
            );
            array_push($registered, ...$found[1]);
        }
        $run = $this->run();
        $world = $run->world();
        $world->execute("UPDATE setting SET setting_value = '' "
            . "WHERE setting_key = 'peppol_document_currency'");
        $world->reset();
        $missing = [];
        $linked = [];
        foreach ($this->check($run) as $item) {
            if ($item->route === null) {
                continue;
            }
            $linked[] = $item->route;
            if (!in_array($item->route, $registered, true)) {
                $missing[] = $item->route;
            }
        }
        Assert::same([], $missing);
        Assert::true(in_array('setting/tabIndex', $linked, true));
        Assert::true(count($registered) > 100);
    }
    public function thePreparerKeepsWhatIsAlreadyThere(): void
    {
        $run = $this->run();
        ChainPeppol::prepare($run);
        $world = $run->world();
        $world->execute("UPDATE client_peppol SET endpointid = 'KEEP-ME', "
            . "legal_entity_company_legal_form = ''");
        $world->execute("UPDATE product SET product_icc_listid = '', "
            . "product_icc_id = 'KEEP-CODE'");
        $world->reset();
        $preparer = $world->get(PeppolPreparer::class);
        $inv = $world->load(Inv::class, $run->invId);
        Assert::true($this->failed($this->check($run)) !== []);

        $preparer->prepare($inv, true);
        $world->reset();

        Assert::same([], $this->failed($this->check($run)));
        Assert::same(
            'KEEP-ME',
            $world->row('SELECT endpointid FROM client_peppol')['endpointid'],
        );
        Assert::same(
            'KEEP-CODE',
            $world->row('SELECT product_icc_id FROM product')['product_icc_id'],
        );
    }
}
