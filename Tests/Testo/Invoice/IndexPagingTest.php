<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice;

use App\Auth\Permissions;
use App\Invoice\CategoryPrimary\CategoryPrimaryController;
use App\Invoice\CategorySecondary\CategorySecondaryController;
use App\Invoice\FromDropDown\FromDropDownController;
use App\Invoice\Group\GroupController;
use App\Invoice\InvRecurring\InvRecurringController;
use App\Invoice\PaymentPeppol\PaymentPeppolController;
use App\Invoice\PostalAddress\PostalAddressController;
use App\Invoice\ProductProperty\ProductPropertyController;
use App\Invoice\Profile\ProfileController;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\Unit\UnitController;
use App\Invoice\Worker\WorkerController;
use App\Invoice\WorkerCompany\WorkerCompanyService;
use App\Service\WebControllerService;
use App\User\UserService;
use Mockery as m;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The index pagers: the grid links to ?page=N, so each list must show the page the query names,
 * the route's page when the query names none, and page 1 when neither does.
 *
 * Each controller is built from mocks and its index() is called with whatever its signature asks for
 * (the query page, the route page, a request, a current route, repositories). The page is read back
 * from the paginator handed to the view; no rows are read, so the reader is a bare mock.
 */
#[Test]
final class IndexPagingTest
{
    private const SETTING_LIST_LIMIT = 5;

    /** @var \ArrayObject<int, array<string, mixed>> */
    private \ArrayObject $rendered;

    private SettingRepository $settings;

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
    private function pageShown(
        string $controllerClass,
        ?string $queryPage,
        ?string $routePage,
        array $given = [],
    ): int {
        $this->rendered = new \ArrayObject();
        $rendered = $this->rendered;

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
            if (null !== $queryPage) {
                $request = $request->withQueryParams(['page' => $queryPage]);
            }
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
        $repository = TypedMock::of($class);
        $repository->shouldReceive('findAllPreloaded')->andReturn($reader);
        return $repository;
    }

    /**
     * @param class-string $controllerClass
     * @param array<string, object> $given
     */
    private function assertPaging(string $controllerClass, array $given = []): void
    {
        Assert::same(3, $this->pageShown($controllerClass, '3', null, $given), 'the query page');
        Assert::same(2, $this->pageShown($controllerClass, null, '2', $given), 'the route page');
        Assert::same(3, $this->pageShown($controllerClass, '3', '2', $given), 'the query beats the route');
        Assert::same(1, $this->pageShown($controllerClass, null, null, $given), 'page 1 by default');
    }

    #[Test]
    public function categoryPrimaryShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(CategoryPrimaryController::class);
    }

    #[Test]
    public function categorySecondaryShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(CategorySecondaryController::class);
    }

    #[Test]
    public function fromDropDownShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(FromDropDownController::class);
    }

    #[Test]
    public function groupShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(GroupController::class);
    }

    #[Test]
    public function invRecurringShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(InvRecurringController::class);
    }

    #[Test]
    public function paymentPeppolShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(PaymentPeppolController::class);
    }

    #[Test]
    public function postalAddressShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(PostalAddressController::class);
    }

    #[Test]
    public function productPropertyShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(ProductPropertyController::class);
    }

    #[Test]
    public function profileShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(ProfileController::class);
    }

    #[Test]
    public function unitShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(UnitController::class);
    }

    #[Test]
    public function workerShowsThePageTheQueryNames(): void
    {
        $companies = TypedMock::of(WorkerCompanyService::class);
        $companies->shouldReceive('companyIdsByWorker')->andReturn([]);
        $this->assertPaging(WorkerController::class, ['workerCompanyService' => $companies]);
    }
}
