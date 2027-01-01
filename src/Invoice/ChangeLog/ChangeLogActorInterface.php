<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

/**
 * Who made the request being logged, and through which route.
 */
interface ChangeLogActorInterface
{
    /**
     * @return int|null null for a guest or a system action
     */
    public function userId(): ?int;

    public function route(): ?string;
}
