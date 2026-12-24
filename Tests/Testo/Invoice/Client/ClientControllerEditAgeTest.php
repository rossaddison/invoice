<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Client;

use App\Infrastructure\Persistence\Client\Client;
use App\Invoice\Client\ClientController;
use App\Invoice\Client\ClientDwellingPicker;
use App\Invoice\Client\ClientEditDeps;
use App\Invoice\Client\ClientForm;
use App\Invoice\Client\ClientFormPane;
use App\Invoice\Client\ClientNameGuard;
use App\Invoice\Client\ClientRepository;
use App\Invoice\Client\ClientService;
use App\Invoice\ClientCustom\ClientCustomRepository;
use App\Invoice\CustomField\CustomFieldRepository;
use App\Invoice\CustomValue\CustomValueRepository;
use App\Invoice\PostalAddress\PostalAddressRepository;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use App\User\UserService;
use HttpSoft\Message\ResponseFactory;
use HttpSoft\Message\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Http\Header;
use Yiisoft\Http\Method;
use Yiisoft\Hydrator\Hydrator;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Validator\Validator;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * Posting the client edit form with an age under 16: the save is refused and the form comes back with the age's message
 * for the view, opening on the Details tab where the age is. A valid age saves and leaves for the client list. Virtual
 * data only.
 */
#[Test]
final class ClientControllerEditAgeTest
{
    private const int CLIENT = 709;

    /** @var array<string, mixed>|null the parameters the form view was rendered with */
    private ?array $rendered = null;

    /** @var list<array{string, string}> */
    private array $flashed = [];

    /** @return EntityReader<array-key, array|object> */
    private function emptyReader(): EntityReader
    {
        $reader = TypedMock::of(EntityReader::class);
        $reader->shouldReceive('getIterator')->andReturnUsing(static function (): \Generator {
            yield from [];
        });

        return $reader;
    }

    private function response(int $status): ResponseInterface
    {
        return (new ResponseFactory())->createResponse($status);
    }

    /**
     * @return array{ClientController, ClientRepository&\Mockery\MockInterface, ClientEditDeps}
     */
    private function build(): array
    {
        $this->rendered = null;
        $this->flashed = [];

        $client = new Client();
        $client->setId(self::CLIENT);

        $repository = TypedMock::of(ClientRepository::class);
        $repository->shouldReceive('repoClientqueryOrig')->with(self::CLIENT)->andReturn($client);

        $flash = TypedMock::of(Flash::class);
        $flash->shouldReceive('has')->andReturn(false);
        $flash->shouldReceive('add')->andReturnUsing(function (string $level, string $message): void {
            $this->flashed[] = [$level, $message];
        });

        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => '[' . $id . ']');

        $webService = TypedMock::of(WebControllerService::class);
        $webService->shouldReceive('getRedirectResponse')->andReturnUsing(
            fn (string $url): ResponseInterface => $this->response(302)->withHeader(Header::LOCATION, $url),
        );

        $session = TypedMock::of(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('session-1');
        $session->shouldReceive('get')->with('tfa_verified')->andReturn(true);
        $userService = TypedMock::of(UserService::class);
        $userService->shouldReceive('hasPermission')->andReturn(true);

        $renderer = TypedMock::of(WebViewRenderer::class);
        $renderer->shouldReceive('withControllerName')->andReturnSelf();
        $renderer->shouldReceive('withLayout')->andReturnSelf();
        $renderer->shouldReceive('renderPartialAsString')->andReturn('');
        $renderer->shouldReceive('render')->andReturnUsing(
            function (string $_view, array $parameters): ResponseInterface {
                /** @var array<string, mixed> $parameters */
                $this->rendered = $parameters;

                return $this->response(200);
            },
        );

        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')->andReturn('');

        $controller = TypedMock::build(ClientController::class, [
            'clientService' => new ClientService($repository),
            'flash' => $flash,
            'translator' => $translator,
            'webService' => $webService,
            'session' => $session,
            'userService' => $userService,
            'webViewRenderer' => $renderer,
            'sR' => $settings,
        ]);

        $postalAddresses = TypedMock::of(PostalAddressRepository::class);
        $postalAddresses->shouldReceive('repoClientAll')->andReturn($this->emptyReader());
        $postalAddresses->shouldReceive('repoClientCount')->andReturn(0);
        $customFields = TypedMock::of(CustomFieldRepository::class);
        $customFields->shouldReceive('repoTablequery')->andReturn($this->emptyReader());
        $customValues = TypedMock::of(CustomValueRepository::class);
        $customValues->shouldReceive('fixCfValueToCf')->andReturn([]);
        $clientCustoms = TypedMock::of(ClientCustomRepository::class);
        $clientCustoms->shouldReceive('repoClientCount')->andReturn(0);
        $picker = TypedMock::of(ClientDwellingPicker::class);
        $picker->shouldReceive('forClient')->andReturn(['options' => [], 'data' => []]);
        $guard = TypedMock::of(ClientNameGuard::class);
        $guard->shouldReceive('errorsForEdit')->andReturn([]);

        $deps = new ClientEditDeps(
            $repository,
            $clientCustoms,
            $customFields,
            $customValues,
            $postalAddresses,
            $picker,
            $guard,
        );

        return [$controller, $repository, $deps];
    }

    private function route(): CurrentRoute
    {
        $route = TypedMock::of(CurrentRoute::class);
        $route->shouldReceive('getArgument')->andReturnUsing(
            static fn (string $name, mixed $_default = null): mixed => match ($name) {
                'id' => (string) self::CLIENT,
                'origin' => 'edit',
                default => 'en',
            },
        );

        return $route;
    }

    private function post(string $age): ServerRequest
    {
        return (new ServerRequest())->withMethod(Method::POST)->withParsedBody([
            'client_name' => 'Virtual Test',
            'client_email' => 'virtual@example.test',
            'client_active' => '0',
            'client_age' => $age,
        ]);
    }

    private function hydrator(): FormHydrator
    {
        return new FormHydrator(new Hydrator(), new Validator());
    }

    public function anAgeUnderSixteenIsRefusedAndTheFormComesBackWithTheMessage(): void
    {
        [$controller, $repository, $deps] = $this->build();
        $repository->shouldNotReceive('save');

        $response = $controller->edit($this->post('15'), $this->hydrator(), $this->route(), $deps);

        Assert::same($response->getStatusCode(), 200);
        Assert::notNull($this->rendered);
        /** @var array<string, list<string>> $errors */
        $errors = $this->rendered['errors'];
        Assert::true(isset($errors['client_age']));
        Assert::same(ClientFormPane::forErrors($errors), ClientFormPane::DETAILS);

        // the form object the view draws its fields from holds the same refusal, so the message shows under the age
        /** @var ClientForm $form */
        $form = $this->rendered['form'];
        Assert::false($form->isValid());
        Assert::true(isset($form->getValidationResult()->getErrorMessagesIndexedByProperty()['client_age']));
        Assert::same($form->client_age, 15);
    }

    public function anAgeOfSixteenIsSavedAndLeavesForTheClientList(): void
    {
        [$controller, $repository, $deps] = $this->build();
        $repository->shouldReceive('save')->once();

        $response = $controller->edit($this->post('16'), $this->hydrator(), $this->route(), $deps);

        Assert::same($response->getStatusCode(), 302);
        Assert::same($response->getHeaderLine(Header::LOCATION), 'client/index');
    }
}
