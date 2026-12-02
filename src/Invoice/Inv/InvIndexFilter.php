<?php

declare(strict_types=1);

namespace App\Invoice\Inv;

use Yiisoft\Input\Http\Attribute\Data\FromQuery;
use Yiisoft\Input\Http\RequestInputInterface;

#[FromQuery]
final class InvIndexFilter implements RequestInputInterface
{
    public ?string $page = null;
    public ?string $sort = null;
    public ?string $filterInvNumber = null;
    public ?string $filterCreditInvNumber = null;
    public ?string $filterFamilyName = null;
    public ?string $filterClient = null;
    public ?string $filterInvAmountTotal = null;
    public ?string $filterInvAmountPaid = null;
    public ?string $filterInvAmountBalance = null;
    public ?string $filterClientGroup = null;
    public ?string $filterClientAddress1 = null;
    public ?string $filterDateCreatedYearMonth = null;
    // Exact 'Y-m-d' match, distinct from the month-only filter above --
    // used by the inv/calendar day-block links (see Trait\Calendar) to
    // pin a single run's batch date exactly.
    public ?string $filterDateCreatedExact = null;
    public ?string $filterStatus = null;
    public ?string $filterCategorySecondaryRun = null;
    public ?string $groupBy = 'none';
    // HomeCare only: 'cards' or 'table' (see Trait\Index::homeCareCardViewRequested()).
    public ?string $view = null;
}
