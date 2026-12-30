<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Auth\Permissions;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\Family\FamilyController;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\Family\FamilyService;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\TaxRate\TaxRateRepository;
use App\Invoice\Unit\UnitRepository;
use App\Service\WebControllerService;
use App\User\UserService;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Mockery as m;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Tests\Testo\Support\TypedMock;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Reader\Filter\Equals;
use Yiisoft\Data\Reader\FilterInterface;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\DataResponse\ResponseFactory\HtmlResponseFactory;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Widget\WidgetFactory;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The family list opens in the order the work is done: category primary, then
 * category secondary, then the street's place in the run, then the id so that
 * streets that tie keep one order from page to page. A column heading still
 * replaces it. Virtual data only.
 */
#[Test]
final class FamilyIndexDefaultSortTest
{
    /** @var array<string, mixed> what the list page was given */
    private array $rendered = [];

    /** @var Sort|null the sort the list's reader was asked to apply */
    private ?Sort $sorted = null;

    /** @var FilterInterface|null the filter the list's reader was given */
    private ?FilterInterface $filtered = null;

    /** @param array<string, string> $query */
    private function visit(array $query): void
    {
        $this->rendered = [];
        $this->sorted = null;
        $this->filtered = null;

        /** @var WebViewRenderer&m\MockInterface $renderer */
        $renderer = m::mock(WebViewRenderer::class);
        $renderer->shouldReceive('withControllerName')->andReturnSelf();
        $renderer->shouldReceive('withLayout')->andReturnSelf();
        $renderer->shouldReceive('renderPartialAsString')->andReturn('');
        $renderer->shouldReceive('render')->andReturnUsing(
            function (string $view, array $parameters = []): ResponseInterface {
                /** @var array<string, mixed> $parameters */
                $this->rendered = ['view' => $view] + $parameters;

                return new GuzzleResponse(200);
            },
        );
        /** @var UserService&m\MockInterface $userService */
        $userService = m::mock(UserService::class);
        foreach ([Permissions::VIEW_INV, Permissions::EDIT_INV] as $permission) {
            $userService->shouldReceive('hasPermission')
                ->with($permission)
                ->andReturn(true);
        }
        /** @var SessionInterface&m\MockInterface $session */
        $session = m::mock(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('test-session-id');
        $session->shouldReceive('get')->with('tfa_verified')->andReturn(true);
        /** @var UrlGeneratorInterface&m\MockInterface $urlGenerator */
        $urlGenerator = m::mock(UrlGeneratorInterface::class);
        $urlGenerator->shouldReceive('generate')->andReturn('/family/index');
        /** @var TranslatorInterface&m\MockInterface $translator */
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(
            static fn (string $id): string => $id,
        );
        /** @var Flash&m\MockInterface $flash */
        $flash = m::mock(Flash::class);
        $flash->shouldReceive('has')->andReturn(false);
        $flash->shouldReceive('get')->andReturn([]);
        /** @var SettingRepository&m\MockInterface $settings */
        $settings = m::mock(SettingRepository::class);
        $settings->shouldReceive('positiveListLimit')->andReturn(10);
        $settings->shouldReceive('gridSummary')->andReturn('');
        $settings->shouldReceive('getSetting')->andReturn('');

        // the list builds its widget through the widget factory
        $definitions = [
            UrlGeneratorInterface::class => $urlGenerator,
            TranslatorInterface::class => $translator,
            CurrentRoute::class => new CurrentRoute(),
        ];
        WidgetFactory::initialize(
            new Container(ContainerConfig::create()->withDefinitions($definitions)),
        );

        $controller = new FamilyController(
            TypedMock::of(FamilyService::class),
            TypedMock::of(\App\Invoice\FamilyCustom\FamilyCustomService::class),
            TypedMock::of(\App\Invoice\Family\FamilyCustomFieldProcessor::class),
            TypedMock::of(DataResponseFactoryInterface::class),
            $urlGenerator,
            $session,
            $settings,
            $translator,
            $userService,
            $renderer,
            TypedMock::of(WebControllerService::class),
            $flash,
        );

        $reader = TypedMock::of(EntityReader::class);
        $reader->shouldReceive('getLimit')->andReturn(null);
        $reader->shouldReceive('getOffset')->andReturn(0);
        $reader->shouldReceive('withSort')->andReturnUsing(
            function (?Sort $sort) use ($reader): EntityReader {
                $this->sorted = $sort;

                return $reader;
            },
        );
        $reader->shouldReceive('withFilter')->andReturnUsing(
            function (FilterInterface $filter) use ($reader): EntityReader {
                $this->filtered = $filter;

                return $reader;
            },
        );
        $reader->shouldReceive(
            'withLimit',
            'withOffset',
            'withToken',
            'withReadingTokenRelation',
        )->andReturn($reader);
        $reader->shouldReceive('count')->andReturn(0);
        $reader->shouldReceive('getIterator')->andReturnUsing(
            static fn (): \Generator => yield from [],
        );
        /** @var FamilyRepository&m\MockInterface $families */
        $families = m::mock(FamilyRepository::class);
        $families->shouldReceive('findAllFiltered')->andReturn($reader);
        /** @var CategoryPrimaryRepository&m\MockInterface $primaries */
        $primaries = m::mock(CategoryPrimaryRepository::class);
        $primaries->shouldReceive('optionsDataCategoryPrimaries')->andReturn([]);
        /** @var CategorySecondaryRepository&m\MockInterface $secondaries */
        $secondaries = m::mock(CategorySecondaryRepository::class);
        $secondaries->shouldReceive('optionsDataCategorySecondaries')->andReturn([]);
        /** @var TaxRateRepository&m\MockInterface $taxRates */
        $taxRates = m::mock(TaxRateRepository::class);
        $taxRates->shouldReceive('findAllPreloaded')->andReturn($reader);
        /** @var UnitRepository&m\MockInterface $units */
        $units = m::mock(UnitRepository::class);
        $units->shouldReceive('findAllPreloaded')->andReturn($reader);
        /** @var Request&m\MockInterface $request */
        $request = m::mock(Request::class);
        $request->shouldReceive('getQueryParams')->andReturn($query);
        $request->shouldReceive('getParsedBody')->andReturn(null);
        $request->shouldReceive('hasHeader')->andReturn(false);

        $controller->index(
            $request,
            TypedMock::of(HtmlResponseFactory::class),
            $families,
            $primaries,
            $secondaries,
            $taxRates,
            $units,
        );
    }

    /** @return list<string> the fields in the order the query sorts them */
    private function sortedBy(Sort $sort): array
    {
        return array_map('strval', array_keys($sort->getCriteria()));
    }

    public function theListOpensByPrimaryThenSecondaryThenStreetOrder(): void
    {
        $sort = Sort::only(FamilyController::SORTABLE)
            ->withOrderString(FamilyController::DEFAULT_SORT);

        Assert::same(
            array_slice($this->sortedBy($sort), 0, 3),
            ['category_primary_id', 'category_secondary_id', 'street_sort_order'],
        );
        Assert::same(
            $sort->getOrder(),
            [
                'category_primary_id' => 'asc',
                'category_secondary_id' => 'asc',
                'street_sort_order' => 'asc',
                'id' => 'asc',
            ],
        );
    }

    public function streetsThatTieKeepOneOrderBecauseTheIdComesLast(): void
    {
        $sort = Sort::only(FamilyController::SORTABLE)
            ->withOrderString(FamilyController::DEFAULT_SORT);

        Assert::same(array_slice($this->sortedBy($sort), 0, 4)[3], 'id');
        Assert::same(array_key_last($sort->getOrder()), 'id');
    }

    public function aColumnHeadingStillReplacesTheDefault(): void
    {
        $sort = Sort::only(FamilyController::SORTABLE)
            ->withOrderString('-family_name');

        Assert::same($sort->getOrder(), ['family_name' => 'desc']);
        Assert::same($this->sortedBy($sort)[0], 'family_name');
    }

    public function aFieldThatIsNotListedIsNotSorted(): void
    {
        $sort = Sort::only(FamilyController::SORTABLE)
            ->withOrderString('password');

        Assert::false(in_array('password', $this->sortedBy($sort), true));
    }

    public function theListPageOpensInTheDefaultOrder(): void
    {
        $this->visit([]);

        Assert::same($this->rendered['view'], 'index');
        Assert::same($this->rendered['sortString'], FamilyController::DEFAULT_SORT);
        Assert::true($this->sorted instanceof Sort);
        Assert::same(
            array_slice($this->sortedBy($this->sorted), 0, 4),
            [
                'category_primary_id',
                'category_secondary_id',
                'street_sort_order',
                'id',
            ],
        );
    }

    public function aSortInTheAddressReplacesTheDefaultOnTheListPage(): void
    {
        $this->visit(['sort' => '-family_name']);

        Assert::same($this->rendered['sortString'], '-family_name');
        Assert::true($this->sorted instanceof Sort);
        Assert::same($this->sortedBy($this->sorted)[0], 'family_name');
    }

    public function theStreetFilterInTheAddressReachesTheListPage(): void
    {
        $this->visit(['family_name' => '12']);

        Assert::same($this->rendered['familyId'], 12);
        // the one street is asked for by its id
        Assert::true($this->filtered instanceof Equals);
        Assert::same($this->rendered['streets'], []);
    }

    public function noStreetIsChosenUnlessTheAddressNamesOne(): void
    {
        $this->visit(['family_name' => 'abc']);

        Assert::same($this->rendered['familyId'], 0);
        Assert::true(null === $this->filtered);
    }}
