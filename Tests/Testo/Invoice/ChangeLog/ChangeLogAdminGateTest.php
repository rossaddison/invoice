<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ChangeLog;

use App\Infrastructure\Persistence\Identity\Identity;
use App\User\UserRepository;
use App\User\UserService;
use App\Invoice\ChangeLog\ChangeLogListener;
use App\Invoice\ChangeLog\ChangeLogSchema;
use App\Invoice\UserInv\UserInvRepository;
use Cycle\ORM\Schema;
use Cycle\ORM\SchemaInterface;
use Cycle\Schema\Provider\SchemaProviderInterface;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Access\AccessCheckerInterface;
use Yiisoft\Rbac\Manager;
use Yiisoft\Rbac\Role;
use Yiisoft\Session\SessionInterface;
use Yiisoft\User\CurrentUser;
use Yiisoft\User\Guest\GuestIdentity;

/**
 * The page is for administrators only, and the schema override in
 * config/common/di/cycle.php hands the listener to the logged tables.
 * Virtual data only.
 */
#[Test]
final class ChangeLogAdminGateTest
{
    /**
     * @param list<string> $roles the roles the signed-in user holds
     */
    private function service(?int $userId, array $roles): UserService
    {
        $identity = new GuestIdentity();
        if ($userId !== null) {
            $identity = TypedMock::of(Identity::class);
            $identity->shouldReceive('getUserId')->andReturn($userId);
            $identity->shouldReceive('getId')->andReturn((string) ($userId + 90));
        }
        $current = TypedMock::of(CurrentUser::class);
        $current->shouldReceive('getIdentity')->andReturn($identity);
        $manager = TypedMock::of(Manager::class);
        $roleList = array_map(static fn (string $n): Role => new Role($n), $roles);
        $lookup = $manager->shouldReceive('getRolesByUserId');
        $lookup->with($userId)->andReturn($roleList);

        return new UserService(
            $current,
            TypedMock::of(UserRepository::class),
            TypedMock::of(AccessCheckerInterface::class),
            TypedMock::of(SessionInterface::class),
            TypedMock::of(UserInvRepository::class),
            $manager,
        );
    }

    public function anAdministratorPasses(): void
    {
        Assert::true($this->service(4, ['admin'])->isCurrentUserAdmin());
    }

    public function anObserverIsNotAnAdministrator(): void
    {
        Assert::false($this->service(5, ['observer'])->isCurrentUserAdmin());
    }

    public function nobodySignedInIsNotAnAdministrator(): void
    {
        Assert::false($this->service(null, [])->isCurrentUserAdmin());
    }

    public function theContainerSchemaCarriesTheListenerOnTheLoggedTables(): void
    {
        /** @var array<string, callable(SchemaProviderInterface): Schema> $defs */
        $defs = require dirname(__DIR__, 4) . '/config/common/di/cycle.php';
        $build = $defs[SchemaInterface::class];
        $provider = TypedMock::of(SchemaProviderInterface::class);
        $provider->shouldReceive('read')->andReturn([
            'dwelling' => [SchemaInterface::PRIMARY_KEY => 'id'],
            'setting' => [SchemaInterface::PRIMARY_KEY => 'id'],
        ]);

        $schema = $build($provider);

        $wanted = [[ChangeLogListener::class, ['primaryKey' => 'id']]];
        $found = json_encode($schema->define('dwelling', SchemaInterface::LISTENERS));
        Assert::same($found, json_encode($wanted));
        Assert::same($schema->define('setting', SchemaInterface::LISTENERS), null);
    }

    public function aPrimaryKeyThatIsNeitherAStringNorAListFallsBackToId(): void
    {
        $schema = ChangeLogSchema::withListeners(
            ['dwelling' => [SchemaInterface::PRIMARY_KEY => 5]],
            ['dwelling'],
        );

        $json = (string) json_encode($schema['dwelling']);
        Assert::true(str_contains($json, '"primaryKey":"id"'));
    }
}
