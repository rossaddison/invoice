<?php

declare(strict_types=1);

namespace App\Invoice\Helpers\Sms;

final class SmsSendResult
{
    public function __construct(
        public readonly bool $sent,
        public readonly ?string $messageId,
        public readonly ?string $error,
    ) {
    }
}
