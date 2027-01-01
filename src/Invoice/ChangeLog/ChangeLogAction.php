<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

enum ChangeLogAction: string
{
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
}
