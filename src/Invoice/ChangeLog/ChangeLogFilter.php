<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use Yiisoft\Input\Http\Attribute\Data\FromQuery;
use Yiisoft\Input\Http\RequestInputInterface;

/**
 * Query-bound filter values for the change log index, the same shape as
 * InvIndexFilter: each property is the GET name of one header filter. The
 * grid's filter row only submits them; ChangeLogRepository applies them.
 */
#[FromQuery]
final class ChangeLogFilter implements RequestInputInterface
{
    /** a day (2027-01-31) or a month (2027-01) */
    public ?string $filterWhen = null;
    public ?string $filterUser = null;
    /** create | update | delete */
    public ?string $filterAction = null;
    public ?string $filterTable = null;
    public ?string $filterRecord = null;
    public ?string $filterRoute = null;
    public ?string $filterChanges = null;
    /** yes | no */
    public ?string $filterReverted = null;

    public function userId(): int
    {
        $id = (int) trim($this->filterUser ?? '');
        return $id > 0 ? $id : 0;
    }
}
