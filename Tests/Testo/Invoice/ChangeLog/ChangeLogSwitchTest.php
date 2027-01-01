<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ChangeLog;

use App\Invoice\ChangeLog\ChangeLogSwitch;
use Cycle\ORM\Schema;
use Cycle\ORM\SchemaInterface;
use Cycle\Schema\Provider\SchemaProviderInterface;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;

/**
 * CHANGE_LOG=0 in .env turns the change log off without a deploy.
 */
#[Test]
final class ChangeLogSwitchTest
{
    public function theLogIsOnUnlessSwitchedOff(): void
    {
        Assert::true(ChangeLogSwitch::isOn([]));
        Assert::true(ChangeLogSwitch::isOn(['CHANGE_LOG' => '']));
        Assert::true(ChangeLogSwitch::isOn(['CHANGE_LOG' => '1']));
        Assert::true(ChangeLogSwitch::isOn(['CHANGE_LOG' => 'yes']));
        Assert::true(ChangeLogSwitch::isOn(['CHANGE_LOG' => 0]));
    }

    public function zeroFalseOffAndNoSwitchItOffInAnyCase(): void
    {
        foreach (['0', 'false', 'FALSE', 'off', ' Off ', 'no'] as $value) {
            Assert::false(ChangeLogSwitch::isOn(['CHANGE_LOG' => $value]));
        }
    }

    public function whenOffTheContainerSchemaHasNoListener(): void
    {
        /** @var array<string, callable(SchemaProviderInterface): Schema> $defs */
        $defs = require dirname(__DIR__, 4) . '/config/common/di/cycle.php';
        $provider = TypedMock::of(SchemaProviderInterface::class);
        $provider->shouldReceive('read')->andReturn([
            'dwelling' => [SchemaInterface::PRIMARY_KEY => 'id'],
        ]);
        $before = $_ENV['CHANGE_LOG'] ?? null;

        try {
            $_ENV['CHANGE_LOG'] = '0';
            $off = $defs[SchemaInterface::class]($provider);
            unset($_ENV['CHANGE_LOG']);
            $on = $defs[SchemaInterface::class]($provider);
        } finally {
            unset($_ENV['CHANGE_LOG']);
            $before === null ? null : $_ENV['CHANGE_LOG'] = $before;
        }

        Assert::same($off->define('dwelling', SchemaInterface::LISTENERS), null);
        $listeners = json_encode($on->define('dwelling', SchemaInterface::LISTENERS));
        Assert::same(substr_count((string) $listeners, 'primaryKey'), 1);
    }
}
