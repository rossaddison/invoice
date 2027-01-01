<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use App\User\UserService;
use Yiisoft\Router\CurrentRoute;

final readonly class ChangeLogActor implements ChangeLogActorInterface
{
    public function __construct(
        private UserService $userService,
        private CurrentRoute $currentRoute,
    ) {
    }

    #[\Override]
    public function userId(): ?int
    {
        return $this->userService->getUser()?->reqId();
    }

    #[\Override]
    public function route(): ?string
    {
        return $this->currentRoute->getName();
    }
}
