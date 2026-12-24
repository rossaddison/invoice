<?php

declare(strict_types=1);

namespace Tests\PHPUnit\Invoice\Messages;

use App\Infrastructure\Persistence\As4Message\As4Message;
use App\Infrastructure\Persistence\As4Message\CycleOrmAs4MessageRepository;
use App\Infrastructure\Persistence\PeppolMessage\PeppolMessage;
use App\Invoice\As4\As4MessageController;
use App\Invoice\Peppol\PeppolMessageController;
use App\Invoice\Peppol\PeppolMessageRepository;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use App\User\UserService;
use Cycle\Database\DatabaseInterface;
use Cycle\ORM\Select;
use HttpSoft\Message\ResponseFactory;
use HttpSoft\Message\ServerRequest;
use Mockery as m;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Writer\EntityWriter;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The As4 and Peppol message lists page: the page comes from ?page=, is held
 * between the first and the last page the rows fill, and the search filters
 * go on narrowing the rows. 25 rows, 10 to a page. Virtual data only.
 *
 * @psalm-type Controller = PeppolMessageController|As4MessageController
 */
final class MessageListPagingTest extends TestCase
{
    private const int ROWS = 25;

    private const int PAGE_SIZE = 10;

    /** @var array<array-key, mixed> */
    private array $rendered = [];

    /** @var list<array<array-key, mixed>> the conditions the list was narrowed by */
    private array $conditions = [];

    #[\Override]
    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }

    /** @return Select<object> */
    private function select(): Select
    {
        $this->conditions = [];
        $select = TypedMock::of(Select::class);
        $select->shouldReceive('andWhere')->andReturnUsing(
            function (mixed ...$condition) use ($select): Select {
                $this->conditions[] = $condition;
                return $select;
            },
        );
        $select->shouldReceive('count')->andReturn(self::ROWS);
        // EntityReader asks for the driver only to choose its LIKE handler
        $select->shouldReceive('getDriver')->andReturn(null);
        return $select;
    }

    /** @return Select<PeppolMessage> */
    private function peppolSelect(): Select
    {
        /** @var Select<PeppolMessage> $select */
        $select = $this->select();
        return $select;
    }

    /** @return Select<As4Message> */
    private function as4Select(): Select
    {
        /** @var Select<As4Message> $select */
        $select = $this->select();
        return $select;
    }

    /**
     * @param class-string<Controller> $controller
     * @return Controller
     */
    private function controller(
        string $controller,
    ): PeppolMessageController|As4MessageController {
        $this->rendered = [];
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')
            ->andReturnUsing(static fn (string $id): string => $id);
        $flash = TypedMock::of(Flash::class);
        $flash->shouldReceive('has')->andReturn(false);
        $session = TypedMock::of(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('session-1');
        $session->shouldReceive('get')->with('tfa_verified')->andReturn(true);
        $users = TypedMock::of(UserService::class);
        $users->shouldReceive('hasPermission')->andReturn(true);
        $renderer = TypedMock::of(WebViewRenderer::class);
        $renderer->shouldReceive('withControllerName')->andReturnSelf();
        $renderer->shouldReceive('withLayout')->andReturnSelf();
        $renderer->shouldReceive('render')->andReturnUsing(
            /** @param array<array-key, mixed> $parameters */
            function (string $_view, array $parameters = []): ResponseInterface {
                $this->rendered = $parameters;
                return (new ResponseFactory())->createResponse(200);
            },
        );
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('positiveListLimit')
            ->andReturn(self::PAGE_SIZE);
        $writer = TypedMock::of(EntityWriter::class);
        $repository = PeppolMessageController::class === $controller
            ? new PeppolMessageRepository($this->peppolSelect(), $writer)
            : new CycleOrmAs4MessageRepository(
                $this->as4Select(),
                $writer,
                TypedMock::of(DatabaseInterface::class),
            );
        $given = [
            'flash' => $flash,
            'translator' => $translator,
            'session' => $session,
            'userService' => $users,
            'webViewRenderer' => $renderer,
            'webService' => TypedMock::of(WebControllerService::class),
            'sR' => $settings,
            PeppolMessageController::class === $controller
                ? 'peppolMessageRepository' : 'as4MessageRepository' => $repository,
        ];
        return TypedMock::build($controller, $given);
    }

    /**
     * @return array<string, array{class-string<Controller>}>
     */
    public static function lists(): array
    {
        return [
            'Peppol messages' => [PeppolMessageController::class],
            'As4 messages' => [As4MessageController::class],
        ];
    }

    /**
     * @param class-string<Controller> $controller
     * @param array<string, string> $query
     */
    private function pageShown(string $controller, array $query): int
    {
        $list = $this->controller($controller);
        $list->index((new ServerRequest(queryParams: $query)));
        $paginator = $this->rendered['paginator'] ?? null;
        $this->assertInstanceOf(OffsetPaginator::class, $paginator);
        $this->assertSame(self::PAGE_SIZE, $paginator->getPageSize());
        return $paginator->getCurrentPage();
    }

    /**
     * @param class-string<Controller> $controller
     */
    #[DataProvider('lists')]
    public function testTheListShowsThePageTheQueryNames(string $controller): void
    {
        $this->assertSame(1, $this->pageShown($controller, []));
        $this->assertSame(2, $this->pageShown($controller, ['page' => '2']));
        $this->assertSame(3, $this->pageShown($controller, ['page' => '3']));
    }

    /**
     * @param class-string<Controller> $controller
     */
    #[DataProvider('lists')]
    public function testAPageOutOfRangeOrNotANumberIsHeldInRange(
        string $controller,
    ): void {
        $this->assertSame(3, $this->pageShown($controller, ['page' => '9']));
        $this->assertSame(1, $this->pageShown($controller, ['page' => '0']));
        $this->assertSame(1, $this->pageShown($controller, ['page' => 'x']));
    }

    /**
     * @param class-string<Controller> $controller
     */
    #[DataProvider('lists')]
    public function testTheSearchFiltersStillNarrowThePagedRows(
        string $controller,
    ): void {
        $filter = PeppolMessageController::class === $controller
            ? 'recipient_id' : 'receiver_party_id';
        $this->pageShown($controller, [$filter => 'Virtual', 'page' => '2']);
        $this->assertCount(1, $this->conditions);
        $this->assertSame($filter, $this->conditions[0][0]);
        $this->assertSame('%Virtual%', $this->conditions[0][2]);
    }
}
