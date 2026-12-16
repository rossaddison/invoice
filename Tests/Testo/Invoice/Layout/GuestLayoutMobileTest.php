<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Layout;

use Testo\Assert;
use Testo\Test;

/**
 * The guest layout on a phone: an open menu is capped to the screen and
 * scrolls, the page-size choices wrap, and the logout button is a full-width
 * tap target. The layout carries the class hooks and the stylesheet defines
 * them.
 */
#[Test]
final class GuestLayoutMobileTest
{
    private function source(string $relative): string
    {
        $source = file_get_contents(dirname(__DIR__, 4) . '/' . $relative);
        Assert::true(is_string($source));
        return $source;
    }

    public function navbarLogoutAndPageSizeCarryTheirClasses(): void
    {
        $layout = $this->source('resources/views/layout/guest.php');
        Assert::true(str_contains($layout, 'guest-navbar'));
        Assert::true(str_contains($layout, 'guest-logout-btn'));
        Assert::true(str_contains($layout, "['class' => 'guest-logout']"));
        Assert::true(str_contains(
            $layout,
            'id="page-size-btn-group" class="guest-page-size"',
        ));
    }

    public function pageSizeLinksKeepWhatTheHtmxHookMarksActive(): void
    {
        $layout = $this->source('resources/views/layout/guest.php');
        Assert::true(str_contains($layout, 'btn btn-sm btn-outline-secondary'));
        $hooks = $this->source('src/typescript/htmx-hooks.ts');
        Assert::true(str_contains($hooks, '#page-size-btn-group .btn'));
        Assert::true(str_contains($hooks, "b.classList.remove('active')"));
        Assert::true(str_contains($hooks, "btn.classList.add('active')"));
    }

    public function stylesheetCapsTheOpenMenuAndWrapsThePageSizes(): void
    {
        $css = $this->source('src/Invoice/Asset/invoice/css/components.css');
        Assert::true(preg_match(
            '/\.guest-navbar\s*\{[^}]*max-height:\s*100dvh;[^}]*overflow-y:\s*auto/',
            $css,
        ) === 1);
        Assert::true(preg_match(
            '/\.guest-logout\b[^{]*\{[^}]*width:\s*100%/',
            $css,
        ) === 1);
        Assert::true(preg_match(
            '/\.guest-page-size\s*\{[^}]*flex-wrap:\s*wrap/',
            $css,
        ) === 1);
        Assert::true(preg_match(
            '/\.guest-logout-btn\s*\{[^}]*min-height:\s*44px/',
            $css,
        ) === 1);
    }
}
