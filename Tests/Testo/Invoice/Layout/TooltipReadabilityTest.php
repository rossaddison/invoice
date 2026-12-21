<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Layout;

use Testo\Assert;
use Testo\Test;

/**
 * Long help text (the VAT setting) was forced to 2em inside Bootstrap's
 * 200px tooltip cap, giving a tall, narrow box that ran off a phone screen.
 *
 * Bootstrap appends a tooltip to <body>, never beside its trigger, so every
 * rule is checked as a plain `.tooltip` rule, and CSS comments are stripped
 * first so a commented-out declaration cannot satisfy a check.
 */
#[Test]
final class TooltipReadabilityTest
{
    private function stripComments(string $css): string
    {
        $plain = preg_replace('~/\*.*?\*/~s', '', $css);
        Assert::true(is_string($plain));
        return $plain;
    }

    private function source(string $relative): string
    {
        $source = file_get_contents(dirname(__DIR__, 4) . '/' . $relative);
        Assert::true(is_string($source));
        return $source;
    }

    private function css(): string
    {
        return $this->stripComments(
            $this->source('src/Invoice/Asset/invoice/css/components.css'),
        );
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
                '/--bs-tooltip-max-width:\s*min\(\s*28rem\s*,\s*'
                . 'calc\(\s*100vw\s*-\s*2rem\s*\)\s*\)\s*;/',
                $body,
            ),
            1,
        );
    }

    public function tooltipTextMatchesTheBodyTextAndIsLeftAligned(): void
    {
        $body = $this->rule('.tooltip.show .tooltip-inner');
        Assert::same(
            preg_match('/font-size:\s*var\(--bs-body-font-size/', $body),
            1,
        );
        Assert::same(preg_match('/text-align:\s*left/', $body), 1);
        Assert::same(preg_match('/!important/', $body), 0);
    }

    public function noTooltipRuleIsScopedToATriggerSibling(): void
    {
        Assert::same(
            preg_match('/\+\s*\.tooltip/', $this->css()),
            0,
        );
    }

    public function noTooltipIsForcedToDoubleSize(): void
    {
        Assert::same(
            preg_match('/\.tooltip[^{]*\{[^}]*font-size:\s*2em/', $this->css()),
            0,
        );
    }

    public function theGuestInvoicePageDoesNotForceItBackToDoubleSize(): void
    {
        $guest = $this->source('resources/views/invoice/inv/guest.php');
        Assert::same(
            preg_match('/\.tooltip[^{]*\{[^}]*font-size:\s*2em/', $guest),
            0,
        );
    }
}
