<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareInvitation;

use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Invoice\HomeCareInvitation\ConfirmOutcome;
use App\Invoice\HomeCareInvitation\HomeCareInvitationService;
use App\Invoice\HomeCareInvitation\HomeCareInviteConfirmController;
use App\Service\WebControllerService;
use Mockery as m;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The customer's confirm link: a GET only shows the house and the state of the invitation, the POST is the customer's
 * confirmation (and their answer about the relative), and every response keeps the token out of caches and Referer headers.
 */
#[Test]
final class HomeCareInviteConfirmControllerTest
{
    private const string TOKEN = 'raw-token';

    private Psr17Factory $http;

    /** @var \ArrayObject<int, array<array-key, mixed>> */
    private \ArrayObject $rendered;

    /** @var \ArrayObject<string, string> */
    private \ArrayObject $headers;

    private m\MockInterface $service;

    private Response $notFound;

    public function __construct()
    {
        $this->http = new Psr17Factory();
        $this->fresh();
    }

    private function fresh(): HomeCareInviteConfirmController
    {
        $this->rendered = new \ArrayObject();
        $this->headers = new \ArrayObject();
        $rendered = $this->rendered;
        $headers = $this->headers;

        /** @var Response&m\MockInterface $page */
        $page = m::mock(Response::class);
        $page->shouldReceive('withHeader')->andReturnUsing(
            static function (string $name, string $value) use ($page, $headers): Response {
                $headers[$name] = $value;
                return $page;
            },
        );
        /** @var WebViewRenderer&m\MockInterface $views */
        $views = m::mock(WebViewRenderer::class);
        $views->shouldReceive('withControllerName')->andReturnSelf();
        $views->shouldReceive('withLayout')->andReturnSelf();
        $views->shouldReceive('render')->andReturnUsing(
            static function (string $view, array $parameters = []) use ($rendered, $page): Response {
                $rendered->append($parameters);
                return $page;
            },
        );
        /** @var TranslatorInterface&m\MockInterface $translator */
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => $id);
        /** @var Response&m\MockInterface $notFound */
        $notFound = m::mock(Response::class);
        $this->notFound = $notFound;
        /** @var WebControllerService&m\MockInterface $webService */
        $webService = m::mock(WebControllerService::class);
        $webService->shouldReceive('getNotFoundResponse')->andReturn($notFound);

        $this->service = m::mock(HomeCareInvitationService::class);
        /** @var HomeCareInvitationService&m\MockInterface $service */
        $service = $this->service;

        return new HomeCareInviteConfirmController($service, $translator, $webService, $views);
    }

    private function invitation(bool $confirmed = false, bool $cancelled = false, string $expires = '+14 days', string $relativeMobile = ''): HomeCareInvitation
    {
        $now = new \DateTimeImmutable();
        $invitation = new HomeCareInvitation(
            dwelling_id: 3,
            token_hash: 'h',
            client_name: 'Virtual',
            client_surname: 'Testerson',
            mobile: '+441632960123',
            relative_name: '' === $relativeMobile ? '' : 'Test Relative',
            relative_mobile: $relativeMobile,
            date_expires: $now->modify($expires),
        );
        if ($confirmed) {
            $invitation->confirm(HomeCareInvitation::CONFIRMED_BY_SELF, $now, 9);
        }
        if ($cancelled) {
            $invitation->cancel($now);
        }
        return $invitation;
    }

    private function request(string $method, array $body = []): Request
    {
        $request = $this->http->createServerRequest($method, '/x');
        return 'POST' === $method ? $request->withParsedBody($body) : $request;
    }

    public function anUnknownLinkIsNotFound(): void
    {
        $controller = $this->fresh();
        $this->service->shouldReceive('find')->with('nope')->andReturn(null);

        Assert::same($controller->confirm($this->request('GET'), 'nope'), $this->notFound);
    }

    public function anOpenLinkShowsTheHouseAndOneButtonAndTheRightHeaders(): void
    {
        $controller = $this->fresh();
        $this->service->shouldReceive('find')->with(self::TOKEN)->andReturn($this->invitation(relativeMobile: '+441632960456'));
        $this->service->shouldReceive('addressLabel')->with(3)->andReturn('12 Virtual Road');

        $controller->confirm($this->request('GET'), self::TOKEN);

        Assert::same($this->rendered[0]['address'], '12 Virtual Road');
        Assert::null($this->rendered[0]['outcome']);
        Assert::same($this->rendered[0]['relativeName'], 'Test Relative');
        Assert::same($this->headers['Cache-Control'], 'no-store');
        Assert::same($this->headers['X-Robots-Tag'], 'noindex, nofollow');
        Assert::same($this->headers['Referrer-Policy'], 'no-referrer');
    }

    public function aLinkThatIsConfirmedCancelledOrExpiredSaysSoWithoutConfirmingAnything(): void
    {
        $controller = $this->fresh();
        $this->service->shouldReceive('find')->andReturn(
            $this->invitation(confirmed: true),
            $this->invitation(cancelled: true),
            $this->invitation(expires: '-1 day'),
        );
        $this->service->shouldReceive('addressLabel')->andReturn('12 Virtual Road');
        $this->service->shouldReceive('confirm')->never();

        $controller->confirm($this->request('GET'), self::TOKEN);
        $controller->confirm($this->request('GET'), self::TOKEN);
        $controller->confirm($this->request('GET'), self::TOKEN);

        Assert::same($this->rendered[0]['outcome'], ConfirmOutcome::AlreadyConfirmed);
        Assert::same($this->rendered[1]['outcome'], ConfirmOutcome::Cancelled);
        Assert::same($this->rendered[2]['outcome'], ConfirmOutcome::Expired);
    }

    public function thePostConfirmsAndPassesTheCustomersAnswerAboutTheRelative(): void
    {
        $controller = $this->fresh();
        $this->service->shouldReceive('find')->andReturn($this->invitation(relativeMobile: '+441632960456'));
        $this->service->shouldReceive('addressLabel')->andReturn('12 Virtual Road');
        $this->service->shouldReceive('confirm')->twice()->andReturnUsing(
            static fn (string $token, string $by, \DateTimeImmutable $now, ?int $worker = null, bool $share = false): ConfirmOutcome
                => $share ? ConfirmOutcome::Confirmed : ConfirmOutcome::HouseTaken,
        );

        $controller->confirm($this->request('POST', ['share_with_relative' => '1']), self::TOKEN);
        $controller->confirm($this->request('POST', ['share_with_relative' => '0']), self::TOKEN);

        Assert::same($this->rendered[0]['outcome'], ConfirmOutcome::Confirmed);
        Assert::same($this->rendered[1]['outcome'], ConfirmOutcome::HouseTaken);
    }
}
