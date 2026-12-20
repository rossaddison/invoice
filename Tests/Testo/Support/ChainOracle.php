<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

/**
 * Expected quote figures, worked out independently of the application from
 * the raw rows the random run stored (not from any amount the application
 * calculated).
 *
 * Rule per item, as InvItemService::saveInvItemAmount documents it: the item
 * tax rate applies to quantity x price less discount only; each allowance or
 * charge adds or removes its own vat_or_tax.
 */
final class ChainOracle
{
    /**
     * @return array{
     *     items: array<int, array{
     *         subtotal: float,
     *         tax: float,
     *         total: float,
     *         discount: float,
     *         charge: float,
     *         allowance: float
     *     }>,
     *     total: float
     * }
     */
    public static function quote(
        ChainWorld $world,
        int $quoteId,
        ChainQuoteRule $rule = ChainQuoteRule::Correct,
    ): array {
        return self::figures(
            $world,
            $quoteId,
            ['quote_item', 'quote_id', 'quote_item_allowance_charge'],
            ['quote_item_id', 'quote_allowance_charge'],
            $rule,
        );
    }

    /**
     * Invoice figures by the invoice item rule (the correct one).
     *
     * @return array{
     *     items: array<int, array{
     *         subtotal: float,
     *         tax: float,
     *         total: float,
     *         discount: float,
     *         charge: float,
     *         allowance: float
     *     }>,
     *     total: float
     * }
     */
    public static function invoice(ChainWorld $world, int $invId): array
    {
        return self::figures(
            $world,
            $invId,
            ['inv_item', 'inv_id', 'inv_item_allowance_charge'],
            ['inv_item_id', 'inv_allowance_charge'],
            ChainQuoteRule::Correct,
        );
    }

    /**
     * @param array{string, string, string} $item item table, owner column,
     *     item allowance charge table
     * @param array{string, string} $tables item column of that table, and
     *     the document allowance charge table
     * @return array{
     *     items: array<int, array{
     *         subtotal: float,
     *         tax: float,
     *         total: float,
     *         discount: float,
     *         charge: float,
     *         allowance: float
     *     }>,
     *     total: float
     * }
     */
    private static function figures(
        ChainWorld $world,
        int $id,
        array $item,
        array $tables,
        ChainQuoteRule $rule,
    ): array {
        [$itemTable, $owner, $itemAcTable] = $item;
        [$itemAcColumn, $docAcTable] = $tables;
        $items = [];
        $sum = 0.0;
        $rows = $world->rows(
            'SELECT i.id, i.quantity, i.price, i.discount_amount, '
            . "r.tax_rate_percent AS pct FROM $itemTable i "
            . 'JOIN tax_rate r ON r.id = i.tax_rate_id '
            . "WHERE i.$owner = $id ORDER BY i.id",
        );
        foreach ($rows as $row) {
            $adjust = self::adjustments(
                $world,
                $itemAcTable,
                $itemAcColumn,
                (int) $row['id'],
            );
            $base = (float) $row['quantity'] * (float) $row['price'];
            $discount = (float) $row['quantity']
                * (float) $row['discount_amount'];
            $subtotal = $base + $adjust['amount'];
            $taxable = $rule === ChainQuoteRule::Current
                ? $base - $discount + $adjust['amount']
                : $base - $discount;
            $tax = $taxable * (float) $row['pct'] / 100.0
                + $adjust['tax'];
            $total = $subtotal - $discount + $tax;
            $items[(int) $row['id']] = [
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $total,
                'discount' => $discount,
                'charge' => $adjust['charge'],
                'allowance' => $adjust['allowance'],
            ];
            $sum += $total;
        }
        $doc = self::adjustments(
            $world,
            $docAcTable,
            $owner,
            $id,
        );
        return [
            'items' => $items,
            'total' => $sum + $doc['amount'] + $doc['tax'],
        ];
    }

    /**
     * Net amount and net vat_or_tax: charges positive, allowances negative.
     *
     * @return array{
     *     amount: float,
     *     tax: float,
     *     charge: float,
     *     allowance: float
     * }
     */
    private static function adjustments(
        ChainWorld $world,
        string $table,
        string $ownerColumn,
        int $ownerId,
    ): array {
        $rows = $world->rows(
            "SELECT a.identifier, t.amount, t.vat_or_tax FROM $table t "
            . 'JOIN allowance_charge a ON a.id = t.allowance_charge_id '
            . "WHERE t.$ownerColumn = $ownerId",
        );
        $amount = 0.0;
        $tax = 0.0;
        $charge = 0.0;
        $allowance = 0.0;
        foreach ($rows as $row) {
            $isCharge = (int) $row['identifier'] === 1;
            $sign = $isCharge ? 1.0 : -1.0;
            $amount += $sign * (float) $row['amount'];
            $tax += $sign * (float) $row['vat_or_tax'];
            if ($isCharge) {
                $charge += (float) $row['amount'];
            } else {
                $allowance += (float) $row['amount'];
            }
        }
        return [
            'amount' => $amount,
            'tax' => $tax,
            'charge' => $charge,
            'allowance' => $allowance,
        ];
    }
}
