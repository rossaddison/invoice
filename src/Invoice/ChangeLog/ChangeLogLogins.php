<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use App\User\UserRepository;

/**
 * The login of each person in the log, looked up once per person, for the
 * Who column and the Who filter. A user who has been deleted since maps to
 * an empty string, which the view shows as "Deleted user".
 */
final class ChangeLogLogins
{
    /**
     * @param list<int> $userIds
     * @return array<int, string> login per user id
     */
    public static function forIds(array $userIds, UserRepository $users): array
    {
        $logins = [];
        foreach ($userIds as $id) {
            $logins[$id] = $users->findByPK($id)?->getLogin() ?? '';
        }
        return $logins;
    }
}
