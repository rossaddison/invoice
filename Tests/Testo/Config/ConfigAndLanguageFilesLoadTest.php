<?php

declare(strict_types=1);

namespace Tests\Testo\Config;

use Dotenv\Dotenv;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Config\Config;
use Yiisoft\Config\ConfigPaths;
use Yiisoft\Config\Modifier\RecursiveMerge;
use Yiisoft\Config\Modifier\ReverseMerge;
use Yiisoft\Router\Group;
use Yiisoft\Router\Route;

/**
 * Every request builds its configuration from the files under config/ and
 * reads the English language files. A typo in any of them (a missing comma,
 * a key that is not set, a value that is not a string) takes the site down,
 * so the files are loaded here the way the web and console applications load
 * them, with the settings of .env.example, and no file may raise a warning
 * or a notice.
 */
#[Test]
final class ConfigAndLanguageFilesLoadTest
{
    private const array WEB_GROUPS = [
        'params-web', 'di', 'di-web', 'routes', 'bootstrap', 'bootstrap-web',
        'events', 'events-web', 'widgets', 'widgets-themes', 'di-delegates',
        'di-delegates-web', 'di-providers', 'di-providers-web',
    ];

    private const array CONSOLE_GROUPS = [
        'params-console', 'di', 'di-console', 'bootstrap', 'bootstrap-console',
        'events', 'events-console', 'di-delegates', 'di-delegates-console',
        'di-providers', 'di-providers-console',
    ];

    private function root(): string
    {
        return dirname(__DIR__, 3);
    }

    /**
     * @param list<string> $events
     */
    private function config(string $paramsGroup, array $events): Config
    {
        return new Config(
            new ConfigPaths($this->root(), 'config'),
            'test',
            [
                ReverseMerge::groups(...$events),
                RecursiveMerge::groups($paramsGroup, 'params', ...$events),
            ],
            $paramsGroup,
        );
    }

    /**
     * Loads the groups with the environment values of .env.example, and
     * returns the warnings raised while doing so.
     *
     * @param list<string> $groups
     * @param list<string> $events
     * @param array<string, int> $counts filled with the entries of each group
     * @return list<string>
     */
    private function loadGroups(
        string $paramsGroup,
        array $events,
        array $groups,
        array &$counts,
    ): array {
        $problems = [];
        $savedEnv = $_ENV;
        $_ENV = Dotenv::createArrayBacked($this->root(), '.env.example')
            ->load() + $_ENV;
        set_error_handler(
            static function (int $no, string $message) use (&$problems): bool {
                $problems[] = $message;
                return true;
            },
        );
        try {
            $config = $this->config($paramsGroup, $events);
            foreach ($groups as $group) {
                $counts[$group] = count($config->get($group));
            }
        } finally {
            restore_error_handler();
            $_ENV = $savedEnv;
        }

        return $problems;
    }

    public function theWebConfigurationGroupsLoadWithoutWarnings(): void
    {
        $counts = [];
        $problems = $this->loadGroups(
            'params-web',
            ['events', 'events-web'],
            self::WEB_GROUPS,
            $counts,
        );

        Assert::same($problems, []);
        Assert::true($counts['di-web'] > 100);
        Assert::true($counts['params-web'] > 20);
    }

    public function theConsoleConfigurationGroupsLoadWithoutWarnings(): void
    {
        $counts = [];
        $problems = $this->loadGroups(
            'params-console',
            ['events', 'events-console'],
            self::CONSOLE_GROUPS,
            $counts,
        );

        Assert::same($problems, []);
        Assert::true($counts['di-console'] > 100);
    }

    public function everyRouteIsARouteOrAGroup(): void
    {
        $savedEnv = $_ENV;
        $_ENV = Dotenv::createArrayBacked($this->root(), '.env.example')
            ->load() + $_ENV;
        try {
            $routes = $this->config('params-web', ['events', 'events-web'])
                ->get('routes');
        } finally {
            $_ENV = $savedEnv;
        }

        Assert::true(count($routes) > 100);
        $others = array_filter(
            $routes,
            static fn (mixed $route): bool => !$route instanceof Route
                && !$route instanceof Group,
        );
        Assert::same(count($others), 0);
    }

    /**
     * @return array<string, string>
     */
    private function diffLanguage(): array
    {
        /** @var array<string, string> $messages */
        $messages = require dirname(__DIR__, 3)
            . '/src/Invoice/Language/English/diff_lang.php';

        return $messages;
    }

    /**
     * app_lang.php is the older style: it fills $lang and returns nothing.
     *
     * @return array<string, string>
     */
    private function appLanguage(): array
    {
        require dirname(__DIR__, 3) . '/src/Invoice/Language/English/app_lang.php';
        /** @var array<string, string> $lang */
        return $lang;
    }

    public function theEnglishLanguageFilesAreArraysOfStringTranslations(): void
    {
        $app = $this->appLanguage();
        $diff = $this->diffLanguage();

        Assert::true(count($app) > 1000);
        Assert::true(count($diff) > 10);
        foreach ([$app, $diff] as $messages) {
            $notText = array_filter(
                $messages,
                static fn (mixed $text): bool => !is_string($text),
            );
            Assert::same(count($notText), 0);
        }
    }
}
