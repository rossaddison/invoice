<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Chain;

use App\Infrastructure\Persistence\Inv\Inv;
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
}
