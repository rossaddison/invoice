<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Layout;

use Testo\Assert;
use Testo\Test;

/**
 * The Mobile Preview button is started on every page from one flag on
 * <body>, set only for staff. Both layouts must carry that flag, or the
 * pages using the other layout silently lose the button.
 */
#[Test]
final class MobilePreviewLayoutTest
{
    private function layout(string $name): string
    {
        $source = file_get_contents(
            dirname(__DIR__, 4) . '/resources/views/layout/' . $name . '.php',
        );
        Assert::true(is_string($source));
        return $source;
    }

    public function theStaffLayoutMarksTheBody(): void
    {
        Assert::same(preg_match(
            "/openTag\(\s*'body',\s*\\\$mobilePreview\s*\?\s*"
            . "\['data-mobile-preview' => '1'\]\s*:\s*\[\]/",
            $this->layout('invoice'),
        ), 1);
    }

    public function theGuestLayoutMarksTheBody(): void
    {
        Assert::same(preg_match(
            "/openTag\(\s*'body',\s*\\\$mobilePreview\s*\?\s*"
            . "\['data-mobile-preview' => '1'\]\s*:\s*\[\]/",
            $this->layout('guest'),
        ), 1);
    }

    public function theLandingPageLayoutsMarkTheBodyToo(): void
    {
        foreach (['soletrader', 'windowcleaning'] as $name) {
            $source = $this->layout('templates/' . $name . '/main');
            Assert::same(preg_match(
                "/\\\$mobilePreview\s*\?\s*\['data-mobile-preview' => '1'\]"
                . '\s*:\s*\[\]/',
                $source,
            ), 1);
            Assert::same(preg_match_all('/data-mobile-preview/', $source), 1);
        }
    }

    public function theFlagIsOnlyEverTheStringOne(): void
    {
        foreach (['invoice', 'guest'] as $name) {
            Assert::same(
                preg_match_all('/data-mobile-preview/', $this->layout($name)),
                1,
            );
        }
    }

    public function theInjectionGatesTheFlagOnTheEditInvoicePermission(): void
    {
        $source = file_get_contents(
            dirname(__DIR__, 4) . '/src/ViewInjection/LayoutViewInjection.php',
        );
        Assert::true(is_string($source));
        Assert::same(preg_match(
            '/\$mobilePreview\s*=\s*!\$isGuest\s*&&\s*\$this->userService'
            . '->hasPermission\(Permissions::EDIT_INV\)/',
            $source,
        ), 1);
    }
}
