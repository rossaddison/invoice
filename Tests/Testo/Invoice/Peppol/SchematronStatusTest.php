<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Peppol;

use App\Invoice\Peppol\SchematronLatestRelease;
use App\Invoice\Peppol\SchematronVersion;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\FakeSchematronLatestRelease;
use Yiisoft\Aliases\Aliases;

/**
 * The Schematron status page's two sources: the bundled file's header and
 * the latest GitHub release, kept in a cache so a visitor never waits.
 */
#[Test]
final class SchematronStatusTest
{
    private function root(): string
    {
        $dir = sys_get_temp_dir() . '/schematron-status-'
            . bin2hex(random_bytes(6));
        mkdir($dir . '/resources/peppol', 0777, true);
        return $dir;
    }

    public function theBundledReleaseIsReadFromTheFileHeader(): void
    {
        $root = $this->root();
        $aliases = new Aliases(['@root' => $root]);
        $version = new SchematronVersion($aliases);
        Assert::null($version->bundled()['release']);

        file_put_contents(
            $root . SchematronVersion::FILE,
            "<?xml version=\"1.0\"?>\n<!-- Last update: 2026 November"
            . " release 3.1.0. -->\n<schema/>",
        );
        Assert::same(
            ['release' => '3.1.0', 'last_update' => '2026 November'],
            $version->bundled(),
        );
    }

    public function aVisitorReadsTheSavedAnswerAndNeverAsksGitHub(): void
    {
        $root = $this->root();
        $aliases = new Aliases(['@root' => $root, '@runtime' => $root]);
        $source = new FakeSchematronLatestRelease($aliases, (string) json_encode([
            'tag_name' => 'v3.2.0',
            'published_at' => '2027-05-01T08:00:00Z',
            'html_url' => 'https://example.test/release',
        ]));
        Assert::null($source->latest());
        Assert::true($source->isStale(1000));
        Assert::same(0, $source->downloads);

        $saved = $source->refresh(1000);
        Assert::same('3.2.0', $saved['release'] ?? null);
        Assert::same('2027-05-01', $saved['published'] ?? null);
        Assert::same($saved, $source->latest());
        Assert::false($source->isStale(1000 + 3600));
        Assert::false($source->isStale(1000 + 86399));
        // A day later, to the second, it is stale: a daily cron run at the
        // same time every day must ask again. It is still served unasked.
        Assert::true($source->isStale(1000 + 86400));
        Assert::same($saved, $source->latest());
        Assert::same(1, $source->downloads);
    }

    public function aFailedCheckGivesNullAndIsStaleAfterAnHour(): void
    {
        $root = $this->root();
        $aliases = new Aliases(['@root' => $root, '@runtime' => $root]);
        $source = new FakeSchematronLatestRelease($aliases, false);

        Assert::null($source->refresh(1000));
        Assert::null($source->latest());
        Assert::false($source->isStale(1000 + 3599));
        Assert::true($source->isStale(1000 + 3600));
        Assert::same(1, $source->downloads);
    }

    public function aFailedSaveThrowsAndKeepsTheOldAnswer(): void
    {
        $root = $this->root();
        $aliases = new Aliases(['@root' => $root, '@runtime' => $root]);
        $source = new FakeSchematronLatestRelease($aliases, (string) json_encode([
            'tag_name' => 'v3.2.0',
            'published_at' => '2027-05-01T08:00:00Z',
            'html_url' => 'https://example.test/release',
        ]));
        $source->refresh(1000);
        $file = $root . '/cache/schematron-latest.json';
        $before = (string) file_get_contents($file);

        // A file where the cache folder belongs: nothing can be saved there.
        $blocked = new Aliases(['@root' => $root, '@runtime' => $root . '/x']);
        mkdir($root . '/x');
        file_put_contents($root . '/x/cache', 'a file where a folder belongs');
        $broken = new FakeSchematronLatestRelease($blocked, (string) json_encode([
            'tag_name' => 'v9.9.9',
            'published_at' => '2027-06-01T08:00:00Z',
            'html_url' => 'https://example.test/other',
        ]));
        $thrown = false;
        try {
            $broken->refresh(2000);
        } catch (\RuntimeException) {
            $thrown = true;
        }

        Assert::true($thrown);
        Assert::same($before, (string) file_get_contents($file));
        Assert::same([], (array) glob($root . '/cache/*.tmp'));
    }
}
