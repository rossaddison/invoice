<?php

declare(strict_types=1);

namespace App\Invoice\Php;

use App\Infrastructure\Persistence\Identity\Identity;
use App\Invoice\AppConstants;
use Yiisoft\Rbac\Manager;
use Yiisoft\User\CurrentUser;

/**
 * Whether the signed in user holds the administrator role.
 */
class PhpAdminCheck
{
    public function __construct(
        private readonly CurrentUser $currentUser,
        private readonly Manager $manager,
    ) {
    }

    public function isAdmin(): bool
    {
        // CurrentUser::getId() is the identity row's id, not the user's;
        // roles belong to the user (see UserService::resolveUserId()).
        $identity = $this->currentUser->getIdentity();
        $userId = $identity instanceof Identity
            ? $identity->getUserId()
            : null;
        if ($userId === null) {
            return false;
        }
        return array_key_exists(
            AppConstants::ROLE_ADMIN,
            $this->manager->getRolesByUserId($userId),
        );
    }
}
