<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Auth\Permissions;
use App\Invoice\BaseController;
use App\Invoice\Inv\HomeCareRunContext;
use App\Invoice\Inv\HomeCareCards;
use App\Invoice\Inv\InvIndexFilter;
use App\Invoice\Inv\InvIndexListDeps;
use App\Invoice\Inv\InvIndexNavDeps;
use App\Invoice\Inv\InvRepository;
use App\Invoice\Inv\PullPointKml;
use App\Invoice\Inv\PullPointMap;
use App\Invoice\Inv\PullPointPin;
use App\Invoice\Inv\Trait\PullPointMapAction;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use App\User\UserService;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Mockery as m;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Reader\Iterable\IterableDataReader;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The "Download pull point map" action: HomeCare only, a KML file with the right headers for the pull points that have
 * GPS, and, when none has, a warning and a return to the card view instead of an empty file.
 */
#[Test]
final class PullPointMapActionTest
{
    /**
     * @return array{0: PullPointMapActionHarness, 1: Flash&m\MockInterface}
     */
    private function harness(bool $homeCare): array
    {
        /** @var SettingRepository&m\MockInterface $sR */
        $sR = m::mock(SettingRepository::class);
        $sR->shouldReceive('getSetting')->with('homecare_auto_invoice_enabled')->andReturn($homeCare ? '1' : '0');

        /** @var WebControllerService&m\MockInterface $webService */
        $webService = m::mock(WebControllerService::class);
        $webService->shouldReceive('getNotFoundResponse')->andReturn(new GuzzleResponse(404));
        $webService->shouldReceive('getRedirectResponse')->andReturnUsing(
            static fn (string $url, array $args = [], array $query = []): Response => new GuzzleResponse(
                302,
                ['Location' => $url . '?' . http_build_query($query)],
            ),
        );

        /** @var UserService&m\MockInterface $userService */
        $userService = m::mock(UserService::class);
        $userService->shouldReceive('hasPermission')->with(Permissions::VIEW_INV)->andReturn(true);
        $userService->shouldReceive('hasPermission')->with(Permissions::EDIT_INV)->andReturn(true);

        /** @var TranslatorInterface&m\MockInterface $translator */
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $key): string => match ($key) {
            'homecare.pullpointmap.title' => 'Pull points',
            'homecare.pullpointmap.left.out' => '%d left out',
            'homecare.pullpointmap.none' => 'No GPS yet',
            default => $key,
        });

        /** @var WebViewRenderer&m\MockInterface $webViewRenderer */
        $webViewRenderer = m::mock(WebViewRenderer::class);
        $webViewRenderer->shouldReceive('withControllerName')->andReturnSelf();
        $webViewRenderer->shouldReceive('withLayout')->andReturnSelf();

        /** @var SessionInterface&m\MockInterface $session */
        $session = m::mock(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('test-session-id');
        $session->shouldReceive('get')->with('tfa_verified')->andReturn(true);

        /** @var Flash&m\MockInterface $flash */
        $flash = m::mock(Flash::class);

        return [new PullPointMapActionHarness($webService, $userService, $translator, $webViewRenderer, $session, $sR, $flash), $flash];
    }

    private function listDeps(): InvIndexListDeps
    {
        /** @var EntityReader&m\MockInterface $reader */
        $reader = m::mock(EntityReader::class);
        $reader->shouldReceive('read')->andReturn([]);
        /** @var InvRepository&m\MockInterface $invRepo */
        $invRepo = m::mock(InvRepository::class);
        $invRepo->shouldReceive('filterCombined')->andReturn($reader);

        $deps = (new \ReflectionClass(InvIndexListDeps::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(InvIndexListDeps::class, 'invRepo'))->setValue($deps, $invRepo);
        return $deps;
    }

    private function navDeps(PullPointMap $map): InvIndexNavDeps
    {
        /** @var HomeCareCards&m\MockInterface $cards */
        $cards = m::mock(HomeCareCards::class);
        $cards->shouldReceive('order')->andReturn(new IterableDataReader([]));
        $cards->shouldReceive('pullPointMap')->andReturn($map);

        $deps = (new \ReflectionClass(InvIndexNavDeps::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(InvIndexNavDeps::class, 'homeCareCards'))->setValue($deps, $cards);
        return $deps;
    }

    private function call(PullPointMapActionHarness $harness, PullPointMap $map): Response
    {
        /** @var Request&m\MockInterface $request */
        $request = m::mock(Request::class);
        $request->shouldReceive('getQueryParams')->andReturn([]);
        $factory = new HttpFactory();

        return $harness->pullPointMap(
            $request,
            new InvIndexFilter(),
            $this->listDeps(),
            $this->navDeps($map),
            $factory,
            $factory,
        );
    }

    public function withoutHomeCareThereIsNothingToDownload(): void
    {
        [$harness] = $this->harness(false);

        $response = $this->call($harness, new PullPointMap([new PullPointPin(1, 'A', 51.5, -0.12)]));

        Assert::same($response->getStatusCode(), 404);
    }

    public function itAnswersAKmlFileForThePullPointsThatHaveGps(): void
    {
        [$harness] = $this->harness(true);
        $map = new PullPointMap([new PullPointPin(1, '14 Elm Street, ZZ1 1AA', 51.5, -0.12)], 0);

        $response = $this->call($harness, $map);

        Assert::same($response->getStatusCode(), 200);
        Assert::same($response->getHeaderLine('Content-Type'), PullPointKml::MIME_TYPE);
        Assert::true(1 === preg_match(
            '/^attachment; filename="pull-points-\d{8}\.kml"$/',
            $response->getHeaderLine('Content-Disposition'),
        ));
        Assert::same($response->getHeaderLine('Cache-Control'), 'no-cache, no-store, must-revalidate');
        $body = (string) $response->getBody();
        Assert::true(str_contains($body, '<name>1. 14 Elm Street, ZZ1 1AA</name>'));
        Assert::true(str_contains($body, '-0.12,51.5,0'));
        Assert::false(str_contains($body, '<description>'));
    }

    public function pullPointsLeftOutForWantOfGpsAreSaidSoInTheFile(): void
    {
        [$harness] = $this->harness(true);
        $map = new PullPointMap([new PullPointPin(1, 'A', 51.5, -0.12)], 3);

        $body = (string) $this->call($harness, $map)->getBody();

        Assert::true(str_contains($body, '<description>3 left out</description>'));
    }

    public function whenNoPullPointHasGpsItWarnsAndReturnsToTheCardView(): void
    {
        [$harness, $flash] = $this->harness(true);
        $flash->shouldReceive('has')->with('warning')->andReturn(false);
        $flash->shouldReceive('add')->once()->with('warning', 'No GPS yet', true);

        $response = $this->call($harness, new PullPointMap([], 4));

        Assert::same($response->getStatusCode(), 302);
        Assert::same($response->getHeaderLine('Location'), 'inv/index?view=cards');
    }
}

final class PullPointMapActionHarness extends BaseController
{
    use PullPointMapAction;

    private function indexHomeCareRunContext(Request $request, InvIndexFilter $filter): HomeCareRunContext // NOSONAR: php:S1144 — called by PullPointMapAction::pullPointMap(), which this analyzer does not trace across the trait
    {
        // reads its inputs as Trait\Index::indexHomeCareRunContext() does, so the action's call is exercised honestly
        return new HomeCareRunContext(
            (int) $filter->filterCategorySecondaryRun,
            array_key_exists('filterCategorySecondaryRun', $request->getQueryParams()),
            '',
        );
    }
}
