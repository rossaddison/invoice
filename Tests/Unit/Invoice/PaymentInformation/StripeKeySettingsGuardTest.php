<?php

declare(strict_types=1);

namespace Tests\Unit\Invoice\PaymentInformation;

use App\Invoice\PaymentInformation\Service\StripeKeyMessage;
use App\Invoice\PaymentInformation\Service\StripeKeySettingsGuard;
use PHPUnit\Framework\TestCase;

/**
 * The Settings form posts every setting on each save, and an empty password field means "leave unchanged", so
 * the guard only judges keys that really changed, against the key that stays in force beside them. All keys
 * here are invented placeholders. Messages are translation keys; each one must exist in the English messages.
 */
final class StripeKeySettingsGuardTest extends TestCase
{
    private const string SECRET = StripeKeySettingsGuard::SECRET_KEY;
    private const string PUBLISHABLE = StripeKeySettingsGuard::PUBLISHABLE_KEY;

    /** @param list<StripeKeyMessage> $messages */
    private static function keys(array $messages): array
    {
        return array_map(static fn (StripeKeyMessage $m): string => $m->key, $messages);
    }

    public function testNothingChangedIsAccepted(): void
    {
        $check = StripeKeySettingsGuard::check(
            [self::SECRET => 'sk_test_abc', self::PUBLISHABLE => 'pk_test_abc'],
            'sk_test_abc',
            'pk_test_abc',
        );

        self::assertSame([], $check->rejectedKeys);
        self::assertSame([], $check->errors);
        self::assertSame([], $check->warnings);
    }

    public function testEmptyPasswordFieldsMeanUnchanged(): void
    {
        $check = StripeKeySettingsGuard::check([self::SECRET => '', self::PUBLISHABLE => ''], 'sk_live_abc', 'pk_test_abc');

        self::assertSame([], $check->rejectedKeys);
        self::assertSame([], $check->errors);
        self::assertSame([], $check->warnings);
    }

    public function testAMatchingTestPairIsAcceptedWithoutWarning(): void
    {
        $check = StripeKeySettingsGuard::check(
            [self::SECRET => 'sk_test_new', self::PUBLISHABLE => 'pk_test_new'],
            '',
            '',
        );

        self::assertSame([], $check->rejectedKeys);
        self::assertSame([], $check->errors);
        self::assertSame([], $check->warnings);
    }

    public function testASecretKeyForADifferentModeThanTheStoredPublishableKeyIsRejected(): void
    {
        $check = StripeKeySettingsGuard::check([self::SECRET => 'sk_live_new', self::PUBLISHABLE => 'pk_test_old'], '', 'pk_test_old');

        self::assertSame([self::SECRET], $check->rejectedKeys);
        self::assertSame(['stripe.keys.mode.mismatch'], self::keys($check->errors));
        self::assertSame(['stripe.key.mode.live', 'stripe.key.mode.test'], $check->errors[0]->argKeys);
        self::assertSame([], $check->warnings);
    }

    public function testAPublishableKeyForADifferentModeThanTheStoredSecretKeyIsRejected(): void
    {
        $check = StripeKeySettingsGuard::check([self::SECRET => '', self::PUBLISHABLE => 'pk_live_new'], 'sk_test_old', '');

        self::assertSame([self::PUBLISHABLE], $check->rejectedKeys);
        self::assertSame(['stripe.keys.mode.mismatch'], self::keys($check->errors));
        self::assertSame(['stripe.key.mode.test', 'stripe.key.mode.live'], $check->errors[0]->argKeys);
    }

    public function testBothChangedKeysAreRejectedWhenTheyDisagree(): void
    {
        $check = StripeKeySettingsGuard::check(
            [self::SECRET => 'sk_live_new', self::PUBLISHABLE => 'pk_test_new'],
            'sk_test_old',
            'pk_test_old',
        );

        self::assertEqualsCanonicalizing([self::SECRET, self::PUBLISHABLE], $check->rejectedKeys);
    }

    public function testAPublishableKeyPastedIntoTheSecretFieldIsRejected(): void
    {
        $check = StripeKeySettingsGuard::check([self::SECRET => 'pk_test_new'], '', '');

        self::assertSame([self::SECRET], $check->rejectedKeys);
        self::assertSame(['stripe.key.secret.invalid'], self::keys($check->errors));
    }

    public function testASecretKeyPastedIntoThePublishableFieldIsRejected(): void
    {
        $check = StripeKeySettingsGuard::check([self::PUBLISHABLE => 'sk_test_new'], '', '');

        self::assertSame([self::PUBLISHABLE], $check->rejectedKeys);
        self::assertSame(['stripe.key.publishable.invalid'], self::keys($check->errors));
    }

    public function testSomethingThatIsNotAStripeKeyIsRejected(): void
    {
        $check = StripeKeySettingsGuard::check([self::SECRET => 'not-a-key'], '', '');

        self::assertSame([self::SECRET], $check->rejectedKeys);
    }

    public function testARestrictedKeyIsAcceptedAsASecretKey(): void
    {
        $check = StripeKeySettingsGuard::check([self::SECRET => 'rk_test_new'], '', 'pk_test_old');

        self::assertSame([], $check->rejectedKeys);
        self::assertSame([], $check->errors);
    }

    public function testAMatchingLivePairIsAcceptedButWarned(): void
    {
        $check = StripeKeySettingsGuard::check(
            [self::SECRET => 'sk_live_new', self::PUBLISHABLE => 'pk_live_new'],
            'sk_test_old',
            'pk_test_old',
        );

        self::assertSame([], $check->rejectedKeys);
        self::assertSame([], $check->errors);
        self::assertSame(['stripe.key.live.saved'], self::keys($check->warnings));
    }

    public function testAStoredLiveKeyThatIsResubmittedUnchangedIsNotWarnedAgain(): void
    {
        $check = StripeKeySettingsGuard::check(
            [self::SECRET => 'sk_live_old', self::PUBLISHABLE => 'pk_live_old'],
            'sk_live_old',
            'pk_live_old',
        );

        self::assertSame([], $check->warnings);
    }

    public function testSurroundingWhitespaceIsIgnored(): void
    {
        $check = StripeKeySettingsGuard::check([self::SECRET => "  sk_test_new \n"], '', 'pk_test_old');

        self::assertSame([], $check->rejectedKeys);
        self::assertSame([], $check->errors);
    }

    public function testARejectedKeyDoesNotAlsoProduceALiveWarning(): void
    {
        $check = StripeKeySettingsGuard::check([self::SECRET => 'sk_live_new'], '', 'pk_test_old');

        self::assertSame([self::SECRET], $check->rejectedKeys);
        self::assertSame([], $check->warnings);
    }

    public function testEveryMessageKeyTheGuardCanReturnExistsInTheEnglishMessages(): void
    {
        /** @var array<string, string> $english */
        $english = require dirname(__DIR__, 4) . '/resources/messages/en/app.php';

        $keys = [];
        foreach ([
            StripeKeySettingsGuard::check([self::SECRET => 'x'], '', ''),
            StripeKeySettingsGuard::check([self::PUBLISHABLE => 'x'], '', ''),
            StripeKeySettingsGuard::check([self::SECRET => 'sk_live_a'], '', 'pk_test_a'),
            StripeKeySettingsGuard::check([self::SECRET => 'sk_test_a'], '', 'pk_live_a'),
            StripeKeySettingsGuard::check([self::SECRET => 'sk_live_a', self::PUBLISHABLE => 'pk_live_a'], '', ''),
        ] as $check) {
            foreach ([...$check->errors, ...$check->warnings] as $message) {
                $keys[] = $message->key;
                array_push($keys, ...$message->argKeys);
            }
        }

        self::assertNotSame([], $keys);
        foreach (array_unique($keys) as $key) {
            self::assertArrayHasKey($key, $english, "English messages lack '$key'");
        }
        self::assertArrayHasKey('stripe.key.mode.unknown', $english);
    }
}
