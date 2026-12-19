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
    ): array
    {
        $items = [];
        $sum = 0.0;
        $rows = $world->rows(
            'SELECT i.id, i.quantity, i.price, i.discount_amount, '
            . 'r.tax_rate_percent AS pct FROM quote_item i '
            . 'JOIN tax_rate r ON r.id = i.tax_rate_id '
            . 'WHERE i.quote_id = ' . $quoteId . ' ORDER BY i.id',
        );
        foreach ($rows as $row) {
            $adjust = self::adjustments(
                $world,
                'quote_item_allowance_charge',
                'quote_item_id',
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
            'quote_allowance_charge',
            'quote_id',
            $quoteId,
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
