<?php

declare(strict_types=1);

namespace Tests\PHPUnit\Invoice\Client;

use App\Infrastructure\Persistence\Client\Client;
use App\Invoice\Client\ClientController;
use App\Invoice\Client\ClientRepository;
use App\Invoice\Client\ClientViewDeps;
use App\Invoice\Inv\InvRepository;
use App\Invoice\Quote\QuoteRepository;
use App\Invoice\Setting\SettingRepository;
use App\User\UserService;
use HttpSoft\Message\ResponseFactory;
use HttpSoft\Message\ServerRequest;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * A pager click on one of the client page's tables asks for that table alone:
 * the client page answers with just that table, on the page that table's own
 * parameter names. Virtual data only.
 */
final class ClientViewTablesTest extends TestCase
{
    private const int CLIENT = 709;

    private ?string $view = null;

    /** @var array<array-key, mixed> */
    private array $data = [];

    #[\Override]
    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }

    private function controller(): ClientController
    {
        $this->view = null;
        $this->data = [];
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
        $renderer->shouldReceive('renderPartial')->andReturnUsing(
            /** @param array<array-key, mixed> $data */
            function (string $view, array $data = []): ResponseInterface {
                $this->view = $view;
                $this->data = $data;
                return (new ResponseFactory())->createResponse(200);
            },
        );
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')
            ->with('default_list_limit')->andReturn('4');
        return TypedMock::build(ClientController::class, [
            'flash' => $flash,
            'translator' => $translator,
            'session' => $session,
            'userService' => $users,
            'webViewRenderer' => $renderer,
            'sR' => $settings,
        ]);
    }

    private function deps(): ClientViewDeps
    {
        $client = new Client();
        $client->setId(self::CLIENT);
        $clients = TypedMock::of(ClientRepository::class);
        $clients->shouldReceive('repoClientqueryOrig')
            ->with(self::CLIENT)->andReturn($client);
        $rows = TypedMock::of(EntityReader::class);
        $invoices = TypedMock::of(InvRepository::class);
        $invoices->shouldReceive('byClientInvStatusCount')->andReturn(14);
        $invoices->shouldReceive('byClientInvStatus')->andReturn($rows);
        $invoices->shouldReceive('getStatuses')->andReturn([]);
        $quotes = TypedMock::of(QuoteRepository::class);
        $quotes->shouldReceive('byClientQuoteStatusCount')->andReturn(9);
        $quotes->shouldReceive('byClientQuoteStatus')->andReturn($rows);
        return TypedMock::build(ClientViewDeps::class, [
            'cR' => $clients,
            'iR' => $invoices,
            'qR' => $quotes,
        ]);
    }

    private function route(): CurrentRoute
    {
        $route = TypedMock::of(CurrentRoute::class);
        $route->shouldReceive('getArgument')
            ->with('id')->andReturn((string) self::CLIENT);
        return $route;
    }

    /**
     * @param array<string, string> $query
     */
    private function click(
        string $target,
        array $query,
        string $address = '',
    ): ServerRequest {
        $request = (new ServerRequest(queryParams: $query))
            ->withHeader('HX-Request', 'true')
            ->withHeader('HX-Target', $target);
        return '' === $address
            ? $request : $request->withHeader('HX-Current-URL', $address);
    }

    public function testAnInvoiceTablePagerClickGetsThatTableOnItsPage(): void
    {
        $controller = $this->controller();
        $session = TypedMock::of(SessionInterface::class);
        $controller->view(
            $session,
            $this->route(),
            $this->deps(),
            $this->click(
                'client-invoice_paid_table',
                ['invoice_paid_table_page' => '2'],
            ),
        );
        $this->assertSame('//invoice/inv/partial_inv_table', $this->view);
        $this->assertSame(14, $this->data['invoice_count']);
        $this->assertSame('invoice_paid_table', $this->data['table_key']);
        $this->assertSame(2, $this->data['page']);
    }

    public function testTheClickKeepsTheOtherTablesPagesInTheAddressBar(): void
    {
        $controller = $this->controller();
        $session = TypedMock::of(SessionInterface::class);
        $address = 'http://inv.myhost/en/invoice/client/view/709'
            . '?quote_sent_table_page=2&invoice_paid_table_page=3';
        $response = $controller->view(
            $session,
            $this->route(),
            $this->deps(),
            $this->click(
                'client-invoice_paid_table',
                ['invoice_paid_table_page' => '2', 'quote_table_page' => '5'],
                $address,
            ),
        );
        $this->assertSame(2, $this->data['page']);
        /** @var array<string, string|null> $carried */
        $carried = $this->data['carried'];
        $this->assertSame('2', $carried['quote_sent_table_page']);
        $this->assertNull($carried['quote_table_page']);
        $this->assertSame(
            '/en/invoice/client/view/709'
                . '?quote_sent_table_page=2&invoice_paid_table_page=2',
            $response->getHeaderLine('HX-Push-Url'),
        );
    }

    public function testPageOneDropsTheTablesOwnParameterFromThePushedUrl(): void
    {
        $controller = $this->controller();
        $session = TypedMock::of(SessionInterface::class);
        $response = $controller->view(
            $session,
            $this->route(),
            $this->deps(),
            $this->click(
                'client-invoice_paid_table',
                [],
                'http://inv.myhost/en/invoice/client/view/709'
                    . '?invoice_paid_table_page=3',
            ),
        );
        $this->assertSame(1, $this->data['page']);
        $this->assertSame(
            '/en/invoice/client/view/709',
            $response->getHeaderLine('HX-Push-Url'),
        );
    }

    public function testAQuoteTablePagerClickGetsThatTableOnItsPage(): void
    {
        $controller = $this->controller();
        $session = TypedMock::of(SessionInterface::class);
        $controller->view(
            $session,
            $this->route(),
            $this->deps(),
            $this->click(
                'client-quote_sent_table',
                ['quote_sent_table_page' => '3', 'invoice_paid_table_page' => '2'],
            ),
        );
        $this->assertSame('//invoice/quote/partial_quote_table', $this->view);
        $this->assertSame(9, $this->data['quote_count']);
        $this->assertSame(3, $this->data['page']);
    }
}
