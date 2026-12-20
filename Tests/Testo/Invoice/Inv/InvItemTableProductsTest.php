<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use Testo\Assert;
use Testo\Test;

/**
 * The invoice item table's item dropdown is filled from the products it is
 * given. Filtering them to those priced above zero made a zero-priced
 * product's existing line show "None", so the table must get every product.
 */
#[Test]
final class InvItemTableProductsTest
{
    public function theItemTableIsGivenEveryProductNotOnlyPricedOnes(): void
    {
        $source = file_get_contents(
            dirname(__DIR__, 4) . '/src/Invoice/Inv/Trait/View.php',
        );
        Assert::true(is_string($source));
        $start = strpos($source, 'function viewPartialItemTable');
        Assert::true($start !== false);
        $body = substr($source, $start);
        $next = strpos($body, 'private function', 20);
        if ($next !== false) {
            $body = substr($body, 0, $next);
        }
        Assert::same(substr_count($body, "'products' =>"), 1);
        Assert::same(
            preg_match(
                "/'products' => \\\$service->items->pR->findAllPreloaded\(\)/",
                $body,
            ),
            1,
        );
        Assert::same(substr_count($body, 'WithPrice'), 0);
    }

    public function theHtmxRefreshOfTheItemTableAlsoGetsEveryProduct(): void
    {
        $source = file_get_contents(
            dirname(__DIR__, 4) . '/src/Invoice/InvItem/InvItemHtmxController.php',
        );
        Assert::true(is_string($source));
        Assert::same(substr_count($source, 'WithPrice'), 0);
        Assert::same(
            preg_match("/'products'\s*=> \\\$d->pR->findAllPreloaded\(\)/", $source),
            1,
        );
    }

    public function theItemDropdownEncodesProductAndTaskNames(): void
    {
        $view = file_get_contents(
            dirname(__DIR__, 4)
            . '/resources/views/invoice/inv/partial_item_table.php',
        );
        Assert::true(is_string($view));
        Assert::same(substr_count($view, 'echo $product->getProductName();'), 0);
        Assert::same(substr_count($view, 'echo $task->getName();'), 0);
        Assert::true(str_contains($view, 'H::encode($product->getProductName())'));
        Assert::true(str_contains($view, 'H::encode($task->getName())'));
    }
}
