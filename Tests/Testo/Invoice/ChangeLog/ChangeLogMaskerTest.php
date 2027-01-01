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

        $dwelling = (string) json_encode($schema['dwelling']);
        Assert::same(substr_count($dwelling, 'primaryKey'), 1);
        Assert::true(str_contains($dwelling, '"Existing"'));
        Assert::true(str_contains($dwelling, '"primaryKey":"dwelling_id"'));
        Assert::same($this->listenerKey($schema, 'composite'), 'a');
        Assert::same($this->listenerKey($schema, 'bare'), 'id');
        $skipped = (string) json_encode($schema['changeLog']);
        Assert::false(str_contains($skipped, 'primaryKey'));
        $embedded = (string) json_encode($schema['embedded:part']);
        Assert::false(str_contains($embedded, 'primaryKey'));
        Assert::same($schema['odd'], 'not-a-definition');
    }

    /**
     * The Cycle schema is heterogeneous by design, hence the loose array.
     *
     * @param array<array-key, mixed> $schema
     */
    private function listenerKey(array $schema, string $role): string
    {
        $json = (string) json_encode($schema[$role]);
        $found = preg_match('/"primaryKey":"([^"]*)"/', $json, $match);

        return $found === 1 ? $match[1] : '';
    }
}
