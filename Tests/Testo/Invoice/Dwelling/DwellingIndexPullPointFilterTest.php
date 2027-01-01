<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Auth\Permissions;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\Dwelling\DwellingController;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Dwelling\DwellingService;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use App\User\UserService;
use Cycle\ORM\Select;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Mockery as m;
use Psr\Http\Message\ServerRequestInterface as Request;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The dwelling list's "Pull points only" choice (?pull_point=1): the index
 * action asks the repository for pull points only and hands the choice to the
 * view, so the checkbox stays ticked and the page links keep it. Virtual data
 * only.
 */
#[Test]
final class DwellingIndexPullPointFilterTest
{
    /** @var array<array-key, mixed> what the index action gave the view */
    private array $rendered = [];

    /**
     * @return EntityReader<array-key, object>
     */
    private function emptyReader(): EntityReader
    {
        /** @var EntityReader<array-key, object>&m\MockInterface $reader */
        $reader = TypedMock::of(EntityReader::class);
        $reader->shouldReceive('getIterator')->andReturnUsing(
            static function (): \Generator {
                yield from [];
            },
        );
        $reader->shouldReceive('withLimit')->andReturnSelf();
        $reader->shouldReceive('withOffset')->andReturnSelf();
        $reader->shouldReceive('count')->andReturn(0);
        $reader->shouldReceive('getLimit')->andReturn(null);

        return $reader;
    }

    /**
     * @param list<array{bool|null, int, bool}> $asked the repository's calls
     */
    private function call(array $query, array &$asked): void
    {
        $this->rendered = [];
        $service = TypedMock::of(DwellingService::class);
        $factory = TypedMock::of(DataResponseFactoryInterface::class);
        $userService = TypedMock::of(UserService::class);
        $userService->shouldReceive('hasPermission')
            ->with(Permissions::VIEW_INV)->andReturn(true);
        $userService->shouldReceive('hasPermission')
            ->with(Permissions::EDIT_INV)->andReturn(true);
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')
            ->andReturnUsing(static fn (string $key): string => $key);
        $renderer = TypedMock::of(WebViewRenderer::class);
        $renderer->shouldReceive('withControllerName')->andReturnSelf();
        $renderer->shouldReceive('withLayout')->andReturnSelf();
        $renderer->shouldReceive('renderPartialAsString')->andReturn('');
        $renderer->shouldReceive('render')->andReturnUsing(
            function (string $view, array $parameters): GuzzleResponse {
                $this->rendered = $parameters;

                return new GuzzleResponse(200);
            },
        );
        $session = TypedMock::of(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('test-session-id');
        $session->shouldReceive('get')->with('tfa_verified')->andReturn(true);
        $webService = TypedMock::of(WebControllerService::class);
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('positiveListLimit')->andReturn(10);
        $settings->shouldReceive('getSetting')->andReturn('10');
        $flash = TypedMock::of(Flash::class);
        $flash->shouldReceive('has')->andReturn(false);
        $dwellings = TypedMock::of(DwellingRepository::class);
        $dwellings->shouldReceive('repoListQuery')->andReturnUsing(
            function (?bool $active, int $family, bool $pullPoints) use (&$asked): EntityReader {
                $asked[] = [$active, $family, $pullPoints];

                return $this->emptyReader();
            },
        );
        $families = TypedMock::of(FamilyRepository::class);
        $families->shouldReceive('findAllPreloaded')->andReturn($this->emptyReader());
        $primaries = TypedMock::of(CategoryPrimaryRepository::class);
        $primaries->shouldReceive('optionsDataCategoryPrimaries')->andReturn([]);
        $secondaries = TypedMock::of(CategorySecondaryRepository::class);
        $secondaries->shouldReceive('optionsDataCategorySecondaries')->andReturn([]);
        $request = TypedMock::of(Request::class);
        $request->shouldReceive('getQueryParams')->andReturn($query);

        $controller = new DwellingController(
            $service,
            $factory,
            $session,
            $userService,
            $renderer,
            $webService,
            $settings,
            $translator,
            $flash,
        );
        $controller->index($dwellings, $families, $primaries, $secondaries, $settings, $request);
    }

    public function thePullPointChoiceReachesTheRepositoryAndTheView(): void
    {
        $asked = [];
        $this->call(['pull_point' => '1'], $asked);

        Assert::same($asked, [[true, 0, true]]);
        Assert::true($this->rendered['pullPointsOnly']);
    }

    public function withoutTheChoiceEveryDwellingIsListed(): void
    {
        $asked = [];
        $this->call([], $asked);

        Assert::same($asked, [[true, 0, false]]);
        Assert::false($this->rendered['pullPointsOnly']);
    }

    public function theChoiceCombinesWithTheStreetAndTheInactiveList(): void
    {
        $asked = [];
        $this->call(['pull_point' => '1', 'family_id' => '4', 'active' => '0'], $asked);

        Assert::same($asked, [[false, 4, true]]);
    }
}
