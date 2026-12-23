<?php

declare(strict_types=1);

namespace App\Invoice\Php;

/**
 * The PHP extensions the application needs, read from the ext-* lines of
 * composer.json, and whether each is loaded. A few more are listed as
 * optional: they are for developers (coverage, debugging), not for running.
 */
final class PhpExtensions
{
    /**
     * Optional extensions, with what they are for.
     */
    public const array OPTIONAL = [
        'pcov' => 'code coverage',
        'xdebug' => 'debugging and code coverage',
    ];

    /**
     * Composer's name of an extension, where PHP calls it something else.
     */
    public const array PHP_NAMES = ['zend-opcache' => 'Zend OPcache'];

    /**
     * @param array<string, string> $composerRequire the "require" of composer.json
     * @param callable(string): bool|null $loaded the extension_loaded() test
     * @return list<array{name: string, loaded: bool, required: bool}>
     */
    public static function check(
        array $composerRequire,
        ?callable $loaded = null,
    ): array {
        $loaded ??= static fn (string $name): bool => extension_loaded($name);
        $rows = [];
        foreach (array_keys($composerRequire) as $key) {
            if (str_starts_with($key, 'ext-')) {
                $name = substr($key, 4);
                $rows[] = [
                    'name' => $name,
                    'loaded' => $loaded(self::PHP_NAMES[$name] ?? $name),
                    'required' => true,
                ];
            }
        }
        foreach (array_keys(self::OPTIONAL) as $name) {
            $rows[] = [
                'name' => $name,
                'loaded' => $loaded($name),
                'required' => false,
            ];
        }
        return $rows;
    }

    /**
     * @param list<array{name: string, loaded: bool, required: bool}> $rows
     * @return list<string> the required extensions that are not loaded
     */
    public static function missing(array $rows): array
    {
        $names = [];
        foreach ($rows as $row) {
            if ($row['required'] && !$row['loaded']) {
                $names[] = $row['name'];
            }
        }
        return $names;
    }
}
