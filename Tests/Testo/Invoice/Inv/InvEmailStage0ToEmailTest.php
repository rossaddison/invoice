<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\User\User;
use App\Infrastructure\Persistence\UserClient\UserClient;
use App\Invoice\Client\ClientEmailResolver;
use App\Invoice\ClientCustom\ClientCustomRepository;
use App\Invoice\CustomField\CustomFieldRepository;
use App\Invoice\CustomValue\CustomValueRepository;
use App\Invoice\EmailTemplate\EmailTemplateRepository;
use App\Invoice\Inv\InvEmailStage0Deps;
use App\Invoice\Inv\InvRepository;
use App\Invoice\Inv\Trait\Email;
use App\Invoice\InvCustom\InvCustomRepository;
use App\Invoice\PaymentCustom\PaymentCustomRepository;
use App\Invoice\QuoteCustom\QuoteCustomRepository;
use App\Invoice\SalesOrderCustom\SalesOrderCustomRepository;
use App\Invoice\Group\GroupRepository;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use App\Invoice\UserClient\UserClientRepository;
use App\Invoice\UserInv\UserInvRepository;
use Generator;
use LogicException;
use GuzzleHttp\Psr7\Response;
use Mockery as m;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\Mailer\MailerInterface;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The invoice email form pre-fills its "To" box with the address the
 * ClientEmailResolver gives: the linked user's email first, then the client's
 * own, and nothing when neither exists. The action is run through the real
 * Email trait; every dependency is a mock and the view call is captured.
 */
#[Test]
final class InvEmailStage0ToEmailTest
{
    /** @var array<string, mixed> */
    private array $params = [];

    private function harness(): InvEmailStage0Harness
    {
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')
            ->andReturnUsing(static fn (string $key): string => match ($key) {
                'email_send_method' => 'symfony',
                'email_invoice_template' => '1',
                default => '',
            });
        $settings->shouldReceive('getInvoiceTemplates')->andReturn([]);
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')
            ->andReturnUsing(static fn (string $id): string => $id);
        $renderer = TypedMock::of(WebViewRenderer::class);
        $renderer->shouldReceive('renderPartialAsString')->andReturn('');
        $renderer->shouldReceive('render')->andReturnUsing(
            /** @param array<string, mixed> $params */
            function (string $view, array $params): ResponseInterface {
                $this->params = $params;
                return new Response();
            },
        );

        return new InvEmailStage0Harness(
            $settings,
            TypedMock::of(SessionInterface::class),
            $translator,
            TypedMock::of(LoggerInterface::class),
            TypedMock::of(MailerInterface::class),
            $renderer,
            TypedMock::of(WebControllerService::class),
            TypedMock::of(DataResponseFactoryInterface::class),
        );
    }

    /** @return EntityReader<int, object> */
    private function reader(): EntityReader
    {
        /** @var EntityReader<int, object>&m\MockInterface $reader */
        $reader = TypedMock::of(EntityReader::class);
        $reader->shouldReceive('getIterator')
            ->andReturnUsing(static fn (): Generator => yield from []);

        return $reader;
    }

    private function deps(Inv $invoice): InvEmailStage0Deps
    {
        $iR = TypedMock::of(InvRepository::class);
        $iR->shouldReceive('repoInvUnLoadedquery')->andReturn($invoice);
        $etR = TypedMock::of(EmailTemplateRepository::class);
        $etR->shouldReceive('repoEmailTemplatequery')->andReturn(null);
        $etR->shouldReceive('repoEmailTemplateType')->andReturn($this->reader());
        $cfR = TypedMock::of(CustomFieldRepository::class);
        $cfR->shouldReceive('repoTablequery')->andReturn($this->reader());
        $uiR = TypedMock::of(UserInvRepository::class);
        $uiR->shouldReceive('repoUserInvUserIdcount')->andReturn(0);

        return new InvEmailStage0Deps(
            TypedMock::of(ClientCustomRepository::class),
            $cfR,
            TypedMock::of(CustomValueRepository::class),
            $etR,
            TypedMock::of(InvCustomRepository::class),
            $iR,
            TypedMock::of(PaymentCustomRepository::class),
            TypedMock::of(QuoteCustomRepository::class),
            TypedMock::of(SalesOrderCustomRepository::class),
            $uiR,
        );
    }

    private function invoice(string $clientEmail): Inv
    {
        $client = TypedMock::of(Client::class);
        $client->shouldReceive('getClientEmail')->andReturn($clientEmail);
        $inv = new Inv();
        $inv->setId(5);
        $inv->setClientId(7);
        $inv->setUserId(1);
        $inv->setStatusId(2);
        $inv->setClient($client);

        return $inv;
    }

    private function resolver(?string $userEmail): ClientEmailResolver
    {
        $ucR = TypedMock::of(UserClientRepository::class);
        if (null === $userEmail) {
            $ucR->shouldReceive('repoUserquery')->andReturn(null);
        } else {
            $user = TypedMock::of(User::class);
            $user->shouldReceive('getEmail')->andReturn($userEmail);
            $userClient = TypedMock::of(UserClient::class);
            $userClient->shouldReceive('getUser')->andReturn($user);
            $ucR->shouldReceive('repoUserquery')->andReturn($userClient);
        }

        return new ClientEmailResolver($ucR);
    }

    private function toEmail(string $clientEmail, ?string $userEmail): mixed
    {
        $harness = $this->harness();
        $invoice = $this->invoice($clientEmail);
        $harness->emailStage0(
            TypedMock::of(WebViewRenderer::class),
            5,
            $this->deps($invoice),
            $this->resolver($userEmail),
        );

        return $this->params['toEmail'] ?? 'not passed to the view';
    }

    public function theLinkedUsersEmailFillsTheToBox(): void
    {
        Assert::same(
            $this->toEmail('client@example.test', 'payer@example.test'),
            'payer@example.test',
        );
    }

    public function theClientsEmailFillsTheToBoxWithoutALinkedUser(): void
    {
        Assert::same(
            $this->toEmail('client@example.test', null),
            'client@example.test',
        );
    }

    public function theToBoxIsEmptyWhenThereIsNoAddressAtAll(): void
    {
        Assert::same($this->toEmail('', null), '');
    }
}

/** Hosts the real Email trait with just what it needs from a controller. */
final class InvEmailStage0Harness
{
    use Email;

    public function __construct(
        public SettingRepository $sR,
        public SessionInterface $session,
        public TranslatorInterface $translator,
        public LoggerInterface $logger,
        public MailerInterface $mailer,
        public WebViewRenderer $webViewRenderer,
        public WebControllerService $webService,
        public DataResponseFactoryInterface $factory,
    ) {
    }

    /** @var list<array{string, string}> */
    public array $flashes = [];

    public function flashMessage(string $level, string $message): void
    {
        $this->flashes[] = [$level, $message];
    }

    public function alert(): string
    {
        return '';
    }

    private function inv(
        int $id,
        InvRepository $iR,
        bool $unloaded = false,
    ): ?Inv
    {
        return $unloaded
            ? $iR->repoInvUnLoadedquery($id)
            : $iR->repoInvLoadedquery($id);
    }

    public function generateInvNumberIfApplicable(
        int $_invId,
        InvRepository $_iR,
        SettingRepository $_sR,
        GroupRepository $_gR,
    ): void {
        throw new LogicException('Not exercised by this test.');
    }
}
