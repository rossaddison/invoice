<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Auth\Permissions;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Invoice\Dwelling\DwellingController;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Dwelling\DwellingService;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use App\User\UserService;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Mockery as m;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Testo\Assert;
use Testo\Test;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The list's Active and Inactive buttons set the ticked dwellings active or
 * inactive (and noted Cancelled), then return to the street, choice and page
 * they were pressed on. Virtual data only.
 */
#[Test]
final class DwellingSetActiveTest
{
    /**
     * @var list<array{string, array<array-key, mixed>, array<array-key, mixed>}>
     */
    private array $redirects = [];

    /** @var list<array{int, bool}> the dwelling ids and the direction asked for */
    private array $set = [];

    /** @var list<array{string, string}> */
    private array $flashed = [];

    /**
     * @param list<int> $existing the ids of the dwellings that exist
     *
     * @return array{0: DwellingController, 1: DwellingRepository}
     */
    private function controller(array $existing): array
    {
        $this->redirects = [];
        $this->set = [];
        $this->flashed = [];
        /** @var DwellingService&m\MockInterface $service */
        $service = m::mock(DwellingService::class);
        $service->shouldReceive('setActive')->andReturnUsing(
            function (Dwelling $dwelling, bool $active): void {
                $this->set[] = [$dwelling->getFamilyId() ?? 0, $active];
            },
        );
        /** @var UserService&m\MockInterface $userService */
        $userService = m::mock(UserService::class);
        foreach ([Permissions::VIEW_INV, Permissions::EDIT_INV] as $permission) {
            $userService->shouldReceive('hasPermission')
                ->with($permission)
                ->andReturn(true);
        }
        /** @var TranslatorInterface&m\MockInterface $translator */
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(
            static fn (string $key): string => $key,
        );
        /** @var WebViewRenderer&m\MockInterface $renderer */
        $renderer = m::mock(WebViewRenderer::class);
        $renderer->shouldReceive('withControllerName')->andReturnSelf();
        $renderer->shouldReceive('withLayout')->andReturnSelf();
        /** @var SessionInterface&m\MockInterface $session */
        $session = m::mock(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('test-session-id');
        $session->shouldReceive('get')->with('tfa_verified')->andReturn(true);
        /** @var WebControllerService&m\MockInterface $webService */
        $webService = m::mock(WebControllerService::class);
        $webService->shouldReceive('getRedirectResponse')->andReturnUsing(
            function (
                string $url,
                array $arguments = [],
                array $query = [],
            ): ResponseInterface {
                $this->redirects[] = [$url, $arguments, $query];

                return new GuzzleResponse(302);
            },
        );
        /** @var Flash&m\MockInterface $flash */
        $flash = m::mock(Flash::class);
        $flash->shouldReceive('add')->andReturnUsing(
            function (string $level, string $message): void {
                $this->flashed[] = [$level, $message];
            },
        );
        $flash->shouldReceive('has')->andReturn(false);
        /** @var DwellingRepository&m\MockInterface $repository */
        $repository = m::mock(DwellingRepository::class);
        $repository->shouldReceive('repoDwellingQuery')->andReturnUsing(
            static fn (int $id): ?Dwelling => in_array($id, $existing, true)
                ? new Dwelling(family_id: $id)
                : null,
        );

        return [
            new DwellingController(
                $service,
                m::mock(DataResponseFactoryInterface::class),
                $session,
                $userService,
                $renderer,
                $webService,
                m::mock(SettingRepository::class),
                $translator,
                $flash,
            ),
            $repository,
        ];
    }

    /**
     * @param array<string, string> $query
     * @param array<string, mixed> $body
     */
    private function request(array $query, array $body): Request
    {
        /** @var Request&m\MockInterface $request */
        $request = m::mock(Request::class);
        $request->shouldReceive('getQueryParams')->andReturn($query);
        $request->shouldReceive('getParsedBody')->andReturn($body);

        return $request;
    }

    public function theTickedDwellingsAreSetInactiveAndWeReturnToTheList(): void
    {
        [$controller, $repository] = $this->controller([4, 9]);

        $controller->setActive(
            $this->request(
                ['family_id' => '3', 'active' => 'all', 'page' => '2'],
                ['dwelling_ids' => ['4', '9'], 'set_active' => '0'],
            ),
            $repository,
        );

        Assert::same($this->set, [[4, false], [9, false]]);
        Assert::same(
            $this->redirects,
            [[
                'dwelling/index',
                [],
                ['family_id' => '3', 'active' => 'all', 'page' => '2'],
            ]],
        );
        Assert::same(
            $this->flashed,
            [['info', 'dwellings.set.inactive.done']],
        );
    }

    public function theActiveButtonSetsThemActive(): void
    {
        [$controller, $repository] = $this->controller([4]);

        $controller->setActive(
            $this->request([], ['dwelling_ids' => ['4'], 'set_active' => '1']),
            $repository,
        );

        Assert::same($this->set, [[4, true]]);
        Assert::same($this->flashed, [['info', 'dwellings.set.active.done']]);
    }

    public function aDwellingThatIsGoneIsSkipped(): void
    {
        [$controller, $repository] = $this->controller([4]);

        $controller->setActive(
            $this->request([], ['dwelling_ids' => ['4', '8'], 'set_active' => '1']),
            $repository,
        );

        Assert::same($this->set, [[4, true]]);
    }

    public function nothingTickedChangesNothingAndSaysSo(): void
    {
        [$controller, $repository] = $this->controller([4]);

        $controller->setActive(
            $this->request(['page' => '3'], ['set_active' => '0']),
            $repository,
        );

        Assert::same($this->set, []);
        Assert::same($this->flashed, [['warning', 'dwellings.set.none']]);
        Assert::same($this->redirects, [['dwelling/index', [], ['page' => '3']]]);
    }

    public function aButtonValueThatIsNeitherSetsNothing(): void
    {
        [$controller, $repository] = $this->controller([4]);

        $controller->setActive(
            $this->request([], ['dwelling_ids' => ['4'], 'set_active' => 'x']),
            $repository,
        );

        Assert::same($this->set, []);
        Assert::same($this->flashed, [['warning', 'dwellings.set.none']]);
    }
}
