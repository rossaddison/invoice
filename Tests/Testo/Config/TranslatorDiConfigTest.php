<?php

declare(strict_types=1);

namespace Tests\Testo\Config;

use Closure;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;
use Yiisoft\Di\StateResetter;
use Yiisoft\Translator\Translator;
use Yiisoft\Translator\TranslatorInterface;

/**
 * config/common/di/translator.php gives the translator a `reset` closure: after each request the container
 * puts the locale back to the configured one, so a long-running worker does not keep the previous request's
 * language. The container binds that closure to the service with bindTo() and calls it with itself as the
 * first argument. The closure used to read $this, which static analysis cannot see; it now fetches the
 * translator from the container it is given. These tests run it through Yii's own StateResetter, the same
 * way the container does, so a static closure (which bindTo() refuses) or a lost reset fails here.
 */
#[Test]
final class TranslatorDiConfigTest
{
    /** @return array<string, mixed> */
    private function definitions(): array
    {
        // The config file reads $params from the scope it is required in.
        extract(['params' => ['yiisoft/translator' => [
            'locale' => 'en-GB',
            'fallbackLocale' => 'en-GB',
            'defaultCategory' => 'app',
            'validatorCategory' => 'yii-validator',
        ]]]);
        /** @var array<string, mixed> $definitions */
        $definitions = require dirname(__DIR__, 3) . '/config/common/di/translator.php';
        return $definitions;
    }

    private function resetClosure(): Closure
    {
        /** @var array{reset: Closure} $definition */
        $definition = $this->definitions()[TranslatorInterface::class];
        return $definition['reset'];
    }

    public function theResetClosureIsNotStaticBecauseTheContainerBindsItToTheService(): void
    {
        Assert::false((new \ReflectionFunction($this->resetClosure()))->isStatic());
    }

    public function resettingPutsTheConfiguredLocaleBack(): void
    {
        $translator = new Translator('en-GB', 'en-GB');
        $container = new Container(ContainerConfig::create()->withDefinitions([
            TranslatorInterface::class => $translator,
        ]));
        $resetter = new StateResetter($container, [TranslatorInterface::class => $this->resetClosure()]);

        $translator->setLocale('de');
        Assert::same('de', $translator->getLocale());

        $resetter->reset();

        Assert::same('en-GB', $translator->getLocale());
    }
}
