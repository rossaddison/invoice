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
        $below = version_compare($branch . '.0', $minimumBranch . '.0', '<');
        $verdict = match (true) {
            $below => self::BELOW_MINIMUM,
            $row === null => self::UNKNOWN,
            self::passed($facts['security_end'], $today) => self::END_OF_LIFE,
            self::behind($installed, $row['latest']) => self::PATCH,
            self::passed($facts['active_end'], $today) => self::SECURITY_ONLY,
            default => self::CURRENT,
        };
        return ['verdict' => $verdict] + $facts;
    }

    /**
     * Whether a day php.net gave (null when it gave none) is before today.
     */
    private static function passed(?string $day, string $today): bool
    {
        return $day !== null && $day < $today;
    }

    /**
     * Whether a newer patch of the branch exists (none when the branch
     * has no newest patch because it has ended).
     */
    private static function behind(string $installed, string $latest): bool
    {
        return $latest !== '' && version_compare($installed, $latest, '<');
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
