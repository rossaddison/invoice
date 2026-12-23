<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

use App\Infrastructure\Persistence\Identity\Identity;
use App\Invoice\Php\PhpAdminCheck;
use App\Invoice\Php\PhpAdvice;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Rbac\Manager;
use Yiisoft\User\CurrentUser;

/**
 * Builds the PHP status classes over a temporary application root and a
 * releases fake, so no test reaches php.net or reads the real
 * composer.json.
 */
final class PhpWorld
{
    public FakePhpReleases $releases;

    public PhpAdvice $advice;

    public function __construct(
        string $composerRequire,
        string|false $active,
        string|false $states,
    ) {
        $dir = sys_get_temp_dir() . '/php-world-' . bin2hex(random_bytes(6));
        mkdir($dir);
        file_put_contents(
            $dir . '/composer.json',
            '{"require":' . $composerRequire . '}',
        );
        $aliases = new Aliases(['@root' => $dir, '@runtime' => $dir]);
        $this->releases = new FakePhpReleases($aliases, $active, $states);
        $this->advice = new PhpAdvice($aliases, $this->releases);
    }

    /**
     * Releases for the PHP running these tests: its branch, newest patch
     * equal to it, supported until the given dates.
     *
     * @return array{0: string, 1: string}
     */
    public static function answer(string $activeEnd, string $securityEnd): array
    {
        $branch = implode('.', array_slice(explode('.', PHP_VERSION), 0, 2));
        $major = explode('.', $branch)[0];
        $active = '{"' . $major . '":{"' . $branch . '":{"version":"'
            . PHP_VERSION . '"}}}';
        $states = '{"' . $major . '":{"' . $branch . '":{"state":"stable",'
            . '"active_support_end":"' . $activeEnd . 'T00:00:00+00:00",'
            . '"security_support_end":"' . $securityEnd
            . 'T00:00:00+00:00"}}}';
        return [$active, $states];
    }

    /**
     * The identity row's id (what CurrentUser::getId() gives) is made to
     * differ from the user id (7): roles are only found for the user id.
     */
    public static function admin(
        bool $isAdmin,
        ?int $userId = 7,
    ): PhpAdminCheck {
        $identity = TypedMock::of(Identity::class);
        $identity->shouldReceive('getUserId')->andReturn($userId);
        $currentUser = TypedMock::of(CurrentUser::class);
        $currentUser->shouldReceive('getId')->andReturn('99');
        $currentUser->shouldReceive('getIdentity')->andReturn($identity);
        $manager = TypedMock::of(Manager::class);
        $roles = $isAdmin ? ['admin'] : ['observer'];
        $manager->shouldReceive('getRolesByUserId')->with(7)->andReturn(
            array_fill_keys($roles, new \stdClass()),
        );
        return new PhpAdminCheck($currentUser, $manager);
    }
}
