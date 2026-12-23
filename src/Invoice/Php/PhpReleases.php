<?php

declare(strict_types=1);

namespace App\Invoice\Php;

use Yiisoft\Aliases\Aliases;

/**
 * What php.net says about the supported PHP branches: the newest patch of
 * each and when its support ends. The answer is kept in a cache file.
 * cached() never touches the network, so a page view or a menu never
 * waits on php.net; refresh() does, and is called by the console command
 * and by an administrator opening the status page.
 *
 * @psalm-type Branch = array{
 *     latest: string,
 *     state: string,
 *     active_end: string,
 *     security_end: string,
 * }
 * @psalm-type Releases = array{
 *     checked: int,
 *     branches: array<string, Branch>,
 * }
 */
class PhpReleases
{
    public const string ACTIVE_URL = 'https://www.php.net/releases/active.php';

    public const string STATES_URL = 'https://www.php.net/releases/states.php';

    public const int KEEP = 86400;

    public function __construct(private readonly Aliases $aliases)
    {
    }

    /**
     * What was last found, however old; null when nothing was ever found.
     *
     * @return Releases|null
     */
    public function cached(): ?array
    {
        $file = $this->file();
        $raw = is_file($file) ? file_get_contents($file) : false;
        $data = $raw === false ? null : json_decode($raw, true);
        if (!is_array($data) || !is_int($data['checked'] ?? null)) {
            return null;
        }
        $branches = $this->rows($data['branches'] ?? null);
        return $branches !== []
            ? [
                'checked' => $data['checked'],
                'branches' => $this->clean($branches),
            ]
            : null;
    }

    /**
     * Whether the cache is older than a day, or missing.
     */
    public function isStale(int $now): bool
    {
        $cached = $this->cached();
        return $cached === null || $now - $cached['checked'] > self::KEEP;
    }

    /**
     * Ask php.net now. A failed answer leaves the cache as it was, and is
     * reported as null, never as the old answer.
     *
     * @return Releases|null null when php.net could not be asked
     * @throws PhpCacheException when the answer could not be saved
     */
    public function refresh(int $now): ?array
    {
        $found = $this->parse(
            $this->download(self::ACTIVE_URL),
            $this->download(self::STATES_URL),
            $now,
        );
        if ($found === null) {
            return null;
        }
        $this->save((string) json_encode($found));
        return $found;
    }

    /**
     * Writes a temporary file, checks it is complete, then renames it over
     * the saved answer, so a reader never sees half of it and a failed
     * write never destroys the last good answer.
     *
     * @throws PhpCacheException when the answer could not be saved
     */
    private function save(string $json): void
    {
        $file = $this->file();
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new PhpCacheException('Cannot create ' . $dir);
        }
        $temp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (
            @file_put_contents($temp, $json) !== strlen($json)
            || !$this->replace($temp, $file)
        ) {
            @unlink($temp);
            throw new PhpCacheException('Cannot save ' . $file);
        }
    }

    /** Moves the finished temporary file over the saved answer. */
    protected function replace(string $from, string $to): bool
    {
        return @rename($from, $to);
    }

    /**
     * @return Releases|null
     */
    public function parse(
        string|false $active,
        string|false $states,
        int $now,
    ): ?array {
        $latest = $active === false ? null : json_decode($active, true);
        $dates = $states === false ? null : json_decode($states, true);
        if (!is_array($latest) || !is_array($dates)) {
            return null;
        }
        $branches = [];
        $anyPatch = false;
        foreach ($this->flatten($dates) as $branch => $row) {
            // A branch that has ended is no longer in active.php: it is
            // kept with no newest patch, so it is still reported as ended.
            $patch = $this->latestPatch($latest, $branch);
            $anyPatch = $anyPatch || $patch !== null;
            $branches[$branch] = [
                'latest' => $patch ?? '',
                'state' => $this->text($row['state'] ?? null),
                'active_end' => $this->day($row['active_support_end'] ?? null),
                'security_end' => $this->day(
                    $row['security_support_end'] ?? null,
                ),
            ];
        }
        // No patch for any branch: active.php was not understood.
        return $anyPatch
            ? ['checked' => $now, 'branches' => $branches]
            : null;
    }

    protected function download(string $url): string|false
    {
        $context = stream_context_create(['http' => [
            'timeout' => 5,
            'header' => "User-Agent: php-status\r\n",
        ]]);
        return @file_get_contents($url, false, $context);
    }

    private function file(): string
    {
        return $this->aliases->get('@runtime') . '/cache/php-releases.json';
    }

    /**
     * states.php nests the branches under their major version.
     *
     * @return array<string, array<array-key, mixed>>
     */
    private function flatten(array $dates): array
    {
        $flat = [];
        foreach ($this->rows($dates) as $majorBranches) {
            foreach ($this->rows($majorBranches) as $branch => $row) {
                $flat[(string) $branch] = $row;
            }
        }
        return $flat;
    }

    private function latestPatch(array $latest, string $branch): ?string
    {
        $major = explode('.', $branch)[0];
        $rows = $this->rows($this->rows($latest)[$major] ?? null);
        $version = $this->text($rows[$branch]['version'] ?? null);
        return $version === '' ? null : $version;
    }

    /**
     * @return array<array-key, array<array-key, mixed>>
     */
    private function rows(mixed $value): array
    {
        return is_array($value) ? array_filter($value, 'is_array') : [];
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    private function day(mixed $value): string
    {
        return substr($this->text($value), 0, 10);
    }

    /**
     * @param array<array-key, array<array-key, mixed>> $branches
     * @return array<string, Branch>
     */
    private function clean(array $branches): array
    {
        $clean = [];
        foreach ($branches as $name => $row) {
            $clean[(string) $name] = [
                'latest' => $this->text($row['latest'] ?? null),
                'state' => $this->text($row['state'] ?? null),
                'active_end' => $this->text($row['active_end'] ?? null),
                'security_end' => $this->text($row['security_end'] ?? null),
            ];
        }
        return $clean;
    }
}
