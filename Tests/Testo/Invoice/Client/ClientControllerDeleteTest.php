<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Client;

use App\Infrastructure\Persistence\Client\Client;
use App\Invoice\Client\ClientController;
use App\Invoice\Client\ClientRepository;
use App\Invoice\Client\ClientService;
use App\Service\WebControllerService;
use Psr\Http\Message\ResponseInterface;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Http\Header;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;
use App\User\UserService;
use HttpSoft\Message\ResponseFactory;

/**
 * Deleting a client that is already gone (a stale page, or the same delete sent twice). The lookup returns null, and a null must
 * never reach the repository: its writer throws a TypeError, which the controller's own catch (\Exception) does not catch, so
 * it was a 500. It is a "Client not found" message and a redirect now, and nothing is written. Virtual data only.
 */
#[Test]
final class ClientControllerDeleteTest
{
    /** @var list<array{string, string}> the flash messages added: level and text */
    private array $flashed = [];

    /**
     * @return array{ClientController, ClientRepository&\Mockery\MockInterface}
     */
    private function controller(?Client $found): array
    {
        $this->flashed = [];
        $repository = TypedMock::of(ClientRepository::class);
        $service = new ClientService($repository);

        $clients = TypedMock::of(ClientRepository::class);
        $clients->shouldReceive('repoClientqueryOrig')->with(7)->andReturn($found);

        $flash = TypedMock::of(Flash::class);
        // the FlashMessage trait only adds a message it does not already hold
        $flash->shouldReceive('has')->andReturn(false);
        $flash->shouldReceive('add')->andReturnUsing(function (string $level, string $message): void {
            $this->flashed[] = [$level, $message];
        });

        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => '[' . $id . ']');

        $webService = TypedMock::of(WebControllerService::class);
        $webService->shouldReceive('getRedirectResponse')->andReturnUsing(
            static fn (string $url): ResponseInterface => (new ResponseFactory())->createResponse(302)->withHeader(Header::LOCATION, $url),
        );

        // BaseController sets its view renderer up in the constructor: a signed-in editor with a verified session
        $session = TypedMock::of(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('session-1');
        $session->shouldReceive('get')->with('tfa_verified')->andReturn(true);
        $userService = TypedMock::of(UserService::class);
        $userService->shouldReceive('hasPermission')->andReturn(true);
        $renderer = TypedMock::of(WebViewRenderer::class);
        $renderer->shouldReceive('withControllerName')->andReturnSelf();
        $renderer->shouldReceive('withLayout')->andReturnSelf();

        $controller = TypedMock::build(ClientController::class, [
            'clientService' => $service,
            'flash' => $flash,
            'translator' => $translator,
            'webService' => $webService,
            'session' => $session,
            'userService' => $userService,
            'webViewRenderer' => $renderer,
        ]);
        $this->clients = $clients;

        return [$controller, $repository];
    }

    private ?ClientRepository $clients = null;

    private function route(): CurrentRoute
    {
        $route = TypedMock::of(CurrentRoute::class);
        $route->shouldReceive('getArgument')->with('id')->andReturn('7');

        return $route;
    }

    private function clients(): ClientRepository
    {
        return $this->clients ?? throw new \LogicException('controller() first');
    }

    public function aClientThatIsGoneIsReportedAndNothingIsDeleted(): void
    {
        [$controller, $repository] = $this->controller(null);
        $repository->shouldNotReceive('delete');

        $response = $controller->delete($this->route(), $this->clients());

        Assert::same($response->getStatusCode(), 302);
        Assert::same($response->getHeaderLine(Header::LOCATION), 'client/index');
        Assert::same($this->flashed, [['warning', '[client.not.found]']]);
    }

    public function aClientThatExistsIsDeletedAsBefore(): void
    {
        $client = new Client();
        $client->setId(7);
        [$controller, $repository] = $this->controller($client);
        $repository->shouldReceive('delete')->once()->with($client);

        $response = $controller->delete($this->route(), $this->clients());

        Assert::same($response->getHeaderLine(Header::LOCATION), 'client/index');
        Assert::same($this->flashed, [['info', '[record.successfully.deleted]']]);
    }
}
