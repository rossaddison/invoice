<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

/**
 * Which item tax formula the oracle works out for a quote.
 *
 * Current is what QuoteItemService does today: the item rate is applied to
 * the price less discount PLUS the allowance and charge amounts, and the
 * allowance and charge vat_or_tax is added on top, so that VAT is counted
 * twice. Correct is what the invoice item service does: the rate applies to
 * price less discount only, and each allowance or charge adds its own VAT.
 */
enum ChainQuoteRule
{
    case Current;
    case Correct;
}
