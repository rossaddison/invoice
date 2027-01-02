<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ChangeLog;

use App\Auth\Permissions;
use App\Middleware\AccessChecker;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Router\Group;
use Yiisoft\Router\Route;

/**
 * The change log holds who changed what, so its route asks for edit.inv,
 * which only the admin role holds. Observers hold edit.user.inv, so that
 * permission would let them past the route.
 */
#[Test]
final class ChangeLogRoutePermissionTest
{
    /** @param list<Route|Group> $items */
    private function find(array $items, string $name): ?Route
    {
        foreach ($items as $item) {
            if ($item instanceof Group) {
                /** @var list<Route|Group> $inner */
                $inner = $item->getData('routes');
                $found = $this->find($inner, $name);
                if (null !== $found) {
                    return $found;
                }
            } elseif ($item->getData('name') === $name) {
                return $item;
            }
        }
        return null;
    }

    public function theViewerRouteAsksForEditInv(): void
    {
        /** @var list<Route|Group> $items */
        $items = require dirname(__DIR__, 4) . '/config/common/routes/routes-change-log.php';
        $route = $this->find($items, 'changelog/index');
        Assert::true($route instanceof Route);

        $asked = null;
        $checker = TypedMock::of(AccessChecker::class);
        $checker->shouldReceive('withPermission')->andReturnUsing(
            static function (string $permission) use (&$asked, $checker): AccessChecker {
                $asked = $permission;
                return $checker;
            },
        );
        foreach ($route->getData('enabledMiddlewares') as $middleware) {
            if ($middleware instanceof \Closure) {
                $middleware($checker);
            }
        }

        Assert::same($asked, Permissions::EDIT_INV);
    }
}
