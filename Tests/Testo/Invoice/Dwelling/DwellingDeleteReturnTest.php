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
 * Deleting a dwelling returns to the list the delete link was clicked on: the same street, Active/Inactive choice and
 * page, whether the delete worked, the dwelling was already gone, or the delete failed. Virtual data only.
 */
#[Test]
final class DwellingDeleteReturnTest
{
    /** @var list<array{string, array<array-key, mixed>, array<array-key, mixed>}> */
    private array $redirects = [];

    /** @return array{0: DwellingController, 1: DwellingRepository} */
    private function controller(?Dwelling $dwelling, bool $deleteFails = false): array
    {
        $this->redirects = [];
        /** @var DwellingService&m\MockInterface $service */
        $service = m::mock(DwellingService::class);
        if ($deleteFails) {
            $service->shouldReceive('deleteDwelling')->andThrow(new \RuntimeException('cannot delete'));
        } else {
            $service->shouldReceive('deleteDwelling');
        }
        /** @var DataResponseFactoryInterface&m\MockInterface $factory */
        $factory = m::mock(DataResponseFactoryInterface::class);
        /** @var UserService&m\MockInterface $userService */
        $userService = m::mock(UserService::class);
        $userService->shouldReceive('hasPermission')->with(Permissions::VIEW_INV)->andReturn(true);
        $userService->shouldReceive('hasPermission')->with(Permissions::EDIT_INV)->andReturn(true);
        /** @var TranslatorInterface&m\MockInterface $translator */
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $key): string => $key);
        /** @var WebViewRenderer&m\MockInterface $webViewRenderer */
        $webViewRenderer = m::mock(WebViewRenderer::class);
        $webViewRenderer->shouldReceive('withControllerName')->andReturnSelf();
        $webViewRenderer->shouldReceive('withLayout')->andReturnSelf();
        /** @var SessionInterface&m\MockInterface $session */
        $session = m::mock(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('test-session-id');
        $session->shouldReceive('get')->with('tfa_verified')->andReturn(true);
        /** @var WebControllerService&m\MockInterface $webService */
        $webService = m::mock(WebControllerService::class);
        $webService->shouldReceive('getRedirectResponse')->andReturnUsing(
            function (string $url, array $arguments = [], array $query = []): ResponseInterface {
                $this->redirects[] = [$url, $arguments, $query];

                return new GuzzleResponse(302);
            },
        );
        /** @var SettingRepository&m\MockInterface $sR */
        $sR = m::mock(SettingRepository::class);
        /** @var Flash&m\MockInterface $flash */
        $flash = m::mock(Flash::class);
        $flash->shouldReceive('add');
        $flash->shouldReceive('has')->andReturn(false);

        /** @var DwellingRepository&m\MockInterface $repository */
        $repository = m::mock(DwellingRepository::class);
        $repository->shouldReceive('repoDwellingQuery')->with(5)->andReturn($dwelling);

        return [
            new DwellingController($service, $factory, $session, $userService, $webViewRenderer, $webService, $sR, $translator, $flash),
            $repository,
        ];
    }

    /** @param array<string, string> $query */
    private function request(array $query): Request
    {
        /** @var Request&m\MockInterface $request */
        $request = m::mock(Request::class);
        $request->shouldReceive('getQueryParams')->andReturn($query);

        return $request;
    }

    public function aDeleteReturnsToTheStreetChoiceAndPageItWasClickedOn(): void
    {
        [$controller, $repository] = $this->controller(new Dwelling(family_id: 4));

        $controller->delete($repository, 5, $this->request(['family_id' => '4', 'active' => '0', 'page' => '2']));

        Assert::same($this->redirects, [['dwelling/index', [], ['family_id' => '4', 'active' => '0', 'page' => '2']]]);
    }

    public function aDeleteFromThePlainListReturnsToThePlainList(): void
    {
        [$controller, $repository] = $this->controller(new Dwelling(family_id: 4));

        $controller->delete($repository, 5, $this->request([]));

        Assert::same($this->redirects, [['dwelling/index', [], []]]);
    }

    public function aDwellingAlreadyGoneStillReturnsToTheList(): void
    {
        [$controller, $repository] = $this->controller(null);

        $controller->delete($repository, 5, $this->request(['family_id' => '4']));

        Assert::same($this->redirects, [['dwelling/index', [], ['family_id' => '4']]]);
    }

    public function aFailedDeleteStillReturnsToTheList(): void
    {
        [$controller, $repository] = $this->controller(new Dwelling(family_id: 4), deleteFails: true);

        $controller->delete($repository, 5, $this->request(['page' => '3']));

        Assert::same($this->redirects, [['dwelling/index', [], ['page' => '3']]]);
    }
}
