<?php

declare(strict_types=1);

namespace App\Invoice\Php;

/**
 * Where an installed PHP stands: the verdict, the newest patch of its
 * branch, and the newest branch. A pure function of what php.net said, the
 * minimum the application requires and today's date, so it is easy to test
 * and to reason about.
 *
 * Verdicts, worst first: below-minimum (the application will not run),
 * end-of-life (no more fixes at all), patch (a newer patch of the same
 * branch exists), security-only (only security fixes are made: plan the
 * move), current, unknown (php.net could not be asked).
 *
 * @psalm-import-type Releases from PhpReleases
 */
final class PhpStatus
{
    public const string BELOW_MINIMUM = 'below-minimum';

    public const string END_OF_LIFE = 'end-of-life';

    public const string PATCH = 'patch';

    public const string SECURITY_ONLY = 'security-only';

    public const string CURRENT = 'current';

    public const string UNKNOWN = 'unknown';

    /**
     * @param Releases|null $releases
     * @return array{
     *     verdict: string,
     *     branch: string,
     *     latest_patch: string|null,
     *     newest_branch: string|null,
     *     security_end: string|null,
     *     active_end: string|null,
     * }
     */
    public static function evaluate(
        string $installed,
        ?array $releases,
        string $minimumBranch,
        string $today,
    ): array {
        $branch = self::branch($installed);
        $row = $releases['branches'][$branch] ?? null;
        $newest = self::newestBranch($releases);
        $facts = [
            'branch' => $branch,
            'latest_patch' => self::orNull($row['latest'] ?? ''),
            'newest_branch' => $newest,
            'security_end' => self::orNull($row['security_end'] ?? ''),
            'active_end' => self::orNull($row['active_end'] ?? ''),
        ];
        if (version_compare($branch . '.0', $minimumBranch . '.0', '<')) {
            return ['verdict' => self::BELOW_MINIMUM] + $facts;
        }
        if ($row === null) {
            return ['verdict' => self::UNKNOWN] + $facts;
        }
        if ($facts['security_end'] !== null && $facts['security_end'] < $today) {
            return ['verdict' => self::END_OF_LIFE] + $facts;
        }
        if (
            $row['latest'] !== ''
            && version_compare($installed, $row['latest'], '<')
        ) {
            return ['verdict' => self::PATCH] + $facts;
        }
        if ($facts['active_end'] !== null && $facts['active_end'] < $today) {
            return ['verdict' => self::SECURITY_ONLY] + $facts;
        }
        return ['verdict' => self::CURRENT] + $facts;
    }

    private static function orNull(string $day): ?string
    {
        return $day === '' ? null : $day;
    }

    /**
     * 8.4.29 gives 8.4.
     */
    public static function branch(string $version): string
    {
        $parts = explode('.', $version);
        return ($parts[0]) . '.' . ($parts[1] ?? '0');
    }

    /**
     * The minimum branch composer.json asks of PHP: "8.4 - 9.0" gives 8.4.
     */
    public static function minimumBranch(string $constraint): string
    {
        return preg_match('/(\d+\.\d+)/', $constraint, $m) === 1 ? $m[1] : '0.0';
    }

    /**
     * @param Releases|null $releases
     */
    private static function newestBranch(?array $releases): ?string
    {
        if ($releases === null) {
            return null;
        }
        // A branch with no newest patch has ended: it is never the newest.
        $names = array_keys(array_filter(
            $releases['branches'],
            static fn (array $row): bool => $row['latest'] !== '',
        ));
        usort(
            $names,
            static fn (string $a, string $b): int => version_compare($b, $a),
        );
        return $names[0] ?? null;
    }
}
