<?php

declare(strict_types=1);

namespace App\Invoice\Peppol;

use Yiisoft\Aliases\Aliases;

/**
 * The newest Peppol BIS Billing release published on GitHub. A visitor
 * never waits on GitHub: latest() only reads the answer saved in a cache
 * file, however old it is. refresh() asks GitHub and saves the answer; it
 * is run by `php yii peppol/schematron-refresh` (for example from cron).
 * An answer is stale after a day, a failed check after an hour, so an
 * outage is not retried on every run.
 */
class SchematronLatestRelease
{
    public const string URL = 'https://api.github.com/repos/'
        . 'OpenPeppol/peppol-bis-invoice-3/releases/latest';

    private const int KEEP_FOUND = 86400;

    private const int KEEP_FAILED = 3600;

    public function __construct(private readonly Aliases $aliases)
    {
    }

    /**
     * The saved answer, never asking GitHub.
     *
     * @return array{
     *     release: string,
     *     published: string,
     *     url: string,
     *     checked: int,
     * }|null null when nothing is saved or GitHub could not be asked
     */
    public function latest(): ?array
    {
        return $this->saved()['release'];
    }

    /** True when there is no saved answer or it is due for a new check. */
    public function isStale(int $now): bool
    {
        $saved = $this->saved();
        if ($saved['at'] === null) {
            return true;
        }
        $keep = $saved['release'] === null
            ? self::KEEP_FAILED
            : self::KEEP_FOUND;
        return $now - $saved['at'] >= $keep;
    }

    /**
     * Asks GitHub and saves the answer.
     *
     * @throws SchematronCacheException when the answer could not be saved
     * @return array{release: string, published: string, url: string,
     *     checked: int}|null null when GitHub could not be asked
     */
    public function refresh(int $now): ?array
    {
        $file = $this->file();
        $found = $this->parse($this->download());
        if ($found !== null) {
            $found['checked'] = $now;
        }
        $this->save($file, (string) json_encode([
            'at' => $now,
            'release' => $found,
        ]));
        return $found;
    }

    /**
     * Writes a temporary file, checks it is complete, then renames it over
     * the saved answer, so a failed write never destroys the old one.
     *
     * @throws SchematronCacheException when the answer could not be saved
     */
    private function save(string $file, string $json): void
    {
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new SchematronCacheException('Cannot create ' . $dir);
        }
        $temp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (
            @file_put_contents($temp, $json) !== strlen($json)
            || !$this->replace($temp, $file)
        ) {
            @unlink($temp);
            throw new SchematronCacheException('Cannot save ' . $file);
        }
    }

    private function file(): string
    {
        return $this->aliases->get('@runtime') . '/cache/schematron-latest.json';
    }

    /**
     * @return array{at: int|null, release: array{release: string,
     *     published: string, url: string, checked: int}|null}
     */
    private function saved(): array
    {
        $file = $this->file();
        $raw = is_file($file) ? file_get_contents($file) : false;
        $data = $raw === false ? null : json_decode($raw, true);
        if (!is_array($data) || !is_int($data['at'] ?? null)) {
            return ['at' => null, 'release' => null];
        }
        $release = $data['release'] ?? null;
        if (!is_array($release)) {
            return ['at' => $data['at'], 'release' => null];
        }
        return ['at' => $data['at'], 'release' => $this->parse(json_encode([
            'tag_name' => $release['release'] ?? null,
            'published_at' => $release['published'] ?? null,
            'html_url' => $release['url'] ?? null,
        ]), $data['at'])];
    }

    /**
     * @return array{release: string, published: string, url: string,
     *     checked: int}|null
     */
    private function parse(string|false $json, int $checked = 0): ?array
    {
        $data = $json === false ? null : json_decode($json, true);
        if (
            !is_array($data)
            || !is_string($data['tag_name'] ?? null)
            || !is_string($data['published_at'] ?? null)
            || !is_string($data['html_url'] ?? null)
        ) {
            return null;
        }
        return [
            'release' => ltrim($data['tag_name'], 'vV'),
            'published' => substr($data['published_at'], 0, 10),
            'url' => $data['html_url'],
            'checked' => $checked,
        ];
    }

    /** Moves the finished temporary file over the saved answer. */
    protected function replace(string $from, string $to): bool
    {
        return @rename($from, $to);
    }

    protected function download(): string|false
    {
        $context = stream_context_create(['http' => [
            'timeout' => 5,
            'header' => "User-Agent: peppol-schematron-status\r\n"
                . "Accept: application/vnd.github+json\r\n",
        ]]);
        return @file_get_contents(self::URL, false, $context);
    }
}
