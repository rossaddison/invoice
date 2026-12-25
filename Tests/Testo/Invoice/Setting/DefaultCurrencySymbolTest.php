<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Setting;

use Testo\Assert;
use Testo\Test;

/**
 * Every fresh install seeds currency_symbol from InvoiceInstallTrait. The
 * line once held a pound sign that had been encoded twice, so new sites
 * showed garbled text instead of the pound sign. The installer wipes every
 * setting as part of installing, so it is read as source here and never
 * executed.
 */
#[Test]
final class DefaultCurrencySymbolTest
{
    private function source(): string
    {
        return (string) file_get_contents(
            dirname(__DIR__, 4) . '/src/Invoice/Trait/InvoiceInstallTrait.php',
        );
    }

    public function theDefaultIsWrittenAsAnEscapeSoNoEditorCanMangleIt(): void
    {
        Assert::true(
            str_contains($this->source(), "'currency_symbol' => \"\\u{00A3}\","),
        );
    }

    public function noDoubleEncodedPoundSignRemainsInTheInstaller(): void
    {
        // A pound sign encoded twice starts with the bytes C3 83.
        Assert::false(str_contains($this->source(), "\xC3\x83"));
    }
}
