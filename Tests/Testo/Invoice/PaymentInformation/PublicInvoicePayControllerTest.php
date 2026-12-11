<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\PaymentInformation;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\InvAmount\InvAmount;
use App\Invoice\Inv\InvRepository as iR;
use App\Invoice\InvAmount\InvAmountRepository as iaR;
use App\Invoice\InvItem\InvItemRepository as iiR;
use App\Invoice\PaymentInformation\PaymentInformationLogoRenderer;
use App\Invoice\PaymentInformation\PublicInvoicePayController;
use App\Invoice\PaymentInformation\Service\StripeKeyMode;
use App\Invoice\PaymentInformation\Service\StripePaymentService;
use App\Invoice\Setting\SettingRepository as sR;
use App\Service\WebControllerService;
use Mockery as m;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Translator\TranslatorInterface as Translator;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The invoice link's Stripe pay page: reached with no login, so it must show the customer's name masked, carry
 * no-cache headers, and never create a payment for an invoice that cannot be paid.
 */
#[Test]
final class PublicInvoicePayControllerTest
{
    private const string URL_KEY = 'test-url-key';

    /** @var Response&m\MockInterface */
    private Response $notFound;

    /** @var Response&m\MockInterface */
    private Response $redirect;

    public function __construct()
    {
        $this->webService();
    }

    private function webService(): WebControllerService
    {
        $this->notFound = m::mock(Response::class);
        $this->redirect = m::mock(Response::class);
        /** @var WebControllerService&m\MockInterface $webService */
        $webService = m::mock(WebControllerService::class);
        $webService->shouldReceive('getNotFoundResponse')->andReturn($this->notFound);
        $webService->shouldReceive('getRedirectResponse')
            ->with('inv/publicUrlKey', ['url_key' => self::URL_KEY])->andReturn($this->redirect);
        return $webService;
    }

    /**
     * @param array<string, string> $settings
     */
    private function settings(array $settings): sR
    {
        /** @var sR&m\MockInterface $sR */
        $sR = m::mock(sR::class);
        $sR->shouldReceive('getSetting')->andReturnUsing(
            static fn (string $key): string => $settings[$key] ?? '',
        );
        return $sR;
    }

    /** @return array<string, string> */
    private function stripeOn(): array
    {
        return ['enable_online_payments' => '1', 'gateway_stripe_enabled' => '1', 'currency_code' => 'GBP'];
    }

    private function stripeService(bool $configured): StripePaymentService
    {
        /** @var StripePaymentService&m\MockInterface $stripe */
        $stripe = m::mock(StripePaymentService::class);
        $stripe->shouldReceive('isConfigured')->andReturn($configured);
        return $stripe;
    }

    private function amount(float $balance, float $total = 100.0): InvAmount
    {
        /** @var InvAmount&m\MockInterface $amount */
        $amount = m::mock(InvAmount::class);
        $amount->shouldReceive('getBalance')->andReturn($balance);
        $amount->shouldReceive('getTotal')->andReturn($total);
        return $amount;
    }

    private function invoice(?Client $client = null, ?string $number = 'INV1'): Inv
    {
        /** @var Inv&m\MockInterface $inv */
        $inv = m::mock(Inv::class);
        $inv->shouldReceive('reqId')->andReturn(7);
        $inv->shouldReceive('reqClientId')->andReturn(3);
        $inv->shouldReceive('getNumber')->andReturn($number);
        $inv->shouldReceive('getClient')->andReturn($client);
        $inv->shouldReceive('getDateDue')->andReturn(new \DateTimeImmutable('+30 days'));
        return $inv;
    }

    private function controller(
        StripePaymentService $stripe,
        iR $iR,
        iaR $iaR,
        sR $sR,
        WebViewRenderer $renderer,
        ?iiR $iiR = null,
    ): PublicInvoicePayController {
        /** @var WebViewRenderer&m\MockInterface $renderer */
        $renderer->shouldReceive('withControllerName')->with('invoice/paymentinformation')->andReturnSelf();
        $renderer->shouldReceive('withLayout')->with('@views/layout/templates/public.php')->andReturnSelf();
        /** @var Translator&m\MockInterface $translator */
        $translator = m::mock(Translator::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $key): string => $key);
        return new PublicInvoicePayController(
            $stripe,
            m::mock(PaymentInformationLogoRenderer::class),
            $iR,
            $iaR,
            $iiR ?? m::mock(iiR::class),
            $sR,
            $translator,
            $this->webService(),
            $renderer,
        );
    }

    private function unusedRenderer(): WebViewRenderer
    {
        /** @var WebViewRenderer&m\MockInterface $renderer */
        $renderer = m::mock(WebViewRenderer::class);
        $renderer->shouldNotReceive('render');
        return $renderer;
    }

    public function stripePageIsNotFoundForAnUnknownKey(): void
    {
        /** @var iR&m\MockInterface $iR */
        $iR = m::mock(iR::class);
        $iR->shouldReceive('repoUrlKeyGuestLoaded')->once()->with('no-such-key')->andReturn(null);
        $stripe = $this->stripeService(true);

        $controller = $this->controller($stripe, $iR, m::mock(iaR::class), $this->settings($this->stripeOn()), $this->unusedRenderer());

        Assert::same($controller->stripe('no-such-key'), $this->notFound);
    }

    public function stripePageIsNotFoundWhenStripeIsNotOfferedForPayments(): void
    {
        /** @var iR&m\MockInterface $iR */
        $iR = m::mock(iR::class);
        $iR->shouldReceive('repoUrlKeyGuestLoaded')->with(self::URL_KEY)->andReturn($this->invoice(new Client()));
        /** @var StripePaymentService&m\MockInterface $stripe */
        $stripe = $this->stripeService(true);
        $stripe->shouldNotReceive('createPaymentIntent');

        $controller = $this->controller(
            $stripe,
            $iR,
            m::mock(iaR::class),
            $this->settings(['enable_online_payments' => '1', 'gateway_stripe_enabled' => '0']),
            $this->unusedRenderer(),
        );

        Assert::same($controller->stripe(self::URL_KEY), $this->notFound);
    }

    public function stripePageIsNotFoundWhenStripeIsNotConfigured(): void
    {
        /** @var iR&m\MockInterface $iR */
        $iR = m::mock(iR::class);
        $iR->shouldReceive('repoUrlKeyGuestLoaded')->with(self::URL_KEY)->andReturn($this->invoice(new Client()));
        /** @var StripePaymentService&m\MockInterface $stripe */
        $stripe = $this->stripeService(false);
        $stripe->shouldNotReceive('createPaymentIntent');

        $controller = $this->controller(
            $stripe,
            $iR,
            m::mock(iaR::class),
            $this->settings($this->stripeOn()),
            $this->unusedRenderer(),
        );

        Assert::same($controller->stripe(self::URL_KEY), $this->notFound);
    }

    public function stripePageSendsAPaidInvoiceBackToTheInvoiceWithoutCreatingAPayment(): void
    {
        /** @var iR&m\MockInterface $iR */
        $iR = m::mock(iR::class);
        $iR->shouldReceive('repoUrlKeyGuestLoaded')->with(self::URL_KEY)->andReturn($this->invoice(new Client()));
        /** @var iaR&m\MockInterface $iaR */
        $iaR = m::mock(iaR::class);
        $iaR->shouldReceive('repoInvquery')->with(7)->andReturn($this->amount(0.0));
        /** @var StripePaymentService&m\MockInterface $stripe */
        $stripe = $this->stripeService(true);
        $stripe->shouldNotReceive('createPaymentIntent');

        $controller = $this->controller($stripe, $iR, $iaR, $this->settings($this->stripeOn()), $this->unusedRenderer());

        Assert::same($controller->stripe(self::URL_KEY), $this->redirect);
    }

    public function stripePageRendersMaskedWithThePublicReturnRouteAndPrivateHeaders(): void
    {
        $client = new Client();
        /** @var iR&m\MockInterface $iR */
        $iR = m::mock(iR::class);
        $iR->shouldReceive('repoUrlKeyGuestLoaded')->with(self::URL_KEY)->andReturn($this->invoice($client));
        /** @var iaR&m\MockInterface $iaR */
        $iaR = m::mock(iaR::class);
        $iaR->shouldReceive('repoInvquery')->with(7)->andReturn($this->amount(25.0));
        /** @var iiR&m\MockInterface $iiR */
        $iiR = m::mock(iiR::class);
        /** @var \Yiisoft\Data\Cycle\Reader\EntityReader&m\MockInterface $items */
        $items = m::mock(\Yiisoft\Data\Cycle\Reader\EntityReader::class);
        $items->shouldReceive('getIterator')->andReturnUsing(static function (): \Generator {
            yield from [];
        });
        $iiR->shouldReceive('repoInvquery')->with(7)->andReturn($items);
        /** @var StripePaymentService&m\MockInterface $stripe */
        $stripe = $this->stripeService(true);
        $stripe->shouldReceive('createPaymentIntent')->once()->with(m::on(
            static fn (array $d): bool => 25.0 === $d['balance'] && 'gbp' === $d['currency']
                && self::URL_KEY === $d['url_key'] && 7 === $d['id'],
        ))->andReturn('secret_abc');
        $stripe->shouldReceive('getPublishableKey')->andReturn('pk_test_x');
        $stripe->shouldReceive('secretKeyMode')->andReturn(StripeKeyMode::Test);

        /** @var WebViewRenderer&m\MockInterface $renderer */
        $renderer = m::mock(WebViewRenderer::class);
        $renderer->shouldReceive('renderPartialAsString')->andReturn('<address>');
        /** @var Response&m\MockInterface $response */
        $response = m::mock(Response::class);
        $response->shouldReceive('withHeader')->once()->with('Cache-Control', 'no-store')->andReturnSelf();
        $response->shouldReceive('withHeader')->once()->with('X-Robots-Tag', 'noindex, nofollow')->andReturnSelf();
        $response->shouldReceive('withHeader')->once()->with('Referrer-Policy', 'no-referrer')->andReturnSelf();
        $renderer->shouldReceive('render')->once()->with(
            'payment_information_stripe_pci',
            m::on(static fn (array $p): bool => true === $p['maskPersonalData']
                && 'inv/publicStripeDone' === $p['return_route']
                && 'secret_abc' === $p['client_secret']
                && 'pk_test_x' === $p['pci_client_publishable_key']
                && self::URL_KEY === $p['inv_url_key']),
        )->andReturn($response);

        $logo = m::mock(PaymentInformationLogoRenderer::class);
        $logo->shouldReceive('companyLogo')->andReturn('');
        $logo->shouldReceive('stripeLogo')->andReturn('');
        $renderer->shouldReceive('withControllerName')->andReturnSelf();
        $renderer->shouldReceive('withLayout')->andReturnSelf();
        /** @var Translator&m\MockInterface $translator */
        $translator = m::mock(Translator::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $key): string => $key);
        $controller = new PublicInvoicePayController(
            $stripe,
            $logo,
            $iR,
            $iaR,
            $iiR,
            $this->settings($this->stripeOn()),
            $translator,
            $this->webService(),
            $renderer,
        );

        Assert::same($controller->stripe(self::URL_KEY), $response);
    }

    public function doneIsNotFoundForAnUnknownKey(): void
    {
        /** @var iR&m\MockInterface $iR */
        $iR = m::mock(iR::class);
        $iR->shouldReceive('repoUrlKeyGuestLoaded')->with('no-such-key')->andReturn(null);
        $request = m::mock(Request::class);

        $controller = $this->controller($this->stripeService(true), $iR, m::mock(iaR::class), $this->settings([]), $this->unusedRenderer());

        Assert::same($controller->stripeDone($request, 'no-such-key'), $this->notFound);
    }

    public function doneReportsAPaidInvoiceAndOnlyReadsState(): void
    {
        /** @var iR&m\MockInterface $iR */
        $iR = m::mock(iR::class);
        $iR->shouldNotReceive('save');
        $iR->shouldReceive('repoUrlKeyGuestLoaded')->with(self::URL_KEY)->andReturn($this->invoice(null, 'INV7'));
        /** @var iaR&m\MockInterface $iaR */
        $iaR = m::mock(iaR::class);
        $iaR->shouldReceive('repoInvquery')->with(7)->andReturn($this->amount(0.0));
        $request = m::mock(Request::class);
        $request->shouldReceive('getQueryParams')->andReturn(['redirect_status' => 'succeeded']);

        /** @var WebViewRenderer&m\MockInterface $renderer */
        $renderer = m::mock(WebViewRenderer::class);
        /** @var Response&m\MockInterface $response */
        $response = m::mock(Response::class);
        $response->shouldReceive('withHeader')->times(3)->andReturnSelf();
        $renderer->shouldReceive('render')->once()->with(
            'public_payment_done',
            m::on(static fn (array $p): bool => self::URL_KEY === $p['inv_url_key']
                && 'online.payment.payment.successful' === $p['heading']),
        )->andReturn($response);

        $controller = $this->controller($this->stripeService(true), $iR, $iaR, $this->settings([]), $renderer);

        Assert::same($controller->stripeDone($request, self::URL_KEY), $response);
    }
}
