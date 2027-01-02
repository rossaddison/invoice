<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ChangeLog;

use App\Infrastructure\Persistence\ChangeLog\ChangeLog;
use App\Infrastructure\Persistence\User\User;
use App\Invoice\ChangeLog\ChangeLogController;
use App\Invoice\ChangeLog\ChangeLogFacets;
use App\Invoice\ChangeLog\ChangeLogFilter;
use App\Invoice\ChangeLog\ChangeLogRepository;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use App\User\UserRepository;
use App\User\UserService;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The administrators' change log page: the filters reach the repository and
 * the login of each person on the page reaches the view. Virtual data only.
 */
#[Test]
final class ChangeLogControllerTest
{
    /** @var array<string, bool|int|string|array|object|null> what the view got */
    private array $rendered = [];

    /** @var list<int> the user ids looked up, in order */
    private array $lookups = [];

    /**
     * @param list<ChangeLog> $rows
     * @return EntityReader<array-key, object>
     */
    private function reader(array $rows): EntityReader
    {
        /** @var EntityReader<array-key, object>&m\MockInterface $reader */
        $reader = TypedMock::of(EntityReader::class);
        $reader->shouldReceive('getIterator')->andReturnUsing(
            static function () use ($rows): \Generator {
                yield from $rows;
            },
        );
        $reader->shouldReceive('withLimit')->andReturnSelf();
        $reader->shouldReceive('withOffset')->andReturnSelf();
        $reader->shouldReceive('read')->andReturn($rows);
        $reader->shouldReceive('count')->andReturn(count($rows));
        $reader->shouldReceive('getLimit')->andReturn(null);

        return $reader;
    }

    private function row(int $id, ?int $userId): ChangeLog
    {
        $row = new ChangeLog(user_id: $userId, entity_role: 'dwelling');
        $row->setId($id);

        return $row;
    }

    /**
     * @param array{table?: string, user?: string} $query filter values
     * @param list<ChangeLog> $rows
     * @param list<array{string, int}> $asked table and user of each list call
     * @return int the response status
     */
    private function call(
        array $query,
        array $rows,
        array &$asked,
        bool $admin = true,
    ): int
    {
        $this->rendered = [];
        $this->lookups = [];
        $userService = TypedMock::of(UserService::class);
        $userService->shouldReceive('hasPermission')->andReturn(true);
        $userService->shouldReceive('isCurrentUserAdmin')->andReturn($admin);
        $webService = TypedMock::of(WebControllerService::class);
        $webService->shouldReceive('getNotFoundResponse')
            ->andReturnUsing(static fn (): GuzzleResponse => new GuzzleResponse(404));
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')
            ->andReturnUsing(static fn (string $key): string => $key);
        $renderer = TypedMock::of(WebViewRenderer::class);
        $renderer->shouldReceive('withControllerName')->andReturnSelf();
        $renderer->shouldReceive('withLayout')->andReturnSelf();
        $renderer->shouldReceive('renderPartialAsString')->andReturn('');
        $renderer->shouldReceive('render')->andReturnUsing(
            /** @param array<string, bool|int|string|array|object|null> $parameters */
            function (string $view, array $parameters): GuzzleResponse {
                $this->rendered = $parameters;

                return new GuzzleResponse(200);
            },
        );
        $session = TypedMock::of(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('test-session-id');
        $session->shouldReceive('get')->with('tfa_verified')->andReturn(true);
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('positiveListLimit')->andReturn(10);
        $settings->shouldReceive('getSetting')->andReturn('10');
        $flash = TypedMock::of(Flash::class);
        $flash->shouldReceive('has')->andReturn(false);
        $log = TypedMock::of(ChangeLogRepository::class);
        $log->shouldReceive('repoListQuery')->andReturnUsing(
            function (ChangeLogFilter $filter) use (&$asked, $rows): EntityReader {
                $asked[] = [(string) $filter->filterTable, $filter->userId()];

                return $this->reader($rows);
            },
        );
        $facets = TypedMock::of(ChangeLogFacets::class);
        $facets->shouldReceive('userIds')->andReturn([5, 6]);
        $facets->shouldReceive('roles')->andReturn(['dwelling', 'family']);
        $person = TypedMock::of(User::class);
        $person->shouldReceive('getLogin')->andReturn('virtual.admin');
        $users = TypedMock::of(UserRepository::class);
        $users->shouldReceive('findByPK')->andReturnUsing(
            function (int $id) use ($person): ?User {
                $this->lookups[] = $id;

                return $id === 5 ? $person : null;
            },
        );

        $controller = new ChangeLogController(
            $webService,
            $userService,
            $translator,
            $renderer,
            $session,
            $settings,
            $flash,
        );
        $filter = new ChangeLogFilter();
        $filter->filterTable = $query['table'] ?? null;
        $filter->filterUser = $query['user'] ?? null;
        $response = $controller->index($log, $users, $filter, $facets, '1', null);

        return $response->getStatusCode();
    }

    public function anObserverIsRefusedEvenWithTheSharedPermission(): void
    {
        $asked = [];
        $status = $this->call([], [], $asked, false);

        Assert::same($status, 404);
        Assert::same($asked, []);
    }

    public function theFiltersReachTheRepository(): void
    {
        $asked = [];
        $this->call(['table' => 'dwelling', 'user' => '5'], [], $asked);

        Assert::same($asked, [['dwelling', 5]]);
    }

    public function withoutFiltersEverythingIsListed(): void
    {
        $asked = [];
        $this->call([], [], $asked);

        Assert::same($asked, [['', 0]]);
    }

    public function theViewGetsTheLoginsAndTablesForTheFilterMenus(): void
    {
        $asked = [];
        $this->call([], [], $asked);

        Assert::same(
            $this->rendered['logins'],
            [5 => 'virtual.admin', 6 => ''],
        );
        Assert::same($this->lookups, [5, 6]);
        Assert::same($this->rendered['tables'], ['dwelling', 'family']);
    }
}
