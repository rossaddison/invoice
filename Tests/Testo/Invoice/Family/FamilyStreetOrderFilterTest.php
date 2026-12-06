<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Auth\Permissions;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\Family\Family;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Family\FamilyController;
use App\Invoice\Family\FamilyCustomFieldProcessor;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\Family\FamilyService;
use App\Invoice\FamilyCustom\FamilyCustomService;
use App\Invoice\Setting\SettingRepository;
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
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The street order page can be limited to one category (primary, a run) and/or one secondary category (an area of the run):
 * ?category_primary_id=N and ?category_secondary_id=N show only those streets, and the page is given the categories and
 * the secondary categories for its dropdowns. Once a category is chosen only its own areas are offered. Anything that is not a plain number shows every
 * street, as the page always did. Virtual data only.
 */
#[Test]
final class FamilyStreetOrderFilterTest
{
    /** @var array<string, mixed> */
    private array $rendered = [];

    /** @var array<string, mixed> the last partial (the PDF's HTML) and what it was given */
    private array $partial = [];

    /** @var list<int> the street ids the PDF asked the dwelling repository about */
    private array $askedForDwellings = [];

    /** @var list<array{int, int}> */
    private array $asked = [];

    /** @var list<list<int>> the areas of the chosen category handed to the query, one list per visit */
    private array $askedAreas = [];

    /** A dwelling repository that hands back one note-bearing dwelling for street 7, and keeps the street ids it was asked about. */
    private function dwellings(): DwellingRepository
    {
        /** @var DwellingRepository&m\MockInterface $dwellings */
        $dwellings = m::mock(DwellingRepository::class);
        $dwellings->shouldReceive('repoActiveByFamilyIdsQuery')->andReturnUsing(
            function (array $familyIds): array {
                /** @var list<int> $familyIds */
                $this->askedForDwellings = $familyIds;
                $dwelling = new Dwelling(family_id: 7, house_number_numeric: 12, note: 'Virtual note');

                return [$dwelling];
            },
        );

        return $dwellings;
    }

    /**
     * @param array<string, string> $query
     */
    private function visit(array $query, bool $pdf = false): void
    {
        $this->partial = [];
        $this->askedForDwellings = [];
        $this->rendered = [];
        $this->asked = [];
        $this->askedAreas = [];

        /** @var WebViewRenderer&m\MockInterface $renderer */
        $renderer = m::mock(WebViewRenderer::class);
        $renderer->shouldReceive('withControllerName')->andReturnSelf();
        $renderer->shouldReceive('withLayout')->andReturnSelf();
        $renderer->shouldReceive('renderPartialAsString')->andReturnUsing(
            function (string $view, array $parameters = []): string {
                /** @var array<string, mixed> $parameters */
                $this->partial = ['view' => $view] + $parameters;

                return '';
            },
        );
        $renderer->shouldReceive('render')->andReturnUsing(
            function (string $view, array $parameters = []): ResponseInterface {
                /** @var array<string, mixed> $parameters */
                $this->rendered = ['view' => $view] + $parameters;

                return new GuzzleResponse(200);
            },
        );
        /** @var UserService&m\MockInterface $userService */
        $userService = m::mock(UserService::class);
        $userService->shouldReceive('hasPermission')->with(Permissions::VIEW_INV)->andReturn(true);
        $userService->shouldReceive('hasPermission')->with(Permissions::EDIT_INV)->andReturn(true);
        /** @var SessionInterface&m\MockInterface $session */
        $session = m::mock(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('test-session-id');
        $session->shouldReceive('get')->with('tfa_verified')->andReturn(true);
        /** @var UrlGeneratorInterface&m\MockInterface $urlGenerator */
        $urlGenerator = m::mock(UrlGeneratorInterface::class);
        $urlGenerator->shouldReceive('generate')->andReturn('/family/reorder');
        /** @var TranslatorInterface&m\MockInterface $translator */
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => $id);
        /** @var Flash&m\MockInterface $flash */
        $flash = m::mock(Flash::class);
        $flash->shouldReceive('has')->andReturn(false);
        $flash->shouldReceive('get')->andReturn([]);

        $controller = new FamilyController(
            TypedMock::of(FamilyService::class),
            TypedMock::of(FamilyCustomService::class),
            TypedMock::of(FamilyCustomFieldProcessor::class),
            TypedMock::of(DataResponseFactoryInterface::class),
            $urlGenerator,
            $session,
            TypedMock::of(SettingRepository::class),
            $translator,
            $userService,
            $renderer,
            TypedMock::of(WebControllerService::class),
            $flash,
        );

        /** @var FamilyRepository&m\MockInterface $families */
        $families = m::mock(FamilyRepository::class);
        $families->shouldReceive('findAllByStreetOrder')->andReturnUsing(
            function (int $secondaryId = 0, int $categoryId = 0, array $areas = []): EntityReader {
                $this->asked[] = [$secondaryId, $categoryId];
                /** @var list<int> $areas */
                $this->askedAreas[] = $areas;

                $reader = TypedMock::of(EntityReader::class);
                // the page also reads the category's streets for its route, so the reader must be iterable
                $reader->shouldReceive('getIterator')->andReturnUsing(static function (): \Generator {
                    $street = new Family(family_name: 'Virtual Lane');
                    $street->setId(7);
                    yield $street;
                });

                return $reader;
            },
        );
        /** @var CategorySecondaryRepository&m\MockInterface $secondaries */
        $secondaries = m::mock(CategorySecondaryRepository::class);
        $secondaries->shouldReceive('optionsDataCategorySecondaries')->andReturn([3 => 'Virtual Area A', 4 => 'Virtual Area B']);
        $secondaries->shouldReceive('optionsDataCategorySecondariesWithCategoryPrimaryId')->with(1)->andReturn([3 => 'Virtual Area A']);
        /** @var CategoryPrimaryRepository&m\MockInterface $categories */
        $categories = m::mock(CategoryPrimaryRepository::class);
        $categories->shouldReceive('optionsDataCategoryPrimaries')->andReturn([1 => 'Virtual Area']);
        /** @var Request&m\MockInterface $request */
        $request = m::mock(Request::class);
        $request->shouldReceive('getQueryParams')->andReturn($query);

        if ($pdf) {
            $controller->streetOrderPdfHtml($request, $families, $secondaries, $categories, $this->dwellings());

            return;
        }
        $controller->streetOrder($request, $families, $secondaries, $categories);
    }

    public function aSecondaryCategoryLimitsTheStreetsToThatArea(): void
    {
        $this->visit(['category_secondary_id' => '4']);

        Assert::same($this->asked, [[4, 0]]);
        Assert::same($this->rendered['secondaryId'], 4);
        Assert::same($this->rendered['view'], 'street_order');
    }

    public function noChoiceShowsEveryStreet(): void
    {
        $this->visit([]);

        Assert::same($this->asked, [[0, 0]]);
        Assert::same($this->rendered['secondaryId'], 0);
        Assert::same($this->rendered['categoryId'], 0);
    }

    public function anythingThatIsNotANumberShowsEveryStreet(): void
    {
        $this->visit(['category_secondary_id' => '4; DROP', 'category_primary_id' => 'x']);

        Assert::same($this->asked, [[0, 0]]);
    }

    public function aCategoryLimitsTheStreetsToThatCategory(): void
    {
        $this->visit(['category_primary_id' => '1']);

        // the route of the whole category is read first, then the streets the page lists
        Assert::same($this->asked, [[0, 1], [0, 1]]);
        Assert::same($this->rendered['categoryId'], 1);
    }

    public function aCategoryAndASecondaryCategoryTogetherLimitTheStreetsToBoth(): void
    {
        $this->visit(['category_secondary_id' => '4', 'category_primary_id' => '1']);

        // the route is of the whole category whatever area is chosen; the list is of that area
        Assert::same($this->asked, [[0, 1], [4, 1]]);
    }

    public function thePageGetsTheCategoriesAndSecondaryCategoriesForItsDropdowns(): void
    {
        $this->visit([]);
        Assert::same($this->rendered['categories'], [1 => 'Virtual Area']);

        Assert::same($this->rendered['secondaries'], [3 => 'Virtual Area A', 4 => 'Virtual Area B']);
    }

    public function onceACategoryIsChosenOnlyItsAreasAreOffered(): void
    {
        $this->visit(['category_primary_id' => '1']);

        Assert::same($this->rendered['secondaries'], [3 => 'Virtual Area A']);
    }

    public function theAreasOfTheChosenCategoryAreHandedToTheQuery(): void
    {
        $this->visit(['category_primary_id' => '1']);

        Assert::same($this->askedAreas, [[3], [3]]);
    }

    public function noCategoryHandsNoAreasToTheQuery(): void
    {
        $this->visit(['category_secondary_id' => '4']);

        Assert::same($this->askedAreas, [[]]);
    }

    public function theRunSheetPdfIsGivenTheSameFiltersAsThePage(): void
    {
        $this->visit(['category_primary_id' => '1', 'category_secondary_id' => '3'], true);

        Assert::same($this->partial['view'], '//invoice/family/street_order_pdf');
        Assert::same($this->partial['categoryId'], 1);
        Assert::same($this->partial['secondaryId'], 3);
        Assert::same($this->partial['secondaries'], [3 => 'Virtual Area A']);
        // the same two reads as the page: the whole category for the route, then the area for the list
        Assert::same($this->asked, [[0, 1], [3, 1]]);
    }

    public function theRunSheetPdfKnowsEveryAreaByNameForItsAreaColumn(): void
    {
        $this->visit([], true);

        Assert::same($this->partial['allAreas'], [3 => 'Virtual Area A', 4 => 'Virtual Area B']);
        Assert::same($this->partial['title'], 'street.order.run.sheet');
        Assert::same($this->partial['routeLegs'], []);
    }

    public function theRunSheetPdfListsEachStreetsActiveDwellingsWithTheirNotes(): void
    {
        $this->visit([], true);

        // the dwellings of all the listed streets are fetched in one query, and handed over grouped by street
        Assert::same($this->askedForDwellings, [7]);
        $this->assertGroupedBy7($this->partial['dwellingsByStreet']);
    }

    private function assertGroupedBy7(mixed $grouped): void
    {
        Assert::true(is_array($grouped));
        Assert::same(array_keys($grouped), [7]);
        /** @var array<int, list<Dwelling>> $grouped */
        Assert::same($grouped[7][0]->getNote(), 'Virtual note');
        Assert::same($grouped[7][0]->getHouseNumberDisplay(), '12');
    }
}
