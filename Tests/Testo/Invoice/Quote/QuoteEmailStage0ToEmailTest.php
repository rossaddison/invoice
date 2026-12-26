<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Quote;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Quote\Quote;
use App\Infrastructure\Persistence\User\User;
use App\Infrastructure\Persistence\UserClient\UserClient;
use App\Invoice\Client\ClientEmailResolver;
use App\Invoice\ClientCustom\ClientCustomRepository;
use App\Invoice\CustomField\CustomFieldRepository;
use App\Invoice\CustomValue\CustomValueRepository;
use App\Invoice\EmailTemplate\EmailTemplateRepository;
use App\Invoice\InvCustom\InvCustomRepository;
use App\Invoice\PaymentCustom\PaymentCustomRepository;
use App\Invoice\Quote\QuoteEmailCustomDeps;
use App\Invoice\Quote\QuoteEmailStage0Deps;
use App\Invoice\Quote\QuoteEmailStage0EntityDeps;
use App\Invoice\Quote\QuoteRepository;
use App\Invoice\Quote\Trait\Email;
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
 * The quote email form pre-fills its "To" box with the address the
 * ClientEmailResolver gives: the linked user's email first, then the client's
 * own, and nothing when neither exists. The action is run through the real
 * Email trait; every dependency is a mock and the view call is captured.
 */
#[Test]
final class QuoteEmailStage0ToEmailTest
{
    /** @var array<string, mixed> */
    private array $params = [];

    private function harness(): QuoteEmailStage0Harness
    {
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')
            ->andReturnUsing(static fn (string $key): string => match ($key) {
                'email_send_method' => 'symfony',
                'email_quote_template' => '1',
                default => '',
            });
        $settings->shouldReceive('getQuoteTemplates')->andReturn([]);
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

        return new QuoteEmailStage0Harness(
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

    private function deps(Quote $quote): QuoteEmailStage0Deps
    {
        $qR = TypedMock::of(QuoteRepository::class);
        $qR->shouldReceive('repoQuoteUnLoadedquery')->andReturn($quote);
        $etR = TypedMock::of(EmailTemplateRepository::class);
        $etR->shouldReceive('repoEmailTemplatequery')->andReturn(null);
        $etR->shouldReceive('repoEmailTemplateType')->andReturn($this->reader());
        $cfR = TypedMock::of(CustomFieldRepository::class);
        $cfR->shouldReceive('repoTablequery')->andReturn($this->reader());
        $uiR = TypedMock::of(UserInvRepository::class);
        $uiR->shouldReceive('repoUserInvUserIdcount')->andReturn(0);

        return new QuoteEmailStage0Deps(
            new QuoteEmailCustomDeps(
                TypedMock::of(ClientCustomRepository::class),
                $cfR,
                TypedMock::of(CustomValueRepository::class),
                TypedMock::of(InvCustomRepository::class),
                TypedMock::of(PaymentCustomRepository::class),
                TypedMock::of(QuoteCustomRepository::class),
            ),
            new QuoteEmailStage0EntityDeps(
                $etR,
                $qR,
                TypedMock::of(SalesOrderCustomRepository::class),
                $uiR,
            ),
        );
    }

    private function quote(string $clientEmail): Quote
    {
        $client = TypedMock::of(Client::class);
        $client->shouldReceive('getClientEmail')->andReturn($clientEmail);
        $quote = new Quote();
        $quote->setId(5);
        $quote->setClientId(7);
        $quote->setUserId(1);
        $quote->setClient($client);

        return $quote;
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
        $quote = $this->quote($clientEmail);
        $harness->emailStage0(
            TypedMock::of(WebViewRenderer::class),
            5,
            $this->deps($quote),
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
final class QuoteEmailStage0Harness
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

    private function quote(
        int $id,
        QuoteRepository $qR,
        bool $unloaded = false,
    ): ?Quote {
        return $unloaded
            ? $qR->repoQuoteUnLoadedquery($id)
            : $qR->repoQuoteLoadedquery($id);
    }

    public function generateQuoteNumberIfApplicable(
        int $_quoteId,
        QuoteRepository $_qR,
        SettingRepository $_sR,
        GroupRepository $_gR,
    ): void {
        throw new LogicException('Not exercised by this test.');
    }
}
