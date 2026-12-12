<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Helpers;

use App\Invoice\Helpers\Sms\SmsService;
use App\Invoice\Setting\SettingRepository;
use Mockery as m;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Testo\Assert;
use Testo\Test;

/** The text message goes to Twilio with basic auth and a form body, and nothing is sent unless SMS is configured. */
#[Test]
final class SmsServiceTest
{
    private const string TO = '+441632960123';

    /** @param array<string, string> $settings */
    private function service(array $settings, ?ClientInterface $client = null): SmsService
    {
        /** @var SettingRepository&m\MockInterface $sR */
        $sR = m::mock(SettingRepository::class);
        $sR->shouldReceive('getSetting')->andReturnUsing(static fn (string $key): string => $settings[$key] ?? '');
        $sR->shouldReceive('decode')->andReturnUsing(static fn (string $value): string => $value);
        $factory = new Psr17Factory();
        /** @var ClientInterface&m\MockInterface $http */
        $http = $client ?? m::mock(ClientInterface::class);
        /** @var LoggerInterface&m\MockInterface $logger */
        $logger = m::spy(LoggerInterface::class);

        return new SmsService($sR, $http, $factory, $factory, $logger);
    }

    /** @return array<string, string> */
    private function configured(): array
    {
        return ['enable_sms' => '1', 'sms_twilio_account_sid' => 'ACtest', 'sms_twilio_auth_token' => 'secret', 'sms_from' => '+441632960000'];
    }

    public function itIsConfiguredOnlyWhenSwitchedOnWithAllThreeSettings(): void
    {
        Assert::true($this->service($this->configured())->isConfigured());
        foreach (['enable_sms' => '0', 'sms_twilio_account_sid' => '', 'sms_twilio_auth_token' => '', 'sms_from' => ''] as $key => $value) {
            $settings = $this->configured();
            $settings[$key] = $value;
            Assert::false($this->service($settings)->isConfigured());
        }
    }

    public function nothingIsSentWhenNotConfigured(): void
    {
        $result = $this->service([])->send(self::TO, 'Hello');

        Assert::false($result->sent);
    }

    public function aMessageIsPostedToTwilioWithBasicAuthAndAFormBody(): void
    {
        $factory = new Psr17Factory();
        $uri = $auth = $sentBody = '';
        /** @var ClientInterface&m\MockInterface $http */
        $http = m::mock(ClientInterface::class);
        $http->shouldReceive('sendRequest')->once()->andReturnUsing(
            function (RequestInterface $request) use (&$uri, &$auth, &$sentBody, $factory): ResponseInterface {
                $uri = (string) $request->getUri();
                $auth = $request->getHeaderLine('Authorization');
                $sentBody = (string) $request->getBody();
                return $factory->createResponse(201)->withBody($factory->createStream('{"sid":"SM123"}'));
            },
        );

        $result = $this->service($this->configured(), $http)->send(self::TO, 'Hello there');

        Assert::true($result->sent);
        Assert::same('SM123', $result->messageId);
        Assert::same('https://api.twilio.com/2010-04-01/Accounts/ACtest/Messages.json', $uri);
        Assert::same('Basic ' . base64_encode('ACtest:secret'), $auth);
        Assert::same('To=%2B441632960123&From=%2B441632960000&Body=Hello+there', $sentBody);
    }

    public function anErrorStatusIsReportedAndNotSent(): void
    {
        $factory = new Psr17Factory();
        /** @var ClientInterface&m\MockInterface $http */
        $http = m::mock(ClientInterface::class);
        $http->shouldReceive('sendRequest')->once()->andReturn(
            $factory->createResponse(401)->withBody($factory->createStream('{"message":"Authenticate"}')),
        );

        $result = $this->service($this->configured(), $http)->send(self::TO, 'Hello');

        Assert::false($result->sent);
        Assert::true(null !== $result->error && str_contains($result->error, '401'));
    }
}
