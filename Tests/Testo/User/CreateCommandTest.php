<?php

declare(strict_types=1);

namespace Tests\Testo\User;

use App\Auth\Form\SignupForm;
use App\Infrastructure\Persistence\User\User;
use App\Infrastructure\Persistence\UserInv\UserInv;
use App\Invoice\AppConstants;
use App\Invoice\UserInv\UserInvRepository;
use App\User\Console\CreateCommand;
use App\User\UserRepository;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Hydrator\Hydrator;
use Yiisoft\Rbac\Manager;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Validator\Validator;
use Yiisoft\Yii\Console\ExitCode;

/**
 * `php yii user/create` must hold a console-made account to the same rules as the public sign-up form: a login of the
 * allowed length and pattern that is not taken, a valid email that is not taken, and a password of the allowed length.
 * It used to fill the form without validating it, so any value was accepted. The real SignupForm, FormHydrator and
 * Validator are used here, so these are the real rules; only the repositories and the role manager are mocks. All
 * names, emails and passwords are invented.
 */
#[Test]
final class CreateCommandTest
{
    private const int NEW_USER_ID = 5;

    /**
     * @param int $saves how many times the user, its UserInv row and (for an admin) its role are expected to be saved
     * @return array{0: CreateCommand, 1: UserRepository&\Mockery\MockInterface}
     */
    private function command(
        int $saves,
        ?User $loginTaken = null,
        ?User $emailTaken = null,
        bool $expectAdminRole = false,
    ): array {
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $key): string => $key);

        $users = TypedMock::of(UserRepository::class);
        $users->shouldReceive('findByLogin')->andReturn($loginTaken);
        $users->shouldReceive('findByEmail')->andReturn($emailTaken);
        $users->shouldReceive('save')->times($saves)->andReturnUsing(static function (User $user): void {
            (new \ReflectionProperty(User::class, 'id'))->setValue($user, self::NEW_USER_ID);
        });

        $userInvs = TypedMock::of(UserInvRepository::class);
        $userInvs->shouldReceive('save')->times($saves)->with(\Mockery::type(UserInv::class));

        $manager = TypedMock::of(Manager::class);
        if ($expectAdminRole) {
            $manager->shouldReceive('assign')->once()->with(AppConstants::ROLE_ADMIN, self::NEW_USER_ID);
        } else {
            $manager->shouldReceive('assign')->never();
        }

        return [
            new CreateCommand(
                new SignupForm($translator, $users),
                $manager,
                new FormHydrator(new Hydrator(), new Validator()),
                $userInvs,
            ),
            $users,
        ];
    }

    /**
     * @param array<string, string> $arguments
     * @return array{0: int, 1: string} the exit code and everything the command printed
     */
    private function run(CreateCommand $command, array $arguments): array
    {
        $output = new BufferedOutput();
        $code = $command->run(new ArrayInput($arguments + [
            'login' => 'alice.virtual',
            'password' => 'long-enough-1',
            'email' => 'alice@example.test',
        ]), $output);

        return [$code, $output->fetch()];
    }

    public function aValidUserIsCreatedWithItsUserInvRow(): void
    {
        [$command] = $this->command(1);

        [$code, $printed] = $this->run($command, []);

        Assert::same($code, ExitCode::OK);
        Assert::true(str_contains($printed, 'User created'));
    }

    public function anAdminIsAssignedTheAdminRole(): void
    {
        [$command] = $this->command(1, expectAdminRole: true);

        [$code] = $this->run($command, ['isAdmin' => '1']);

        Assert::same($code, ExitCode::OK);
    }

    public function aPasswordThatIsTooShortIsRefusedAndNothingIsSaved(): void
    {
        [$command] = $this->command(0);

        [$code, $printed] = $this->run($command, ['password' => 'short-1']);

        Assert::same($code, ExitCode::DATAERR);
        Assert::true(str_contains($printed, 'password: '));
        Assert::false(str_contains($printed, 'User created'));
    }

    public function aMalformedEmailIsRefusedAndNothingIsSaved(): void
    {
        [$command] = $this->command(0);

        [$code, $printed] = $this->run($command, ['email' => 'not-an-email']);

        Assert::same($code, ExitCode::DATAERR);
        Assert::true(str_contains($printed, 'email: '));
    }

    public function aLoginThePatternDoesNotAllowIsRefused(): void
    {
        [$command] = $this->command(0);

        [$code, $printed] = $this->run($command, ['login' => 'bad login']);

        Assert::same($code, ExitCode::DATAERR);
        Assert::true(str_contains($printed, 'login: '));
        Assert::true(str_contains($printed, 'validator.login.format'));
    }

    public function aLoginThatIsAlreadyTakenIsRefused(): void
    {
        [$command] = $this->command(0, loginTaken: new User('alice.virtual', 'someone@example.test', 'x'));

        [$code, $printed] = $this->run($command, []);

        Assert::same($code, ExitCode::DATAERR);
        Assert::true(str_contains($printed, 'login: validator.user.exist'));
    }

    public function anEmailThatIsAlreadyTakenIsRefused(): void
    {
        [$command] = $this->command(0, emailTaken: new User('someone.else', 'alice@example.test', 'x'));

        [$code, $printed] = $this->run($command, []);

        Assert::same($code, ExitCode::DATAERR);
        Assert::true(str_contains($printed, 'email: validator.user.exist'));
    }

    public function everyMessageOfTheFailingPropertyIsPrinted(): void
    {
        // an invalid email that is also taken has two messages; both are shown
        [$command] = $this->command(0, emailTaken: new User('someone.else', 'not-an-email', 'x'));

        [$code, $printed] = $this->run($command, ['email' => 'not-an-email']);

        Assert::same($code, ExitCode::DATAERR);
        Assert::true(str_contains($printed, 'email: Email is not a valid email address.'));
        Assert::true(str_contains($printed, 'email: validator.user.exist'));
    }

    public function likeThePublicFormItShowsTheFirstFailingPropertyAndSkipsTheLengthRulesAfterIt(): void
    {
        // SignupForm's Length rules are skipOnError: once email has failed the password length is not checked, exactly
        // as on the web sign-up form. The console is in step with it, so only the email fault is printed here.
        [$command] = $this->command(0);

        [$code, $printed] = $this->run($command, ['password' => 'short-1', 'email' => 'not-an-email']);

        Assert::same($code, ExitCode::DATAERR);
        Assert::true(str_contains($printed, 'email: '));
        Assert::false(str_contains($printed, 'password: '));
    }
}
