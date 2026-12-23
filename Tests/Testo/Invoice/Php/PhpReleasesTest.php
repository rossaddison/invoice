<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Php;

use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\FakePhpReleases;
use Yiisoft\Aliases\Aliases;

/**
 * What php.net says is read, kept in a cache file, and never fetched by
 * cached().
 */
#[Test]
final class PhpReleasesTest
{
    private const string ACTIVE = '{"8":{"8.5":{"version":"8.5.14"},'
        . '"8.4":{"version":"8.4.29"}}}';

    private const string STATES = '{"8":{"8.5":{"state":"stable",'
        . '"active_support_end":"2027-12-31T00:00:00+00:00",'
        . '"security_support_end":"2029-12-31T00:00:00+00:00"},'
        . '"8.4":{"state":"stable",'
        . '"active_support_end":"2026-12-31T00:00:00+00:00",'
        . '"security_support_end":"2028-12-31T00:00:00+00:00"},'
        . '"8.0":{"state":"eol"}}}';

    private string $dir = '';

    private function fake(
        string|false $active,
        string|false $states,
    ): FakePhpReleases {
        $this->dir = $this->dir !== '' ? $this->dir
            : sys_get_temp_dir() . '/php-releases-' . uniqid();
        return new FakePhpReleases(
            new Aliases(['@runtime' => $this->dir]),
            $active,
            $states,
        );
    }

    public function aRefreshReadsTheBranchesAndTheirDates(): void
    {
        $this->dir = '';
        $releases = $this->fake(self::ACTIVE, self::STATES);
        $found = $releases->refresh(1000);
        Assert::same($found['checked'] ?? 0, 1000);
        Assert::same(array_keys($found['branches'] ?? []), ['8.5', '8.4']);
        Assert::same($found['branches']['8.4']['latest'] ?? '', '8.4.29');
        Assert::same(
            $found['branches']['8.4']['security_end'] ?? '',
            '2028-12-31',
        );
        Assert::same($releases->downloads(), 2);
    }

    public function theAnswerIsKeptAndCachedNeverAsksPhpNet(): void
    {
        $this->dir = '';
        $releases = $this->fake(self::ACTIVE, self::STATES);
        Assert::same($releases->cached(), null);
        $releases->refresh(1000);
        $downloads = $releases->downloads();
        $again = $releases->cached();
        Assert::same($again['branches']['8.5']['latest'] ?? '', '8.5.14');
        Assert::same($releases->downloads(), $downloads);
    }

    public function theCacheIsStaleAfterADay(): void
    {
        $this->dir = '';
        $releases = $this->fake(self::ACTIVE, self::STATES);
        Assert::true($releases->isStale(1000));
        $releases->refresh(1000);
        Assert::false($releases->isStale(1000 + 86400));
        Assert::true($releases->isStale(1000 + 86401));
    }

    public function aFailedRefreshKeepsWhatWasKept(): void
    {
        $this->dir = '';
        $this->fake(self::ACTIVE, self::STATES)->refresh(1000);
        $down = $this->fake(false, false);
        $kept = $down->refresh(5000);
        Assert::same($kept['checked'] ?? 0, 1000);
        Assert::same($down->cached()['checked'] ?? 0, 1000);
    }

    public function aFailedRefreshWithNothingKeptGivesNothing(): void
    {
        $this->dir = '';
        Assert::same($this->fake(false, self::STATES)->refresh(1), null);
        Assert::same($this->fake('not json', 'x')->refresh(1), null);
        Assert::same($this->fake('{}', '{}')->refresh(1), null);
    }

    public function anUnreadableCacheFileIsIgnored(): void
    {
        $this->dir = '';
        $releases = $this->fake(self::ACTIVE, self::STATES);
        mkdir($this->dir . '/cache', 0777, true);
        $file = $this->dir . '/cache/php-releases.json';
        file_put_contents($file, '{"checked":"x"}');
        Assert::same($releases->cached(), null);
        file_put_contents(
            $file,
            '{"checked":1,"branches":{"8.4":{"state":"x"},'
            . '"8.5":{"latest":"8.5.1"}}}',
        );
        Assert::same(array_keys($releases->cached()['branches'] ?? []), ['8.5']);
    }
}
