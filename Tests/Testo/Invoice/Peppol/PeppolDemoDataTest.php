<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Peppol;

use App\Invoice\Peppol\PeppolDemoData;
use Testo\Assert;
use Testo\Test;

/**
 * The invented Peppol values are complete, and filling one field sets that
 * field alone.
 */
#[Test]
final class PeppolDemoDataTest
{
    public function everyClientPeppolFieldHasAValue(): void
    {
        $values = PeppolDemoData::clientPeppolValues();
        Assert::same(count($values), 13);
        foreach ($values as $value) {
            Assert::true($value !== '');
        }
    }

    public function aNewRecordCarriesTheValues(): void
    {
        $peppol = PeppolDemoData::clientPeppol(7);
        Assert::same($peppol->getEndpointid(), '7300010000018');
        Assert::same($peppol->getEndpointidSchemeid(), '0088');
        Assert::same($peppol->getTaxschemeid(), 'VAT');
    }

    public function fillingAFieldSetsOnlyThatField(): void
    {
        foreach (array_keys(PeppolDemoData::clientPeppolValues()) as $name) {
            $peppol = PeppolDemoData::clientPeppol(7);
            $peppol->setEndpointid('');
            $peppol->setAccountingCost('');
            PeppolDemoData::fill($peppol, $name);
            $filled = $name === 'endpointid' ? 1 : 0;
            $filled += $name === 'accounting_cost' ? 1 : 0;
            $blank = ($peppol->getEndpointid() === '' ? 1 : 0)
                + ($peppol->getAccountingCost() === '' ? 1 : 0);
            Assert::same($blank, 2 - $filled);
        }
    }

    public function anUnknownFieldChangesNothing(): void
    {
        $peppol = PeppolDemoData::clientPeppol(7);
        $peppol->setEndpointid('');
        PeppolDemoData::fill($peppol, 'no_such_field');
        Assert::same($peppol->getEndpointid(), '');
    }
}
