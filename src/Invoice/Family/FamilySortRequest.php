<?php

declare(strict_types=1);

namespace App\Invoice\Family;

use Yiisoft\Data\Reader\OrderHelper;

/**
 * Turns the sort the family list was asked for into the sort it applies.
 *
 * The list opens grouped (primary, secondary, street order, id) and its
 * headers add to the sort already in force, so a click on Street Order only
 * reordered the streets inside each run and looked as if nothing had happened.
 * A click on a header now sorts by that column first, the rest of the default
 * sort breaking ties, and the next clicks flip it and then go back to the
 * default.
 */
final class FamilySortRequest
{
    /**
     * @param string $requested the sort in the address, '' when there is none
     * @param string $default the sort the list opens with
     */
    public static function normalise(string $requested, string $default): string
    {
        $wanted = OrderHelper::stringToArray($requested);
        $base = OrderHelper::stringToArray($default);
        $dropped = [] !== array_diff_key($base, $wanted);
        $onlyKnown = [] === array_diff_key($wanted, $base);
        if ([] === $wanted || $wanted === $base || ($dropped && $onlyKnown)) {
            return $default;
        }
        $differs = static fn (string $way, string $name): bool
            => ($base[$name] ?? null) !== $way;
        $changed = array_keys(
            array_filter($wanted, $differs, ARRAY_FILTER_USE_BOTH),
        );
        $first = array_key_first($wanted);
        if (1 !== count($changed) || $changed[0] === $first) {
            return $requested;
        }
        $clicked = $changed[0];
        $order = [$clicked => $base[$clicked] ?? 'asc'] + $base;

        return OrderHelper::arrayToString($order);
    }
}
