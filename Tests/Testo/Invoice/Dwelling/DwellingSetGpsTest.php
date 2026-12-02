<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Auth\Permissions;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Invoice\Dwelling\DwellingController;
use App\Invoice\Dwelling\DwellingGpsFix;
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
use Yiisoft\Json\Json;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The card's GPS button posts here (DwellingController::setGps). The reading replaces the Dwelling's coordinates,
 * so only a pull point may take one and anything doubtful is refused with a message.
 */
#[Test]
final class DwellingSetGpsTest
{
    /** @return array{0: DwellingController, 1: DwellingService&m\MockInterface} */
    private function controller(): array
    {
        /** @var DwellingService&m\MockInterface $service */
        $service = m::mock(DwellingService::class);

        /** @var DataResponseFactoryInterface&m\MockInterface $factory */
        $factory = m::mock(DataResponseFactoryInterface::class);
        $factory->shouldReceive('createResponse')->andReturnUsing(
            static fn (mixed $data = null): ResponseInterface => new GuzzleResponse(200, [], Json::encode($data)),
        );

        /** @var UserService&m\MockInterface $userService */
        $userService = m::mock(UserService::class);
        $userService->shouldReceive('hasPermission')->with(Permissions::VIEW_INV)->andReturn(true);
        $userService->shouldReceive('hasPermission')->with(Permissions::EDIT_INV)->andReturn(true);

        /** @var TranslatorInterface&m\MockInterface $translator */
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $key): string => match ($key) {
            'dwelling.gps.accuracy.poor' => 'within %s m',
            'dwelling.gps.saved' => 'saved to %s m',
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

        /** @var WebControllerService&m\MockInterface $webService */
        $webService = m::mock(WebControllerService::class);
        /** @var SettingRepository&m\MockInterface $sR */
        $sR = m::mock(SettingRepository::class);
        /** @var Flash&m\MockInterface $flash */
        $flash = m::mock(Flash::class);

        $controller = new DwellingController(
            $service,
            $factory,
            $session,
            $userService,
            $webViewRenderer,
            $webService,
            $sR,
            $translator,
            $flash,
        );

        return [$controller, $service];
    }

    private function request(mixed $body): Request
    {
        /** @var Request&m\MockInterface $request */
        $request = m::mock(Request::class);
        $request->shouldReceive('getParsedBody')->andReturn($body);
        return $request;
    }

    private function repository(?Dwelling $dwelling): DwellingRepository
    {
        /** @var DwellingRepository&m\MockInterface $repository */
        $repository = m::mock(DwellingRepository::class);
        $repository->shouldReceive('repoDwellingQuery')->with(5)->andReturn($dwelling);
        return $repository;
    }

    private function pullPoint(bool $pullPoint = true): Dwelling
    {
        $dwelling = new Dwelling(family_id: 1, house_number_numeric: 14, postcode: 'ZZ11AA', pull_point: $pullPoint);
        $dwelling->setId(5);
        return $dwelling;
    }

    /** @return array<string, mixed> */
    private function json(ResponseInterface $response): array
    {
        /** @var array<string, mixed> $data */
        $data = Json::decode((string) $response->getBody());
        return $data;
    }

    /** @return array<string, string> */
    private function reading(string $accuracy = '8.4'): array
    {
        return ['id' => '5', 'latitude' => '51.50735091', 'longitude' => '-0.12775829', 'accuracy' => $accuracy];
    }

    public function aGoodReadingAtAPullPointIsSavedAndTheNewCoordinatesAreReturned(): void
    {
        [$controller, $service] = $this->controller();
        $dwelling = $this->pullPoint();
        $service->shouldReceive('saveGps')->once()->withArgs(
            static fn (Dwelling $d, DwellingGpsFix $fix): bool => $d === $dwelling
                && $fix->latitude === 51.507351 && $fix->longitude === -0.127758,
        );

        $result = $this->json($controller->setGps($this->request($this->reading()), $this->repository($dwelling)));

        Assert::same($result['success'], true);
        Assert::same($result['latitude'], 51.507351);
        Assert::same($result['longitude'], -0.127758);
        Assert::same($result['message'], 'saved to 8 m');
    }

    public function aHouseThatIsNotAPullPointIsRefusedAndNothingIsSaved(): void
    {
        [$controller, $service] = $this->controller();
        $service->shouldReceive('saveGps')->never();

        $result = $this->json($controller->setGps($this->request($this->reading()), $this->repository($this->pullPoint(false))));

        Assert::same($result['success'], false);
        Assert::same($result['message'], 'dwelling.gps.not.pull.point');
    }

    public function aReadingWorseThanThirtyMetresIsRefusedWithTheLimitInTheMessage(): void
    {
        [$controller, $service] = $this->controller();
        $service->shouldReceive('saveGps')->never();

        $result = $this->json($controller->setGps($this->request($this->reading('45')), $this->repository($this->pullPoint())));

        Assert::same($result['success'], false);
        Assert::same($result['message'], 'within 30 m');
    }

    public function anInvalidReadingIsRefused(): void
    {
        [$controller, $service] = $this->controller();
        $service->shouldReceive('saveGps')->never();
        $body = ['id' => '5', 'latitude' => 'north', 'longitude' => '-0.1', 'accuracy' => '5'];

        $result = $this->json($controller->setGps($this->request($body), $this->repository($this->pullPoint())));

        Assert::same($result['success'], false);
        Assert::same($result['message'], 'dwelling.gps.invalid');
    }

    public function anUnknownDwellingIsRefused(): void
    {
        [$controller, $service] = $this->controller();
        $service->shouldReceive('saveGps')->never();

        $result = $this->json($controller->setGps($this->request($this->reading()), $this->repository(null)));

        Assert::same($result['success'], false);
        Assert::same($result['message'], 'dwelling.gps.invalid');
    }

    public function aRequestWithNoPostedBodyIsRefused(): void
    {
        [$controller, $service] = $this->controller();
        $service->shouldReceive('saveGps')->never();

        $result = $this->json($controller->setGps($this->request(null), $this->repository($this->pullPoint())));

        Assert::same($result['success'], false);
        Assert::same($result['message'], 'dwelling.gps.invalid');
    }
}
