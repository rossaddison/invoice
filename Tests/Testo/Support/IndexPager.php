<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

use App\Auth\Permissions;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\Worker\WorkerController;
use App\Invoice\WorkerCompany\WorkerCompanyService;
use App\Service\WebControllerService;
use App\User\UserService;
use Mockery as m;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * Calls a list controller's index() through its own signature, with mocks for what it asks for (the query
 * page, the route page, a request, a current route, repositories), and says which page the list shows.
 * The page is read back from the paginator handed to the view; no rows are read, so the reader is a bare mock.
 *
 * Shared by the Testo and the PHPUnit index pager tests, so each framework asserts in its own way.
 */
final class IndexPager
{
    private const SETTING_LIST_LIMIT = 5;

    /** @var \ArrayObject<int, array<string, mixed>> */
    private \ArrayObject $rendered;

    private SettingRepository $settings;

    /** Whether the request names an invoice item and a quote item. */
    public bool $itemIds = true;

    /**
     * The item id each item query was asked for, by repository method.
     *
     * @var array<string, list<int>>
     */
    public array $itemQueries = [];

    public function __construct()
    {
        $this->rendered = new \ArrayObject();
        $this->settings = TypedMock::of(SettingRepository::class);
    }

    /**
     * @param class-string $controllerClass
     * @param array<string, object> $given constructor arguments by parameter name
     * @return int the page the list shows
     */
    public function pageShown(
        string $controllerClass,
        ?string $queryPage,
        ?string $routePage,
        array $given = [],
    ): int {
        $this->rendered = new \ArrayObject();
        $this->itemQueries = [];
        $rendered = $this->rendered;
        if (WorkerController::class === $controllerClass && !isset($given['workerCompanyService'])) {
            $companies = TypedMock::of(WorkerCompanyService::class);
            $companies->shouldReceive('companyIdsByWorker')->andReturn([]);
            $given['workerCompanyService'] = $companies;
        }

        $userService = TypedMock::of(UserService::class);
        $userService->shouldReceive('hasPermission')->with(Permissions::VIEW_INV)->andReturn(true);
        $userService->shouldReceive('hasPermission')->with(Permissions::EDIT_INV)->andReturn(true);
        $session = TypedMock::of(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('test-session-id');
        $session->shouldReceive('get')->with('tfa_verified')->andReturn(true);
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => $id);
        $flash = TypedMock::of(Flash::class);
        $flash->shouldReceive('has')->andReturn(false);
        $flash->shouldReceive('add');
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('positiveListLimit')->andReturn(self::SETTING_LIST_LIMIT);
        $settings->shouldReceive('getSetting')->andReturn((string) self::SETTING_LIST_LIMIT);
        $settings->shouldReceive('gridSummary')->andReturn('');
        $this->settings = $settings;

        $page = TypedMock::of(Response::class);
        $views = TypedMock::of(WebViewRenderer::class);
        $views->shouldReceive('withControllerName')->andReturnSelf();
        $views->shouldReceive('withLayout')->andReturnSelf();
        $views->shouldReceive('renderPartialAsString')->andReturn('');
        $views->shouldReceive('render')->andReturnUsing(
            /** @param array<string, mixed> $parameters */
            static function (string $view, array $parameters = []) use ($rendered, $page): Response {
                $rendered->append($parameters);
                return $page;
            }
        );

        $controller = TypedMock::build($controllerClass, $given + [
            'userService' => $userService,
            'session' => $session,
            'translator' => $translator,
            'flash' => $flash,
            'sR' => $settings,
            'webViewRenderer' => $views,
            'webService' => TypedMock::of(WebControllerService::class),
        ]);

        $method = new \ReflectionMethod($controller, 'index');
        $arguments = [];
        foreach ($method->getParameters() as $parameter) {
            $arguments[$parameter->getName()] = $this->argumentFor($parameter, $queryPage, $routePage);
        }
        $method->invokeArgs($controller, $arguments);

        $parameters = $this->rendered[0] ?? [];
        $paginator = $parameters['paginator'] ?? null;
        if (!$paginator instanceof OffsetPaginator) {
            throw new \LogicException('The list was not given a paginator.');
        }
        return $paginator->getCurrentPage();
    }

    private function argumentFor(
        \ReflectionParameter $parameter,
        ?string $queryPage,
        ?string $routePage,
    ): object|int|string|null {
        $name = $parameter->getName();
        if ('queryPage' === $name) {
            return $queryPage;
        }
        if ('page' === $name) {
            // #[RouteArgument('page')], typed int or string
            $type = $parameter->getType();
            $isInt = $type instanceof \ReflectionNamedType && 'int' === $type->getName();
            return $isInt ? (int) ($routePage ?? 1) : ($routePage ?? '1');
        }
        $type = $parameter->getType();
        $typeName = $type instanceof \ReflectionNamedType ? $type->getName() : '';
        if (CurrentRoute::class === $typeName) {
            $route = TypedMock::of(CurrentRoute::class);
            $route->shouldReceive('getArgument')->andReturnUsing(
                static fn (string $argument, ?string $default = null): ?string => 'page' === $argument
                    ? ($routePage ?? $default)
                    : $default
            );
            return $route;
        }
        if (ServerRequestInterface::class === $typeName) {
            $request = (new Psr17Factory())->createServerRequest('GET', '/');
            // the item lists are opened for one invoice or quote item
            $query = $this->itemIds
                ? ['inv_item_id' => '1', 'quote_item_id' => '1']
                : [];
            if (null !== $queryPage) {
                $query['page'] = $queryPage;
            }
            $request = $request->withQueryParams($query);
            return null === $routePage ? $request : $request->withAttribute('page', $routePage);
        }
        if (SettingRepository::class === $typeName) {
            return $this->settings;
        }
        if (!class_exists($typeName) && !interface_exists($typeName)) {
            return null;
        }
        return str_ends_with($typeName, 'Repository') ? $this->repository($typeName) : TypedMock::of($typeName);
    }

    /**
     * @param class-string $class
     */
    private function repository(string $class): object
    {
        $reader = TypedMock::of(EntityReader::class);
        $reader->shouldReceive('read')->andReturn([]);
        $reader->shouldReceive('withSort')->andReturnSelf();
        $repository = TypedMock::of($class);
        // the readers the list controllers ask their repository for
        $methods = ['findAllPreloaded', 'repoInvItemquery', 'repoQuoteItemquery'];
        foreach ($methods as $method) {
            $repository->shouldReceive($method)->andReturnUsing(
                function (int ...$arguments) use ($method, $reader): object {
                    foreach ($arguments as $itemId) {
                        $this->itemQueries[$method][] = $itemId;
                    }
                    return $reader;
                },
            );
        }
        return $repository;
    }
}
