<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareInvitation;

use Testo\Assert;
use Testo\Test;
use Yiisoft\Router\Group;
use Yiisoft\Router\Route;

/**
 * Pins how the invitation routes are protected: the customer's link is public but rate limited, and every staff
 * action sits in the invoice group behind the invite.customer permission.
 */
#[Test]
final class HomeCareInvitationRoutesTest
{
    private const array STAFF = [
        'homecareinvite/index', 'homecareinvite/streets', 'homecareinvite/houses', 'homecareinvite/invite',
        'homecareinvite/view', 'homecareinvite/inPerson', 'homecareinvite/send', 'homecareinvite/sendSms', 'homecareinvite/sendInvoice',
        'homecareinvite/retryInvoice', 'homecareinvite/renew', 'homecareinvite/cancel',
    ];

    /** @return list<Route|Group> */
    private function routes(): array
    {
        /** @var list<Route|Group> $routes */
        $routes = require dirname(__DIR__, 4) . '/config/common/routes/routes-inv.php';
        return $routes;
    }

    /** @return array<string, Route> */
    private function staffRoutes(): array
    {
        $byName = [];
        foreach ($this->routes() as $item) {
            if (!$item instanceof Group) {
                continue;
            }
            /** @var list<Route> $inside */
            $inside = $item->getData('routes');
            foreach ($inside as $route) {
                $name = $route->getData('name');
                if (str_starts_with($name, 'homecareinvite/')) {
                    $byName[$name] = $route;
                }
            }
        }
        return $byName;
    }

    public function theCustomersLinkIsPublicWithTheGlobalAndPerIpLimiters(): void
    {
        $confirm = null;
        foreach ($this->routes() as $item) {
            if ($item instanceof Route && 'homecareinvite/confirm' === $item->getData('name')) {
                $confirm = $item;
            }
        }

        Assert::true($confirm instanceof Route);
        // action + global limiter + per-IP limiter
        Assert::same(count($confirm->getData('enabledMiddlewares')), 3);
        Assert::same($confirm->getData('methods'), ['GET', 'POST']);
    }

    public function everyStaffActionIsInTheInvoiceGroup(): void
    {
        $found = array_keys($this->staffRoutes());
        sort($found);
        $expected = self::STAFF;
        sort($expected);

        Assert::same($found, $expected);
    }

    public function everyStaffActionChecksAPermissionAndTheOnesThatChangeThingsArePostOnly(): void
    {
        foreach ($this->staffRoutes() as $name => $route) {
            // the action plus the permission check
            Assert::same(count($route->getData('enabledMiddlewares')), 2, $name);
        }
        foreach (['homecareinvite/send', 'homecareinvite/sendSms', 'homecareinvite/sendInvoice', 'homecareinvite/retryInvoice', 'homecareinvite/renew', 'homecareinvite/cancel'] as $name) {
            Assert::same($this->staffRoutes()[$name]->getData('methods'), ['POST'], $name);
        }
    }
}
