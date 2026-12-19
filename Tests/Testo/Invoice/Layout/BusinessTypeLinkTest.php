<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Layout;

use Testo\Assert;
use Testo\Test;

/**
 * The navbar's Quote and Sales Order links must land on the Business type
 * field, which lives on the General tab. The link asks the server for that
 * tab and passes the field as the generator's own hash argument, so it
 * works without JavaScript and without a hand-built '#...' string.
 */
#[Test]
final class BusinessTypeLinkTest
{
    private function layout(): string
    {
        $source = file_get_contents(
            dirname(__DIR__, 4) . '/resources/views/layout/invoice.php',
        );
        Assert::true(is_string($source));
        return $source;
    }

    public function theLinkOpensTheGeneralTabAtTheField(): void
    {
        Assert::same(preg_match(
            "/generate\(\s*'setting\/tabIndex',\s*\[\],\s*"
            . "\['active' => 'general'\],\s*'settings-business-type',?\s*\)/",
            $this->layout(),
        ), 1);
    }

    public function noHashIsConcatenatedOntoAGeneratedUrl(): void
    {
        Assert::same(
            preg_match("/generate\([^;]*\)\s*\.\s*'#/", $this->layout()),
            0,
        );
    }
}
