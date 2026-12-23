<?php

declare(strict_types=1);

namespace App\Invoice\Php;

use Yiisoft\Aliases\Aliases;

/**
 * Everything the status page, the console command and the admin banner
 * need to say about PHP: one place that reads composer.json, the installed
 * PHP and the cached answer of php.net, and asks PhpStatus for the verdict.
 *
 * @psalm-import-type Releases from PhpReleases
 */
class PhpAdvice
{
    public function __construct(
        private readonly Aliases $aliases,
        private readonly PhpReleases $releases,
    ) {
    }

    /**
     * Never asks php.net: for pages every visitor or administrator opens.
     *
     * @return array{
     *     installed: string,
     *     minimum: string,
     *     verdict: string,
     *     branch: string,
     *     latest_patch: string|null,
     *     newest_branch: string|null,
     *     security_end: string|null,
     *     active_end: string|null,
     *     checked: int|null,
     *     extensions: list<array{name: string, loaded: bool, required: bool}>,
     *     missing: list<string>,
     * }
     */
    public function advice(?string $installed = null, ?string $today = null): array
    {
        $installed ??= PHP_VERSION;
        $require = $this->composerRequire();
        $minimum = PhpStatus::minimumBranch($require['php'] ?? '');
        $cached = $this->releases->cached();
        $status = PhpStatus::evaluate(
            $installed,
            $cached,
            $minimum,
            $today ?? date('Y-m-d'),
        );
        $extensions = PhpExtensions::check($require);
        return [
            'installed' => $installed,
            'minimum' => $minimum,
            'checked' => $cached['checked'] ?? null,
            'extensions' => $extensions,
            'missing' => PhpExtensions::missing($extensions),
        ] + $status;
    }

    /**
     * Ask php.net when the answer is a day old or absent. Only for those
     * who may wait: an administrator, the console.
     */
    public function refreshIfStale(int $now): void
    {
        if ($this->releases->isStale($now)) {
            $this->refresh($now);
        }
    }

    /**
     * True only when php.net answered and the answer was saved; the last
     * answer is kept either way.
     */
    public function refresh(int $now): bool
    {
        try {
            return $this->releases->refresh($now) !== null;
        } catch (PhpCacheException) {
            return false;
        }
    }

    /**
     * The message key for the verdict: what to tell an administrator, or
     * null when there is nothing to say.
     *
     * @param list<string> $missing the required extensions not loaded
     */
    public static function warningKey(string $verdict, array $missing): ?string
    {
        if ($missing !== []) {
            return 'php.banner.extensions';
        }
        return match ($verdict) {
            PhpStatus::BELOW_MINIMUM => 'php.banner.below-minimum',
            PhpStatus::END_OF_LIFE => 'php.banner.end-of-life',
            PhpStatus::PATCH => 'php.banner.patch',
            default => null,
        };
    }

    /**
     * @return array<string, string>
     */
    private function composerRequire(): array
    {
        $file = $this->aliases->get('@root') . '/composer.json';
        $raw = is_file($file) ? file_get_contents($file) : false;
        return $this->strings(
            $this->requireOf($raw === false ? null : json_decode($raw, true)),
        );
    }

    private function requireOf(mixed $json): mixed
    {
        return is_array($json) ? ($json['require'] ?? null) : null;
    }

    /**
     * @return array<string, string>
     */
    private function strings(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        $strings = [];
        foreach (array_filter($value, 'is_string') as $name => $text) {
            $strings[(string) $name] = $text;
        }
        return $strings;
    }
}
