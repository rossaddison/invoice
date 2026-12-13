<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\CategoryPrimary;

use App\Auth\Permissions;
use App\Infrastructure\Persistence\CategoryPrimary\CategoryPrimary;
use App\Invoice\CategoryPrimary\CategoryPrimaryController;
use App\Invoice\CategoryPrimary\CategoryPrimaryForm;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use App\Invoice\CategoryPrimary\CategoryPrimaryService;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use App\User\UserService;
use Cycle\Database\Exception\StatementException\ConstrainException;
use Mockery as m;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Validator\Result;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * Adding and editing a run area: the calendar code must not belong to another area, and the user is told when it does.
 * The service, repository and form hydrator are mocks, so these tests cover what the controller does with the answers.
 */
#[Test]
final class CategoryPrimaryControllerTest
{
    /** @var \ArrayObject<int, array{string, array<string, mixed>}> */
    private \ArrayObject $rendered;

    /** @var \ArrayObject<int, string> */
    private \ArrayObject $redirects;

    private Psr17Factory $http;

    public function __construct()
    {
        $this->rendered = new \ArrayObject();
        $this->redirects = new \ArrayObject();
        $this->http = new Psr17Factory();
    }

    /**
     * @return array{CategoryPrimaryController, CategoryPrimaryService&m\MockInterface}
     */
    private function controller(): array
    {
        $this->rendered = new \ArrayObject();
        $this->redirects = new \ArrayObject();

        /** @var UserService&m\MockInterface $userService */
        $userService = m::mock(UserService::class);
        $userService->shouldReceive('hasPermission')->with(Permissions::VIEW_INV)->andReturn(true);
        $userService->shouldReceive('hasPermission')->with(Permissions::EDIT_INV)->andReturn(true);
        /** @var SessionInterface&m\MockInterface $session */
        $session = m::mock(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('test-session-id');
        $session->shouldReceive('get')->with('tfa_verified')->andReturn(true);
        /** @var TranslatorInterface&m\MockInterface $translator */
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => $id);
        /** @var Flash&m\MockInterface $flash */
        $flash = m::mock(Flash::class);
        $flash->shouldReceive('has')->andReturn(false);

        /** @var Response&m\MockInterface $page */
        $page = m::mock(Response::class);
        $rendered = $this->rendered;
        /** @var WebViewRenderer&m\MockInterface $views */
        $views = m::mock(WebViewRenderer::class);
        $views->shouldReceive('withControllerName')->andReturnSelf();
        $views->shouldReceive('withLayout')->andReturnSelf();
        $views->shouldReceive('render')->andReturnUsing(
            /** @param array<string, mixed> $parameters */
            static function (string $view, array $parameters = []) use ($rendered, $page): Response {
                $rendered->append([$view, $parameters]);
                return $page;
            }
        );

        /** @var Response&m\MockInterface $redirect */
        $redirect = m::mock(Response::class);
        $redirects = $this->redirects;
        /** @var WebControllerService&m\MockInterface $webService */
        $webService = m::mock(WebControllerService::class);
        $webService->shouldReceive('getRedirectResponse')->andReturnUsing(
            static function (string $route) use ($redirect, $redirects): Response {
                $redirects->append($route);
                return $redirect;
            }
        );

        /** @var CategoryPrimaryService&m\MockInterface $service */
        $service = m::mock(CategoryPrimaryService::class);
        /** @var DataResponseFactoryInterface&m\MockInterface $factory */
        $factory = m::mock(DataResponseFactoryInterface::class);
        /** @var SettingRepository&m\MockInterface $sR */
        $sR = m::mock(SettingRepository::class);

        return [
            new CategoryPrimaryController($service, $factory, $session, $sR, $translator, $userService, $views, $webService, $flash),
            $service,
        ];
    }

    private function hydrator(bool $valid): FormHydrator&m\MockInterface
    {
        /** @var FormHydrator&m\MockInterface $hydrator */
        $hydrator = m::mock(FormHydrator::class);
        $hydrator->shouldReceive('populateFromPostAndValidate')->andReturnUsing(
            static function (CategoryPrimaryForm $form) use ($valid): bool {
                $result = new Result();
                if (!$valid) {
                    $result->addError('Name is required.', [], ['name']);
                }
                $form->processValidationResult($result);
                return $valid;
            }
        );

        return $hydrator;
    }

    /**
     * @param array<string, string> $body
     */
    private function post(array $body): ServerRequestInterface
    {
        return $this->http->createServerRequest('POST', '/')->withParsedBody($body);
    }

    private function repository(?bool $codeInUse = null, ?int $exceptId = null): CategoryPrimaryRepository&m\MockInterface
    {
        /** @var CategoryPrimaryRepository&m\MockInterface $repository */
        $repository = m::mock(CategoryPrimaryRepository::class);
        if (null !== $codeInUse) {
            $repository->shouldReceive('repoCodeInUse')->once()->with('NE', $exceptId)->andReturn($codeInUse);
        }
        $repository->shouldReceive('repoCategoryPrimaryQuery')->with(8)->andReturn(new CategoryPrimary('Run area'));
        $repository->shouldReceive('repoCategoryPrimaryQuery')->with(99)->andReturn(null);
        /** @var EntityReader&m\MockInterface $all */
        $all = m::mock(EntityReader::class);
        $repository->shouldReceive('findAllPreloaded')->andReturn($all);

        return $repository;
    }

    /**
     * @return array<string, mixed>
     */
    private function lastParameters(): array
    {
        $all = $this->rendered->getArrayCopy();
        $last = end($all);

        return false === $last ? [] : $last[1];
    }

    public function addShowsTheFormOnGet(): void
    {
        [$controller] = $this->controller();

        $controller->add($this->http->createServerRequest('GET', '/'), $this->hydrator(true), $this->repository());

        Assert::same('_form', $this->rendered[0][0]);
        Assert::false(array_key_exists('codeError', $this->lastParameters()));
    }

    public function addSavesAnAreaWhoseCodeIsFree(): void
    {
        [$controller, $service] = $this->controller();
        $service->shouldReceive('saveCategoryPrimary')->once();

        $controller->add($this->post(['name' => 'Run area', 'abbreviated_name_code' => ' ne ']), $this->hydrator(true), $this->repository(false));

        Assert::same(['categoryprimary/index'], $this->redirects->getArrayCopy());
        Assert::same(0, $this->rendered->count());
    }

    public function addRefusesACodeAnotherAreaUsesAndSaysSo(): void
    {
        [$controller, $service] = $this->controller();
        $service->shouldReceive('saveCategoryPrimary')->never();

        $controller->add($this->post(['name' => 'Run area', 'abbreviated_name_code' => 'NE']), $this->hydrator(true), $this->repository(true));

        Assert::same('category.primary.code.in.use', $this->lastParameters()['codeError']);
        Assert::same(0, $this->redirects->count());
    }

    public function addTellsTheUserWhenTheDatabaseRefusesADuplicateCode(): void
    {
        [$controller, $service] = $this->controller();
        $service->shouldReceive('saveCategoryPrimary')->once()->andThrow(new ConstrainException(new \PDOException('duplicate'), 'INSERT'));

        $controller->add($this->post(['name' => 'Run area', 'abbreviated_name_code' => 'NE']), $this->hydrator(true), $this->repository(false));

        Assert::same('category.primary.code.in.use', $this->lastParameters()['codeError']);
        Assert::same(0, $this->redirects->count());
    }

    public function editTellsTheUserWhenTheDatabaseRefusesADuplicateCode(): void
    {
        [$controller, $service] = $this->controller();
        $service->shouldReceive('saveCategoryPrimary')->once()->andThrow(new ConstrainException(new \PDOException('duplicate'), 'UPDATE'));

        $controller->edit($this->post(['name' => 'Run area', 'abbreviated_name_code' => 'NE']), $this->hydrator(true), $this->repository(false, 8), 8);

        Assert::same('category.primary.code.in.use', $this->lastParameters()['codeError']);
        Assert::same(0, $this->redirects->count());
    }

    public function addShowsTheValidationErrorsOfAnInvalidForm(): void
    {
        [$controller, $service] = $this->controller();
        $service->shouldReceive('saveCategoryPrimary')->never();

        $controller->add($this->post(['name' => '']), $this->hydrator(false), $this->repository());

        Assert::same(['name' => ['Name is required.']], $this->lastParameters()['errors']);
        Assert::true($this->lastParameters()['form'] instanceof CategoryPrimaryForm);
        Assert::false(array_key_exists('codeError', $this->lastParameters()));
    }

    public function editShowsTheFormOnGet(): void
    {
        [$controller] = $this->controller();

        $controller->edit($this->http->createServerRequest('GET', '/'), $this->hydrator(true), $this->repository(), 8);

        Assert::same('_form', $this->rendered[0][0]);
        Assert::same(['id' => 8], $this->lastParameters()['actionArguments']);
    }

    public function editLetsAnAreaKeepItsOwnCode(): void
    {
        [$controller, $service] = $this->controller();
        $service->shouldReceive('saveCategoryPrimary')->once();

        // the repository is asked about code NE excluding area 8, and answers that no other area has it
        $controller->edit($this->post(['name' => 'Run area', 'abbreviated_name_code' => 'NE']), $this->hydrator(true), $this->repository(false, 8), 8);

        Assert::same(['categoryprimary/index'], $this->redirects->getArrayCopy());
    }

    public function editRefusesACodeAnotherAreaUsesAndSaysSo(): void
    {
        [$controller, $service] = $this->controller();
        $service->shouldReceive('saveCategoryPrimary')->never();

        $controller->edit($this->post(['name' => 'Run area', 'abbreviated_name_code' => 'NE']), $this->hydrator(true), $this->repository(true, 8), 8);

        Assert::same('category.primary.code.in.use', $this->lastParameters()['codeError']);
        Assert::same(0, $this->redirects->count());
    }

    public function editShowsTheValidationErrorsOfAnInvalidForm(): void
    {
        [$controller, $service] = $this->controller();
        $service->shouldReceive('saveCategoryPrimary')->never();

        $controller->edit($this->post(['name' => '']), $this->hydrator(false), $this->repository(), 8);

        Assert::same(['name' => ['Name is required.']], $this->lastParameters()['errors']);
        Assert::false(array_key_exists('codeError', $this->lastParameters()));
    }

    public function editSendsYouBackToTheListWhenTheAreaIsGone(): void
    {
        [$controller] = $this->controller();

        $controller->edit($this->http->createServerRequest('GET', '/'), $this->hydrator(true), $this->repository(), 99);

        Assert::same(['categoryprimary/index'], $this->redirects->getArrayCopy());
        Assert::same(0, $this->rendered->count());
    }
}
