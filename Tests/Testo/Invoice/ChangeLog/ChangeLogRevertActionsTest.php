<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ChangeLog;

use App\Invoice\ChangeLog\ChangeLogActorInterface;
use App\Invoice\ChangeLog\ChangeLogController;
use App\Invoice\ChangeLog\ChangeRevertPlan;
use App\Invoice\ChangeLog\ChangeReverter;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLite\MemoryConnectionConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use Cycle\ORM\Schema;
use Cycle\ORM\SchemaInterface;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;
use App\User\UserService;
use App\User\UserRepository;

/**
 * The two reversal actions: the confirmation page and the click that does it.
 * A real reverter on in-memory SQLite, virtual 'note' data.
 */
#[Test]
final class ChangeLogRevertActionsTest
{
    /** @var list<array{string, string}> flashes queued: level, message key */
    private array $flashes = [];

    /** @var array<string, bool|int|string|array|object|null> */
    private array $rendered = [];

    private function database(): DatabaseInterface
    {
        $database = new DatabaseManager(new DatabaseConfig([
            'default' => 'default',
            'databases' => ['default' => ['connection' => 'sqlite']],
            'connections' => [
                'sqlite' => new SQLiteDriverConfig(
                    connection: new MemoryConnectionConfig(),
                ),
            ],
        ]))->database();
        $database->execute(
            'CREATE TABLE change_log (id INTEGER PRIMARY KEY AUTOINCREMENT,'
            . ' changed_at TEXT, user_id INTEGER, action TEXT,'
            . ' entity_role TEXT, entity_id TEXT, route TEXT, changes TEXT,'
            . ' reverted_at TEXT, reverted_by_user_id INTEGER)',
        );
        $database->execute('CREATE TABLE note (id INTEGER PRIMARY KEY, title TEXT)');
        $database->execute("INSERT INTO note VALUES (7, 'Virtual after')");
        $database->insert('change_log')->values([
            'action' => 'update', 'entity_role' => 'note', 'entity_id' => '7',
            'changes' => '{"title":{"old":"Virtual before","new":"Virtual after"}}',
        ])->run();
        return $database;
    }

    private function title(DatabaseInterface $database): string
    {
        /** @var list<array{title: string}> $rows */
        $rows = $database->select()->from('note')->fetchAll();
        return $rows[0]['title'];
    }

    private function reverter(DatabaseInterface $database): ChangeReverter
    {
        $schema = new Schema([
            'note' => [
                SchemaInterface::TABLE => 'note',
                SchemaInterface::PRIMARY_KEY => 'id',
                SchemaInterface::COLUMNS => ['id' => 'id', 'title' => 'title'],
            ],
        ]);
        $actor = new readonly class implements ChangeLogActorInterface {
            #[\Override]
            public function userId(): ?int
            {
                return 9;
            }

            #[\Override]
            public function route(): ?string
            {
                return 'changelog/revert';
            }
        };
        return new ChangeReverter($database, $schema, $actor);
    }

    private function controller(bool $admin): ChangeLogController
    {
        $this->flashes = [];
        $this->rendered = [];
        $userService = TypedMock::of(UserService::class);
        $userService->shouldReceive('hasPermission')->andReturn(true);
        $userService->shouldReceive('isCurrentUserAdmin')->andReturn($admin);
        $webService = TypedMock::of(WebControllerService::class);
        $webService->shouldReceive('getNotFoundResponse')
            ->andReturnUsing(static fn (): GuzzleResponse => new GuzzleResponse(404));
        $webService->shouldReceive('getRedirectResponse')
            ->andReturnUsing(static fn (): GuzzleResponse => new GuzzleResponse(302));
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')
            ->andReturnUsing(static fn (string $key): string => $key);
        $renderer = TypedMock::of(WebViewRenderer::class);
        $renderer->shouldReceive('withControllerName')->andReturnSelf();
        $renderer->shouldReceive('withLayout')->andReturnSelf();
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
        $flash = TypedMock::of(Flash::class);
        $flash->shouldReceive('has')->andReturn(false);
        $flash->shouldReceive('add')->andReturnUsing(
            function (string $level, string $message) use ($flash): Flash {
                $this->flashes[] = [$level, $message];
                return $flash;
            },
        );
        return new ChangeLogController(
            $webService,
            $userService,
            $translator,
            $renderer,
            $session,
            $settings,
            $flash,
        );
    }

    public function theConfirmationPageCarriesThePlan(): void
    {
        $database = $this->database();

        $status = $this->controller(true)
            ->revertForm($this->reverter($database), 1)->getStatusCode();

        Assert::same($status, 200);
        Assert::same($this->rendered['id'], 1);
        $plan = $this->rendered['plan'];
        Assert::true($plan instanceof ChangeRevertPlan && $plan->isPossible());
    }

    public function clickingRevertsAndSaysSo(): void
    {
        $database = $this->database();

        $status = $this->controller(true)
            ->revert($this->reverter($database), 1)->getStatusCode();

        Assert::same($status, 302);
        Assert::same($this->flashes, [['info', 'change.log.revert.done']]);

        Assert::same($this->title($database), 'Virtual before');
    }

    public function aRefusedRevertSaysWhy(): void
    {
        $database = $this->database();
        $database->execute("UPDATE note SET title = 'Virtual later'");

        $this->controller(true)->revert($this->reverter($database), 1);

        Assert::same($this->flashes, [['danger', 'change.log.refuse.changed']]);
    }

    public function anObserverGetsNothingAndChangesNothing(): void
    {
        $database = $this->database();
        $reverter = $this->reverter($database);
        $controller = $this->controller(false);

        Assert::same($controller->revertForm($reverter, 1)->getStatusCode(), 404);
        Assert::same($controller->revert($reverter, 1)->getStatusCode(), 404);

        Assert::same($this->title($database), 'Virtual after');
        Assert::same($this->flashes, []);
    }
}
