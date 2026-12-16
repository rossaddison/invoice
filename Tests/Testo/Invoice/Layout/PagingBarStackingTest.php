<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Layout;

use Testo\Assert;
use Testo\Test;

/**
 * The sticky page slider bar sits under an open dropdown menu. Bootstrap puts
 * menus at 1000, so a bar at 1020 painted over the language list.
 */
#[Test]
final class PagingBarStackingTest
{
    public function theBarStaysBelowBootstrapDropdownMenus(): void
    {
        $css = file_get_contents(
            dirname(__DIR__, 4) . '/src/Invoice/Asset/invoice/css/overrides.css',
        );
        Assert::true(is_string($css));
        $found = preg_match(
            '/\.invs-paging\s*\{[^}]*z-index:\s*(\d+)/',
            $css,
            $match,
        );
        Assert::same($found, 1);
        Assert::true((int) $match[1] < 1000);
    }
}
