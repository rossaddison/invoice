<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ChangeLog;

use App\Invoice\ChangeLog\ChangeLogMasker;
use App\Invoice\ChangeLog\ChangeLogSchema;
use Cycle\ORM\SchemaInterface;
use DateTimeImmutable;
use stdClass;
use Testo\Assert;
use Testo\Test;

#[Test]
final class ChangeLogMaskerTest
{
    public function onlyTheRunAndTheInvoicesAreLoggedByDefault(): void
    {
        Assert::same(
            ChangeLogMasker::LOGGED_ROLES,
            ['categoryPrimary', 'categorySecondary', 'family', 'dwelling', 'inv'],
        );
    }

    public function aSecretFieldIsMaskedButANullOneIsNot(): void
    {
        $masked = ChangeLogMasker::mask('user', [], [
            'passwordHash' => 'virtual-hash',
            'api_key' => null,
            'url_key' => 'virtual-link-key',
            'login' => 'virtual.user',
        ]);

        Assert::same($masked['passwordHash'], ChangeLogMasker::MASK);
        Assert::same($masked['api_key'], null);
        Assert::same($masked['url_key'], ChangeLogMasker::MASK);
        Assert::same($masked['login'], 'virtual.user');
    }

    public function aSettingValueIsMaskedWhenItsKeyLooksSecret(): void
    {
        $secret = ['setting_key' => 'gateway_stripe_secret_key'];
        $plain = ['setting_key' => 'default_list_limit'];

        $hidden = ChangeLogMasker::mask('setting', $secret, ['setting_value' => 'x']);
        $shown = ChangeLogMasker::mask('setting', $plain, ['setting_value' => '15']);
        $nonString = ChangeLogMasker::mask(
            'setting',
            ['setting_key' => 5],
            ['setting_value' => '15'],
        );

        Assert::same($hidden['setting_value'], ChangeLogMasker::MASK);
        Assert::same($shown['setting_value'], '15');
        Assert::same($nonString['setting_value'], '15');
    }

    public function valuesAreMadeIntoPlainScalars(): void
    {
        $masked = ChangeLogMasker::mask('dwelling', [], [
            'when' => new DateTimeImmutable('2027-01-01 10:00:00'),
            'name' => new class {
                public function __toString(): string
                {
                    return 'virtual';
                }
            },
            'other' => new stdClass(),
            'list' => [1, 2],
            'flag' => true,
        ]);

        Assert::same($masked['when'], '2027-01-01 10:00:00');
        Assert::same($masked['name'], 'virtual');
        Assert::same($masked['other'], '[stdClass]');
        Assert::same($masked['list'], '[array]');
        Assert::same($masked['flag'], true);
    }

    public function everyLoggedTableGetsTheListenerWithItsPrimaryKey(): void
    {
        $schema = ChangeLogSchema::withListeners(roles: ['dwelling', 'composite', 'bare', 'odd'], schema: [
            'dwelling' => [
                SchemaInterface::PRIMARY_KEY => 'dwelling_id',
                SchemaInterface::LISTENERS => ['Existing'],
            ],
            'composite' => [SchemaInterface::PRIMARY_KEY => ['a', 'b']],
            'bare' => [SchemaInterface::PRIMARY_KEY => [1]],
            'changeLog' => [SchemaInterface::PRIMARY_KEY => 'id'],
            'embedded:part' => [SchemaInterface::PRIMARY_KEY => 'id'],
            7 => 'not-a-role',
            'odd' => 'not-a-definition',
        ]);

        /** @var array<array-key, mixed> $dwelling */
        $dwelling = $schema['dwelling'];
        /** @var list<mixed> $listeners */
        $listeners = $dwelling[SchemaInterface::LISTENERS];
        Assert::same(count($listeners), 2);
        Assert::same($listeners[0], 'Existing');
        Assert::same(
            $listeners[1],
            [
                \App\Invoice\ChangeLog\ChangeLogListener::class,
                ['primaryKey' => 'dwelling_id'],
            ],
        );
        Assert::same(
            $this->listenerKey($schema, 'composite'),
            'a',
        );
        Assert::same($this->listenerKey($schema, 'bare'), 'id');
        Assert::false(isset($schema['changeLog'][SchemaInterface::LISTENERS]));
        Assert::false(isset($schema['embedded:part'][SchemaInterface::LISTENERS]));
        Assert::same($schema['odd'], 'not-a-definition');
    }

    /**
     * @param array<array-key, mixed> $schema
     */
    private function listenerKey(array $schema, string $role): string
    {
        /** @var array<array-key, mixed> $definition */
        $definition = $schema[$role];
        /** @var list<array{string, array{primaryKey: string}}> $listeners */
        $listeners = $definition[SchemaInterface::LISTENERS];
        return $listeners[0][1]['primaryKey'];
    }
}
