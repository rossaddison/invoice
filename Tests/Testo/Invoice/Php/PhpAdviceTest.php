<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Php;

use App\Invoice\Php\PhpAdvice;
use App\Invoice\Php\PhpStatus;
use App\Invoice\Php\PhpWarningBanner;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\PhpWorld;

/**
 * What the application reads from composer.json and the cached answer of
 * php.net, the warning an administrator is given, the admin check and the
 * banner itself.
 */
#[Test]
final class PhpAdviceTest
{
    private const string REQUIRE = '{"php":"8.4 - 9.0","ext-json":"*",'
        . '"ext-zend-opcache":"*","vendor/pkg":"1.0"}';

    private function world(string $require = self::REQUIRE): PhpWorld
    {
        [$active, $states] = PhpWorld::answer('2099-01-01', '2099-12-31');
        return new PhpWorld($require, $active, $states);
    }

    public function theMinimumAndTheExtensionsComeFromComposerJson(): void
    {
        $advice = $this->world()->advice->advice();
        Assert::same($advice['minimum'], '8.4');
        Assert::same(
            array_column($advice['extensions'], 'name'),
            ['json', 'zend-opcache', 'pcov', 'xdebug'],
        );
        Assert::same($advice['missing'], []);
        Assert::same($advice['checked'], null);
    }

    public function anExtensionComposerNamesDifferentlyIsFoundByPhpsName(): void
    {
        $rows = $this->world()->advice->advice()['extensions'];
        Assert::same($rows[1]['loaded'], extension_loaded('Zend OPcache'));
    }

    public function aMissingExtensionIsNamed(): void
    {
        $advice = $this->world('{"php":"8.4","ext-not-a-real-one":"*"}')
            ->advice->advice();
        Assert::same($advice['missing'], ['not-a-real-one']);
        Assert::same(
            PhpAdvice::warningKey($advice['verdict'], $advice['missing']),
            'php.banner.extensions',
        );
    }

    public function anUnreadableComposerJsonLeavesNoMinimumAndNoExtensions(): void
    {
        $world = $this->world();
        $world->advice->advice();
        $other = new PhpWorld('"nonsense"', false, false);
        $advice = $other->advice->advice();
        Assert::same($advice['minimum'], '0.0');
        Assert::same($advice['missing'], []);
    }

    public function theVerdictUsesTheCachedAnswerAndTodaysDate(): void
    {
        $world = $this->world();
        $world->releases->refresh(1000);
        $current = $world->advice->advice(PHP_VERSION, '2026-01-01');
        Assert::same($current['verdict'], PhpStatus::CURRENT);
        Assert::same($current['checked'], 1000);
        $late = $world->advice->advice(PHP_VERSION, '2099-06-01');
        Assert::same($late['verdict'], PhpStatus::SECURITY_ONLY);
        $dead = $world->advice->advice(PHP_VERSION, '2100-06-01');
        Assert::same($dead['verdict'], PhpStatus::END_OF_LIFE);
    }

    public function noAnswerYetIsUnknownAndAsksNobody(): void
    {
        $world = new PhpWorld(self::REQUIRE, false, false);
        Assert::same($world->advice->advice()['verdict'], PhpStatus::UNKNOWN);
        Assert::same($world->releases->downloads(), 0);
    }

    public function onlyAStaleAnswerIsAskedFor(): void
    {
        $world = $this->world();
        $world->advice->refreshIfStale(1000);
        Assert::same($world->releases->downloads(), 2);
        $world->advice->refreshIfStale(1500);
        Assert::same($world->releases->downloads(), 2);
        $world->advice->refreshIfStale(1000 + 86401);
        Assert::same($world->releases->downloads(), 4);
        Assert::true($world->advice->refresh(5000));
    }

    public function aFailedRefreshIsReported(): void
    {
        $world = new PhpWorld(self::REQUIRE, false, false);
        Assert::false($world->advice->refresh(1));
    }

    public function aFailedRefreshIsNotReportedAsSuccessWhenAnAnswerIsKept(): void
    {
        [$active, $states] = PhpWorld::answer('2099-01-01', '2099-12-31');
        $world = new PhpWorld(self::REQUIRE, $active, $states);
        Assert::true($world->advice->refresh(1000));

        $world->releases->unreachable = true;
        Assert::false($world->advice->refresh(5000));
        // The kept answer is still what advice() shows.
        Assert::same($world->advice->advice()['checked'], 1000);
    }

    public function aSaveThatFailsIsReportedAndNotThrown(): void
    {
        [$active, $states] = PhpWorld::answer('2099-01-01', '2099-12-31');
        $world = new PhpWorld(self::REQUIRE, $active, $states);
        $world->releases->failReplace = true;

        Assert::false($world->advice->refresh(1000));
        // A page that refreshes when stale must not fail either.
        $world->advice->refreshIfStale(1000);
        Assert::same($world->advice->advice()['checked'], null);
    }

    public function theWarningFollowsTheVerdict(): void
    {
        Assert::same(
            PhpAdvice::warningKey(PhpStatus::END_OF_LIFE, []),
            'php.banner.end-of-life',
        );
        Assert::same(
            PhpAdvice::warningKey(PhpStatus::BELOW_MINIMUM, []),
            'php.banner.below-minimum',
        );
        Assert::same(
            PhpAdvice::warningKey(PhpStatus::PATCH, []),
            'php.banner.patch',
        );
        Assert::same(PhpAdvice::warningKey(PhpStatus::CURRENT, []), null);
        Assert::same(PhpAdvice::warningKey(PhpStatus::SECURITY_ONLY, []), null);
        Assert::same(PhpAdvice::warningKey(PhpStatus::UNKNOWN, []), null);
    }

    public function onlyAnAdministratorIsAdmin(): void
    {
        Assert::true(PhpWorld::admin(true)->isAdmin());
        Assert::false(PhpWorld::admin(false)->isAdmin());
        Assert::false(PhpWorld::admin(true, null)->isAdmin());
    }

    public function theBannerIsEmptyWithoutAWarningAndEncodedWithOne(): void
    {
        Assert::same(PhpWarningBanner::html(null, '/php-status', 'PHP'), '');
        $html = PhpWarningBanner::html('A & <b>', '/php-status', 'PHP status');
        Assert::true(str_contains($html, 'A &amp; &lt;b&gt;'));
        Assert::true(str_contains($html, '<a href="/php-status">PHP status</a>'));
        Assert::true(str_contains($html, 'alert-danger'));
    }
}
