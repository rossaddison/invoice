<?php

declare(strict_types=1);

namespace Tests\Testo\Controller;

use App\Controller\PhpStatusController;
use App\Invoice\Setting\SettingRepository as sR;
use App\Service\WebControllerService;
use Mockery as m;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\PhpWorld;
use Yiisoft\Http\Status;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The PHP status page has its own front page setting, shows what php.net
 * last said, and only an administrator makes it ask php.net.
 */
#[Test]
final class PhpStatusControllerTest
{
    private const string RENDERED = 'X-Rendered-View';

    private function controller(): PhpStatusController
    {
        /** @var WebViewRenderer&m\MockInterface $renderer */
        $renderer = m::mock(WebViewRenderer::class);
        $renderer->shouldReceive('withController')->andReturnSelf();
        $renderer->shouldReceive('render')->andReturnUsing(
            static fn (string $view): ResponseInterface => new Psr17Factory()
                ->createResponse(Status::OK)
                ->withHeader(self::RENDERED, $view),
        );
        return new PhpStatusController($renderer);
    }

    private function run(
        string $hidden,
        bool $admin,
        PhpWorld $world,
    ): ResponseInterface {
        /** @var sR&m\MockInterface $sR */
        $sR = m::mock(sR::class);
        $sR->shouldReceive('getSetting')
            ->with('no_front_php_status_page')
            ->andReturn($hidden);
        $psr17 = new Psr17Factory();
        /** @var UrlGeneratorInterface&m\MockInterface $urls */
        $urls = m::mock(UrlGeneratorInterface::class);
        return $this->controller()->index(
            $sR,
            new WebControllerService($psr17, $psr17, $urls),
            $world->advice,
            PhpWorld::admin($admin),
        );
    }

    private function world(): PhpWorld
    {
        [$active, $states] = PhpWorld::answer('2099-01-01', '2099-12-31');
        return new PhpWorld('{"php":"8.4"}', $active, $states);
    }

    public function itIsHiddenFromVisitorsByItsOwnSetting(): void
    {
        $world = $this->world();
        $response = $this->run('1', false, $world);
        Assert::same($response->getStatusCode(), Status::NOT_FOUND);
        Assert::same($world->releases->downloads(), 0);
    }

    public function anAdministratorStillSeesItWhenHidden(): void
    {
        // The warning strip links here, so the link must not be a 404.
        $world = $this->world();
        $response = $this->run('1', true, $world);
        Assert::same($response->getStatusCode(), Status::OK);
        Assert::same($response->getHeaderLine(self::RENDERED), '//site/php-status');
        Assert::same($world->releases->downloads(), 2);
    }

    public function itRendersTheStatusViewWhenShown(): void
    {
        $response = $this->run('0', false, $this->world());
        Assert::same($response->getStatusCode(), Status::OK);
        Assert::same($response->getHeaderLine(self::RENDERED), '//site/php-status');
    }

    public function aVisitorNeverMakesItAskPhpNet(): void
    {
        $world = $this->world();
        $this->run('0', false, $world);
        Assert::same($world->releases->downloads(), 0);
    }

    public function anAdministratorMakesItAskWhenTheAnswerIsStale(): void
    {
        $world = $this->world();
        $this->run('0', true, $world);
        Assert::same($world->releases->downloads(), 2);
        $this->run('0', true, $world);
        Assert::same($world->releases->downloads(), 2);
    }
}
