<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use App\Infrastructure\Persistence\ChangeLog\ChangeLog;
use App\User\UserRepository;
use Yiisoft\Data\Paginator\OffsetPaginator;

/**
 * The login name for each user id on one page of the log, looked up once
 * per user. A user deleted since is simply absent from the map.
 */
final class ChangeLogLogins
{
    /**
     * @param OffsetPaginator<array-key, array|object> $paginator
     * @return array<int, string> login per user id; a user who no longer
     *     exists maps to an empty string, which the view shows as deleted
     */
    public static function for(
        OffsetPaginator $paginator,
        UserRepository $users,
    ): array {
        $logins = [];
        /** @var ChangeLog $row */
        foreach ($paginator->read() as $row) {
            $id = $row->getUserId();
            if ($id !== null && !isset($logins[$id])) {
                $logins[$id] = $users->findByPK($id)?->getLogin() ?? '';
            }
        }
        return $logins;
    }
}
