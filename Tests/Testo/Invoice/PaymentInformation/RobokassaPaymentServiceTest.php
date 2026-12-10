<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\PaymentInformation;

use App\Invoice\PaymentInformation\Service\RobokassaPaymentService;
use App\Invoice\PaymentInformation\Service\RobokassaSignatureService;
use App\Invoice\Setting\SettingRepository;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request as GuzzleRequest;
use GuzzleHttp\Psr7\Response;
use Mockery as m;
use Psr\Log\LoggerInterface;
use Testo\Assert;
use Testo\Test;

/**
 * Covers RobokassaPaymentService against a mocked Guzzle handler — no real
 * network calls. Response shapes and the verifyPayment()/
 * verifyResultUrlCallback()/refund() formulas all match Robokassa's official
 * OpenAPI specification (https://docs.robokassa.ru/openapi/robokassa.yaml) —
 * see the class's own docblock.
 */
#[Test]
final class RobokassaPaymentServiceTest
{
    private function makeSettingRepository(bool $refundEnabled = false): SettingRepository&m\MockInterface
    {
        /** @var SettingRepository&m\MockInterface $sR */
        $sR = m::mock(SettingRepository::class);
        $sR->shouldReceive('getSetting')->with('gateway_robokassa_login')->andReturn('demo-login');
        $sR->shouldReceive('getSetting')->with('gateway_robokassa_password1')->andReturn('enc-password1');
        $sR->shouldReceive('decode')->with('enc-password1')->andReturn('password1');
        $sR->shouldReceive('getSetting')->with('gateway_robokassa_password2')->andReturn('enc-password2');
        $sR->shouldReceive('decode')->with('enc-password2')->andReturn('password2');

        if ($refundEnabled) {
            $sR->shouldReceive('getSetting')->with('gateway_robokassa_password3')->andReturn('enc-password3');
            $sR->shouldReceive('decode')->with('enc-password3')->andReturn('password3');
        } else {
            $sR->shouldReceive('getSetting')->with('gateway_robokassa_password3')->andReturn('');
            $sR->shouldReceive('decode')->with('')->andReturn('');
        }

        return $sR;
    }

    private function makeHttpClient(MockHandler $mock): HttpClient
    {
        return new HttpClient(['handler' => HandlerStack::create($mock)]);
    }

    private function makeService(MockHandler $mock, bool $refundEnabled = false): RobokassaPaymentService
    {
        /** @var LoggerInterface&m\MockInterface $logger */
        $logger = m::spy(LoggerInterface::class);
        return new RobokassaPaymentService(
            $this->makeSettingRepository($refundEnabled),
            new RobokassaSignatureService(),
            $logger,
            $this->makeHttpClient($mock),
        );
    }

    public function getDriverKeyReturnsRobokassa(): void
    {
        $service = $this->makeService(new MockHandler([]));

        Assert::same('robokassa', $service->getDriverKey());
    }

    public function isConfiguredReturnsTrueWhenLoginAndBothPasswordsArePresent(): void
    {
        $service = $this->makeService(new MockHandler([]));

        Assert::true($service->isConfigured());
    }

    public function isConfiguredReturnsFalseWhenAPasswordIsMissing(): void
    {
        /** @var SettingRepository&m\MockInterface $sR */
        $sR = m::mock(SettingRepository::class);
        $sR->shouldReceive('getSetting')->with('gateway_robokassa_login')->andReturn('demo-login');
        $sR->shouldReceive('getSetting')->with('gateway_robokassa_password1')->andReturn('');
        $sR->shouldReceive('decode')->with('')->andReturn('');
        $sR->shouldReceive('getSetting')->with('gateway_robokassa_password2')->andReturn('enc-password2');
        $sR->shouldReceive('decode')->with('enc-password2')->andReturn('password2');

        /** @var LoggerInterface&m\MockInterface $logger */
        $logger = m::spy(LoggerInterface::class);
        $service = new RobokassaPaymentService(
            $sR,
            new RobokassaSignatureService(),
            $logger,
            $this->makeHttpClient(new MockHandler([])),
        );

        Assert::false($service->isConfigured());
    }

    public function createPaymentUrlReturnsTheUrlFromASuccessfulResponse(): void
    {
        // Exact InvoiceCreateSuccess shape per the OpenAPI spec: id, invId,
        // url, isSuccess: true.
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'id' => '01234567-89ab-4cde-8f01-23456789abcd',
                'invId' => 123,
                'url' => 'https://auth.robokassa.ru/merchant/Invoice/AbCdEf',
                'isSuccess' => true,
            ], JSON_THROW_ON_ERROR)),
        ]);
        $service = $this->makeService($mock);

        $url = $service->createPaymentUrl(123, 99.50, 'Invoice #123');

        Assert::same('https://auth.robokassa.ru/merchant/Invoice/AbCdEf', $url);
    }

    public function createPaymentUrlIncludesSuccessUrl2DataWhenASuccessUrlIsGiven(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['isSuccess' => true, 'id' => 'x', 'invId' => 1, 'url' => 'https://example.test/pay'], JSON_THROW_ON_ERROR)),
        ]);
        $service = $this->makeService($mock);

        $service->createPaymentUrl(1, 10.0, 'test', 'https://invoice.example/return');

        $sentRequest = $mock->getLastRequest();
        Assert::notNull($sentRequest);
        /** @var string $jwt */
        $jwt = json_decode((string) $sentRequest->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $payloadJson = base64_decode(strtr(explode('.', $jwt)[1], '-_', '+/'), true);
        /** @var array{SuccessUrl2Data?: array{Url: string, Method: string}} $payload */
        $payload = json_decode((string) $payloadJson, true, 512, JSON_THROW_ON_ERROR);

        $successUrl2Data = $payload['SuccessUrl2Data'] ?? null;
        Assert::notNull($successUrl2Data);
        Assert::same('https://invoice.example/return', $successUrl2Data['Url']);
        Assert::same('GET', $successUrl2Data['Method']);
    }

    public function createPaymentUrlOmitsSuccessUrl2DataWhenNoSuccessUrlIsGiven(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['isSuccess' => true, 'id' => 'x', 'invId' => 1, 'url' => 'https://example.test/pay'], JSON_THROW_ON_ERROR)),
        ]);
        $service = $this->makeService($mock);

        $service->createPaymentUrl(1, 10.0, 'test');

        $sentRequest = $mock->getLastRequest();
        Assert::notNull($sentRequest);
        /** @var string $jwt */
        $jwt = json_decode((string) $sentRequest->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $payloadJson = base64_decode(strtr(explode('.', $jwt)[1], '-_', '+/'), true);
        /** @var array<string, mixed> $payload */
        $payload = json_decode((string) $payloadJson, true, 512, JSON_THROW_ON_ERROR);

        Assert::false(array_key_exists('SuccessUrl2Data', $payload));
    }

    public function createPaymentUrlSignsTheJwtWithMerchantLoginAndPassword1(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['isSuccess' => true, 'id' => 'x', 'invId' => 1, 'url' => 'https://example.test/pay'], JSON_THROW_ON_ERROR)),
        ]);
        $service = $this->makeService($mock);

        $service->createPaymentUrl(1, 10.0, 'test');

        $sentRequest = $mock->getLastRequest();
        Assert::notNull($sentRequest);
        /** @var string $jwt */
        $jwt = json_decode((string) $sentRequest->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $signature = explode('.', $jwt)[2];

        [, $expectedSignature] = (new RobokassaSignatureService())->signJwt(
            ['alg' => 'MD5', 'typ' => 'JWT'],
            ['MerchantLogin' => 'demo-login', 'InvoiceType' => 'OneTime', 'Culture' => 'en', 'InvId' => 1, 'OutSum' => 10.0, 'Description' => 'test'],
            'demo-login',
            'password1',
        );

        Assert::same($expectedSignature, $signature);
    }

    public function createPaymentUrlReturnsNullWhenTheApiReturnsAnApplicationError(): void
    {
        // Robokassa's Invoice API answers HTTP 200 even for application
        // errors, distinguished only by isSuccess — per InvoiceError schema.
        $mock = new MockHandler([
            new Response(200, [], json_encode(['isSuccess' => false, 'message' => 'Некорректно составлен запрос'], JSON_THROW_ON_ERROR)),
        ]);
        $service = $this->makeService($mock);

        Assert::null($service->createPaymentUrl(1, 10.0, 'test'));
    }

    public function createPaymentUrlReturnsNullWhenTheHttpCallFails(): void
    {
        $mock = new MockHandler([
            new ConnectException('Connection refused', new GuzzleRequest('POST', 'https://services.robokassa.ru/')),
        ]);
        $service = $this->makeService($mock);

        Assert::null($service->createPaymentUrl(1, 10.0, 'test'));
    }

    public function createPaymentUrlReturnsNullWhenTheResponseIsMalformedJson(): void
    {
        $mock = new MockHandler([
            new Response(200, [], 'not json'),
        ]);
        $service = $this->makeService($mock);

        Assert::null($service->createPaymentUrl(1, 10.0, 'test'));
    }

    public function verifyPaymentReportsPaidWhenStateCodeIs100(): void
    {
        $mock = new MockHandler([
            new Response(200, [], '<OperationStateResponse><Result><Code>0</Code></Result><State><Code>100</Code></State></OperationStateResponse>'),
        ]);
        $service = $this->makeService($mock);

        $result = $service->verifyPayment('789');

        Assert::true($result->paid);
        Assert::same('789', $result->providerReference);
    }

    public function verifyPaymentReportsNotPaidWhenStateCodeIsHold(): void
    {
        // 20 = HOLD per the spec's x-robokassa-state-descriptions — not a
        // final "paid" state.
        $mock = new MockHandler([
            new Response(200, [], '<OperationStateResponse><Result><Code>0</Code></Result><State><Code>20</Code></State></OperationStateResponse>'),
        ]);
        $service = $this->makeService($mock);

        $result = $service->verifyPayment('789');

        Assert::false($result->paid);
    }

    public function verifyPaymentReportsNotPaidWhenTheOperationIsNotFound(): void
    {
        // Per the spec's operationNotFound example: Result.Code 3, no State
        // element at all.
        $mock = new MockHandler([
            new Response(200, [], '<OperationStateResponse><Result><Code>3</Code><Description>Not found</Description></Result></OperationStateResponse>'),
        ]);
        $service = $this->makeService($mock);

        $result = $service->verifyPayment('789');

        Assert::false($result->paid);
    }

    public function verifyPaymentReportsNotPaidWhenTheResponseIsUnparsableXml(): void
    {
        $mock = new MockHandler([
            new Response(200, [], 'not xml'),
        ]);
        $service = $this->makeService($mock);

        $result = $service->verifyPayment('789');

        Assert::false($result->paid);
        Assert::false($result->conclusive);
    }

    public function verifyPaymentReportsNotPaidWhenTheHttpCallFails(): void
    {
        $mock = new MockHandler([
            new ConnectException('Connection refused', new GuzzleRequest('GET', 'https://auth.robokassa.ru/')),
        ]);
        $service = $this->makeService($mock);

        $result = $service->verifyPayment('789');

        Assert::false($result->paid);
        Assert::false($result->conclusive);
    }

    public function aClearNotPaidStateIsConclusive(): void
    {
        $mock = new MockHandler([
            new Response(200, [], '<OperationStateResponse><Result><Code>0</Code></Result><State><Code>20</Code></State></OperationStateResponse>'),
        ]);

        $result = $this->makeService($mock)->verifyPayment('789');

        Assert::false($result->paid);
        Assert::true($result->conclusive);
    }

    public function verifyResultUrlCallbackDelegatesToTheSignatureService(): void
    {
        $service = $this->makeService(new MockHandler([]));

        $valid = 'fb984b27b26f757f5ba133c5d5a91059' /* md5 of 100.00:456:password2 */;

        Assert::true($service->verifyResultUrlCallback('100.00', '456', $valid));
        Assert::false($service->verifyResultUrlCallback('100.00', '456', 'wrong-signature'));
    }

    public function refundReturnsUnrefundedWhenPassword3IsNotConfigured(): void
    {
        $service = $this->makeService(new MockHandler([]));

        $result = $service->refund('789', 50.0);

        Assert::false($result->refunded);
        Assert::same('789', $result->providerReference);
        Assert::true(str_contains($result->message, 'Password #3'));
    }

    public function refundLooksUpOpKeyThenSubmitsARefundRequest(): void
    {
        $mock = new MockHandler([
            new Response(200, [], '<OperationStateResponse><Result><Code>0</Code></Result><State><Code>100</Code></State><Info><OpKey>opkey-abc-123</OpKey></Info></OperationStateResponse>'),
            new Response(200, [], json_encode(['success' => true, 'message' => null, 'requestId' => 'req-1'], JSON_THROW_ON_ERROR)),
        ]);
        $service = $this->makeService($mock, refundEnabled: true);

        $result = $service->refund('789', 50.0);

        Assert::true($result->refunded);
        Assert::same('req-1', $result->providerReference);
        Assert::true(str_contains($result->message, 'req-1'));
    }

    public function refundSignsTheRefundJwtWithPassword3AndTheLookedUpOpKey(): void
    {
        $mock = new MockHandler([
            new Response(200, [], '<OperationStateResponse><Result><Code>0</Code></Result><Info><OpKey>opkey-abc-123</OpKey></Info></OperationStateResponse>'),
            new Response(200, [], json_encode(['success' => true, 'message' => null, 'requestId' => 'req-1'], JSON_THROW_ON_ERROR)),
        ]);
        $service = $this->makeService($mock, refundEnabled: true);

        $service->refund('789', 50.0);

        $sentRequest = $mock->getLastRequest();
        Assert::notNull($sentRequest);
        /** @var string $jwt */
        $jwt = json_decode((string) $sentRequest->getBody(), true, 512, JSON_THROW_ON_ERROR);
        [$encodedHeader, $encodedPayload, $signature] = explode('.', $jwt);

        [$expectedDataToSign, $expectedSignature] = (new RobokassaSignatureService())->signRefundJwt(
            ['OpKey' => 'opkey-abc-123'],
            'password3',
        );

        Assert::same($expectedDataToSign, $encodedHeader . '.' . $encodedPayload);
        Assert::same($expectedSignature, $signature);
    }

    public function refundReturnsUnrefundedWhenTheOpKeyCannotBeLookedUp(): void
    {
        // Per the spec's operationNotFound example: no Info element at all.
        $mock = new MockHandler([
            new Response(200, [], '<OperationStateResponse><Result><Code>3</Code><Description>Not found</Description></Result></OperationStateResponse>'),
        ]);
        $service = $this->makeService($mock, refundEnabled: true);

        $result = $service->refund('789', 50.0);

        Assert::false($result->refunded);
        Assert::true(str_contains($result->message, 'OpKey'));
    }

    public function refundReturnsUnrefundedWhenTheRefundApiRejectsTheRequest(): void
    {
        // Matches the spec's own 401 example verbatim.
        $mock = new MockHandler([
            new Response(200, [], '<OperationStateResponse><Result><Code>0</Code></Result><Info><OpKey>opkey-abc-123</OpKey></Info></OperationStateResponse>'),
            new Response(401, [], json_encode([
                'success' => false,
                'message' => 'Signature key is not exists or partner have not access to API',
                'requestId' => null,
            ], JSON_THROW_ON_ERROR)),
        ]);
        $service = $this->makeService($mock, refundEnabled: true);

        $result = $service->refund('789', 50.0);

        Assert::false($result->refunded);
        Assert::same('Signature key is not exists or partner have not access to API', $result->message);
    }

    public function refundReturnsUnrefundedWhenTheHttpCallFails(): void
    {
        $mock = new MockHandler([
            new ConnectException('Connection refused', new GuzzleRequest('GET', 'https://auth.robokassa.ru/')),
        ]);
        $service = $this->makeService($mock, refundEnabled: true);

        $result = $service->refund('789', 50.0);

        Assert::false($result->refunded);
    }
}
