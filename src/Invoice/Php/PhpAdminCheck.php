<?php

declare(strict_types=1);

namespace App\Invoice\Php;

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
        $id = $this->currentUser->getId();
        if ($id === null) {
            return false;
        }
        return array_key_exists(
            AppConstants::ROLE_ADMIN,
            $this->manager->getRolesByUserId($id),
        );
    }
}
