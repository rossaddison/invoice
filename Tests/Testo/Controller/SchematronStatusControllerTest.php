<?php

declare(strict_types=1);

namespace Tests\Testo\Controller;

use App\Controller\SchematronStatusController;
use App\Invoice\Peppol\SchematronVersion;
use App\Invoice\Setting\SettingRepository as sR;
use App\Service\WebControllerService;
use Mockery as m;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\FakeSchematronLatestRelease;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Http\Status;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The Schematron status page has its own front page setting, apart from
 * the Peppol Access Point status page's.
 */
#[Test]
final class SchematronStatusControllerTest
{
    private const string KEY = 'no_front_peppol_schematron_status_page';

    private const string RENDERED = 'X-Rendered-View';

    private function controller(): SchematronStatusController
    {
        /** @var WebViewRenderer&m\MockInterface $renderer */
        $renderer = m::mock(WebViewRenderer::class);
        $renderer->shouldReceive('withController')->andReturnSelf();
        $renderer->shouldReceive('render')->andReturnUsing(
            static fn (string $view): ResponseInterface => new Psr17Factory()
                ->createResponse(Status::OK)
                ->withHeader(self::RENDERED, $view),
        );
        return new SchematronStatusController($renderer);
    }

    private function run(string $value, string $peppolStatusValue): ResponseInterface
    {
        /** @var sR&m\MockInterface $sR */
        $sR = m::mock(sR::class);
        $sR->shouldReceive('getSetting')->with(self::KEY)->andReturn($value);
        $sR->shouldReceive('getSetting')
            ->with('no_front_peppol_status_page')
            ->andReturn($peppolStatusValue);
        $psr17 = new Psr17Factory();
        /** @var UrlGeneratorInterface&m\MockInterface $urls */
        $urls = m::mock(UrlGeneratorInterface::class);
        $dir = sys_get_temp_dir() . '/schematron-controller-'
            . bin2hex(random_bytes(6));
        mkdir($dir);
        $aliases = new Aliases(['@root' => $dir, '@runtime' => $dir]);
        return $this->controller()->index(
            $sR,
            new WebControllerService($psr17, $psr17, $urls),
            new SchematronVersion($aliases),
            new FakeSchematronLatestRelease($aliases, false),
        );
    }

    public function itIsHiddenByItsOwnSettingNotThePeppolStatusOne(): void
    {
        $hidden = $this->run('1', '0');
        Assert::same(Status::NOT_FOUND, $hidden->getStatusCode());
    }

    public function itShowsWhenItsOwnSettingAllowsEvenIfPeppolStatusIsHidden(): void
    {
        $shown = $this->run('0', '1');
        Assert::same(Status::OK, $shown->getStatusCode());
        Assert::same(
            '//site/schematron-status',
            $shown->getHeaderLine(self::RENDERED),
        );
    }
}
