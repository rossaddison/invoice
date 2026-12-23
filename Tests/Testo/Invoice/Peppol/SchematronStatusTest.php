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
        // A day later it is stale, but is still served without a download.
        Assert::true($source->isStale(1000 + 86401));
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
        Assert::false($source->isStale(1000 + 3000));
        Assert::true($source->isStale(1000 + 3601));
        Assert::same(1, $source->downloads);
    }
}
