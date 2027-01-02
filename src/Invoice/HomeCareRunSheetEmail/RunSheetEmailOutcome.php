<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareRunSheetEmail;

final readonly class RunSheetEmailOutcome
{
    public function __construct(
        public RunSheetEmailStatus $status,
        public string $message,
    ) {
    }
}
