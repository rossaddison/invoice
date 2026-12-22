<?php

declare(strict_types=1);

namespace App\Invoice\Peppol;

use Yiisoft\Aliases\Aliases;

/**
 * The newest Peppol BIS Billing release published on GitHub. A visitor
 * never waits on GitHub: the answer is kept in a cache file for a day, and
 * a failed check is kept for an hour so an outage is not retried on every
 * page view.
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
     * @return array{
     *     release: string,
     *     published: string,
     *     url: string,
     *     checked: int,
     * }|null null when GitHub could not be asked
     */
    public function latest(int $now): ?array
    {
        $file = $this->aliases->get('@runtime') . '/cache/schematron-latest.json';
        $cached = $this->cached($file, $now);
        if ($cached !== false) {
            return $cached;
        }
        $found = $this->parse($this->download());
        if ($found !== null) {
            $found['checked'] = $now;
        }
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0777, true);
        }
        file_put_contents(
            $file,
            (string) json_encode(['at' => $now, 'release' => $found]),
        );
        return $found;
    }

    /**
     * @return array{release: string, published: string, url: string,
     *     checked: int}|null|false false when there is nothing fresh
     */
    private function cached(string $file, int $now): array|null|false
    {
        $raw = is_file($file) ? file_get_contents($file) : false;
        $data = $raw === false ? null : json_decode($raw, true);
        if (!is_array($data) || !is_int($data['at'] ?? null)) {
            return false;
        }
        $release = $data['release'] ?? null;
        $keep = is_array($release) ? self::KEEP_FOUND : self::KEEP_FAILED;
        if ($now - $data['at'] > $keep) {
            return false;
        }
        if (!is_array($release)) {
            return null;
        }
        return $this->parse(json_encode([
            'tag_name' => $release['release'] ?? null,
            'published_at' => $release['published'] ?? null,
            'html_url' => $release['url'] ?? null,
        ]), $data['at']);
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
