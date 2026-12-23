<?php

declare(strict_types=1);

namespace Tests\Testo\ViewInjection;

use App\ViewInjection\PhpBannerViewInjection;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\PhpWorld;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * Only an administrator is given a warning, and only when PHP needs it.
 */
#[Test]
final class PhpBannerViewInjectionTest
{
    /**
     * @return array{phpWarning: string|null, phpWarningUrl: string}
     */
    private function parameters(bool $admin, string $require, bool $dead): array
    {
        [$active, $states] = PhpWorld::answer(
            $dead ? '2000-01-01' : '2099-01-01',
            $dead ? '2000-12-31' : '2099-12-31',
        );
        $world = new PhpWorld($require, $active, $states);
        $world->releases->refresh(time());
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnArg(0);
        $urls = TypedMock::of(UrlGeneratorInterface::class);
        $urls->shouldReceive('generate')->with('site/php-status')
            ->andReturn('/php-status');
        return (new PhpBannerViewInjection(
            PhpWorld::admin($admin),
            $world->advice,
            $translator,
            $urls,
        ))->getLayoutParameters();
    }

    public function anAdministratorIsWarnedWhenPhpIsEndOfLife(): void
    {
        $p = $this->parameters(true, '{"php":"8.4"}', true);
        Assert::same($p['phpWarning'], 'php.banner.end-of-life');
        Assert::same($p['phpWarningUrl'], '/php-status');
    }

    public function anAdministratorIsWarnedOfAMissingExtension(): void
    {
        $p = $this->parameters(true, '{"php":"8.4","ext-nope-nope":"*"}', false);
        Assert::same($p['phpWarning'], 'php.banner.extensions');
    }

    public function nobodyIsWarnedWhenAllIsWell(): void
    {
        $p = $this->parameters(true, '{"php":"8.4"}', false);
        Assert::same($p['phpWarning'], null);
    }

    public function aNonAdministratorIsNeverWarned(): void
    {
        $p = $this->parameters(false, '{"php":"8.4"}', true);
        Assert::same($p['phpWarning'], null);
    }
}
