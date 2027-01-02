<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

/**
 * What putting one logged change back would do, or why it cannot be done.
 * Each field holds the value the record has now, the value it had before the
 * change (which it would get back) and the value the change gave it.
 */
final readonly class ChangeRevertPlan
{
    /**
     * @param array<string, array{
     *     current: bool|int|float|string|null,
     *     old: bool|int|float|string|null,
     *     new: bool|int|float|string|null,
     * }> $fields
     */
    public function __construct(
        public ?ChangeRevertRefusal $refusal = null,
        public string $role = '',
        public string $entityId = '',
        public array $fields = [],
    ) {
    }

    public function isPossible(): bool
    {
        return $this->refusal === null;
    }
}
