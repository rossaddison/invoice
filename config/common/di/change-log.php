<?php

declare(strict_types=1);

use App\Invoice\ChangeLog\ChangeLogActor;
use App\Invoice\ChangeLog\ChangeLogActorInterface;

return [
    ChangeLogActorInterface::class => ChangeLogActor::class,
];
