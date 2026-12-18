<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Layout;

use Testo\Assert;
use Testo\Test;

/**
 * Long help text (the VAT setting) was forced to 2em inside Bootstrap's
 * 200px tooltip cap, giving a tall, narrow box that ran off a phone screen.
 */
#[Test]
final class TooltipReadabilityTest
{
    private function css(): string
    {
        $css = file_get_contents(
            dirname(__DIR__, 4) . '/src/Invoice/Asset/invoice/css/components.css',
        );
        Assert::true(is_string($css));
        return $css;
    }

    private function rule(string $selector): string
    {
        $found = preg_match(
            '/' . preg_quote($selector, '/') . '\s*\{([^}]*)\}/',
            $this->css(),
            $match,
        );
        Assert::same($found, 1);
        return $match[1];
    }

    public function everyTooltipHasAWidthThatFitsTheViewport(): void
    {
        $body = $this->rule('.tooltip.show');
        Assert::same(
            preg_match(
                '/--bs-tooltip-max-width:\s*min\([^;]*100vw[^;]*\)/',
                $body,
            ),
            1,
        );
    }

    public function tooltipTextIsNormalSizeAndLeftAligned(): void
    {
        $body = $this->rule('.tooltip.show .tooltip-inner');
        Assert::same(preg_match('/font-size:\s*1\.1rem/', $body), 1);
        Assert::same(preg_match('/text-align:\s*left/', $body), 1);
        Assert::same(preg_match('/!important/', $body), 0);
    }

    public function noTooltipIsForcedToDoubleSize(): void
    {
        Assert::same(
            preg_match('/\.tooltip[^{]*\{[^}]*font-size:\s*2em/', $this->css()),
            0,
        );
    }
}
