<?php

declare(strict_types=1);

namespace App\Invoice\Helpers\Sms;

use App\Invoice\Setting\SettingRepository;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Log\LoggerInterface;
use Yiisoft\Json\Json;

/**
 * Sends a plain text message through Twilio's Programmable Messaging REST API over a PSR-18 client, as
 * WhatsAppService does for Meta. Settings: enable_sms, sms_twilio_account_sid, sms_twilio_auth_token (stored encoded)
 * and sms_from (a Twilio number, or an alphanumeric sender ID where the country allows one).
 *
 * @see https://www.twilio.com/docs/messaging/api/message-resource#create-a-message-resource
 */
final class SmsService
{
    private const string API_BASE_URL = 'https://api.twilio.com/2010-04-01/Accounts';

    public function __construct(
        private readonly SettingRepository $settings,
        private readonly ClientInterface $httpClient,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function isConfigured(): bool
    {
        return '1' === $this->settings->getSetting('enable_sms')
            && '' !== $this->accountSid()
            && '' !== $this->authToken()
            && '' !== $this->from();
    }

    /** @param string $toPhoneNumber international form, e.g. +441632960123 */
    public function send(string $toPhoneNumber, string $body): SmsSendResult
    {
        if (!$this->isConfigured()) {
            return new SmsSendResult(false, null, 'SMS is not configured.');
        }
        try {
            $request = $this->requestFactory
                ->createRequest('POST', self::API_BASE_URL . '/' . rawurlencode($this->accountSid()) . '/Messages.json')
                ->withHeader('Authorization', 'Basic ' . base64_encode($this->accountSid() . ':' . $this->authToken()))
                ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
                ->withBody($this->streamFactory->createStream(http_build_query([
                    'To' => $toPhoneNumber,
                    'From' => $this->from(),
                    'Body' => $body,
                ])));
            $response = $this->httpClient->sendRequest($request);
            return $this->resolveResult($response->getStatusCode(), (string) $response->getBody());
        } catch (ClientExceptionInterface $e) {
            $this->logger->error('SMS send failed.', ['exception' => $e]);
            return new SmsSendResult(false, null, $e->getMessage());
        }
    }

    private function accountSid(): string
    {
        return $this->settings->getSetting('sms_twilio_account_sid');
    }

    private function authToken(): string
    {
        $encoded = $this->settings->getSetting('sms_twilio_auth_token');
        return '' !== $encoded ? (string) $this->settings->decode($encoded) : '';
    }

    private function from(): string
    {
        return $this->settings->getSetting('sms_from');
    }

    private function resolveResult(int $statusCode, string $responseBody): SmsSendResult
    {
        if ($statusCode >= 400) {
            $this->logger->error('SMS send failed.', ['status' => $statusCode, 'body' => $responseBody]);
            return new SmsSendResult(false, null, 'SMS API HTTP ' . $statusCode . ': ' . $responseBody);
        }
        /** @var array{sid?: string} $decoded */
        $decoded = (array) Json::decode($responseBody);
        return new SmsSendResult(true, $decoded['sid'] ?? null, null);
    }
}
