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
    private function read(string $path): string
    {
        $source = file_get_contents(dirname(__DIR__, 4) . '/' . $path);
        Assert::true(is_string($source));
        return $source;
    }

    private function layout(): string
    {
        return $this->read('resources/views/layout/invoice.php');
    }

    public function theLinkOpensTheGeneralTabAtTheField(): void
    {
        Assert::same(preg_match(
            "/generate\(\s*'setting\/tabIndex',\s*\[\],\s*"
            . "\['active' => 'general'\],\s*"
            . '\\\\App\\\\Invoice\\\\Enum\\\\BusinessType::FIELD_ID,?\s*\)/',
            $this->layout(),
        ), 1);
    }

    public function noHashIsHandBuiltAnywhereInTheLayout(): void
    {
        $layout = $this->layout();
        // Neither the field id literal nor any '#...' appended to a URL: the
        // anchor reaches the link only as the generator's hash argument.
        Assert::same(substr_count($layout, 'settings-business-type'), 0);
        Assert::same(
            preg_match("/setting\/tabIndex[^;]*\)\s*\.\s*'#/", $layout),
            0,
        );
        Assert::same(
            preg_match("/\\\$[A-Za-z_]+\s*\.=?\s*'#settings/", $layout),
            0,
        );
    }

    public function theFieldIdIsDefinedOnceAndUsedByTheSelect(): void
    {
        $partial = $this->read(
            'resources/views/invoice/setting/views/partial_settings_general.php',
        );
        Assert::same(substr_count($partial, 'settings-business-type'), 0);
        Assert::same(substr_count($partial, 'BusinessType::FIELD_ID'), 2);
        $enum = $this->read('src/Invoice/Enum/BusinessType.php');
        Assert::same(substr_count($enum, "'settings-business-type'"), 1);
    }
}
