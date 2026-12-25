<?php

declare(strict_types=1);

namespace Tests\Testo\Auth;

use App\Auth\SignupFailureReason;
use Testo\Assert;
use Testo\Test;

/**
 * The sign-up failed page names its cause instead of always blaming the
 * email. The reason is one of three fixed query values.
 */
#[Test]
final class SignupFailureReasonTest
{
    public function eachReasonTravelsAsItsOwnQueryValue(): void
    {
        Assert::same(
            SignupFailureReason::Turnstile->queryParameters(),
            ['reason' => 'turnstile'],
        );
        Assert::same(
            SignupFailureReason::Role->queryParameters(),
            ['reason' => 'role'],
        );
        Assert::same(
            SignupFailureReason::Mail->queryParameters(),
            ['reason' => 'mail'],
        );
    }

    public function aKnownValueIsReadBack(): void
    {
        Assert::same(
            SignupFailureReason::fromQuery('mail'),
            SignupFailureReason::Mail,
        );
        Assert::same(
            SignupFailureReason::fromQuery('turnstile'),
            SignupFailureReason::Turnstile,
        );
    }

    public function anythingElseIsNoReason(): void
    {
        Assert::null(SignupFailureReason::fromQuery(null));
        Assert::null(SignupFailureReason::fromQuery(''));
        Assert::null(SignupFailureReason::fromQuery('<script>'));
        Assert::null(SignupFailureReason::fromQuery(['mail']));
    }

    public function onlyTheTurnstileFailureLeavesNoAccount(): void
    {
        Assert::false(SignupFailureReason::Turnstile->createdAnAccount());
        Assert::true(SignupFailureReason::Role->createdAnAccount());
        Assert::true(SignupFailureReason::Mail->createdAnAccount());
    }

    public function everyReasonHasAnEnglishMessage(): void
    {
        /** @var array<string, string> $messages */
        $messages = require dirname(__DIR__, 3) . '/resources/messages/en/app.php';

        foreach (SignupFailureReason::cases() as $reason) {
            $key = $reason->messageKey();
            Assert::true(isset($messages[$key]));
            Assert::true($messages[$key] !== '');
        }
    }
}
