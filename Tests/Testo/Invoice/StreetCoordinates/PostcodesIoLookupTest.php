<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\StreetCoordinates;

use App\Invoice\Setting\SettingRepository;
use App\Invoice\StreetCoordinates\PostcodesIoLookup;
use HttpSoft\Message\RequestFactory;
use HttpSoft\Message\Response;
use HttpSoft\Message\StreamFactory;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use RuntimeException;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;

#[Test]
final class PostcodesIoLookupTest
{
    /** @var list<RequestInterface> */
    private array $requests = [];

    public function theAddressDefaultsUntilOneIsSaved(): void
    {
        Assert::same(
            PostcodesIoLookup::DEFAULT_URL,
            PostcodesIoLookup::configuredUrl($this->settings('')),
        );
        Assert::same(
            'https://lookup.example.test/bulk',
            PostcodesIoLookup::configuredUrl(
                $this->settings(' https://lookup.example.test/bulk '),
            ),
        );
    }

    public function postcodesAreNormalisedLikeAStreetsPostcode(): void
    {
        Assert::same('ZZ999ZZ', PostcodesIoLookup::normalise(' zz99 9zz '));
    }

    public function theBulkAnswerIsReadAndUnknownPostcodesAreLeftOut(): void
    {
        $json = '{"status":200,"result":['
            . '{"query":"ZZ99 9ZZ","result":{"latitude":51.5,"longitude":-0.1}},'
            . '{"query":"ZZ8 8ZZ","result":null},'
            . '{"query":"ZZ1 1ZZ","result":{"latitude":"x","longitude":1}}]}';

        Assert::same(
            ['ZZ999ZZ' => [51.5, -0.1]],
            PostcodesIoLookup::parse($json),
        );
    }

    public function anAnswerNotUnderstoodIsAnError(): void
    {
        $parse = static fn (): array => PostcodesIoLookup::parse('not json');

        Assert::true($this->fails($parse));
    }

    public function postcodesAreSentInBatchesOfAHundredAsJson(): void
    {
        $codes = [];
        for ($i = 0; $i < 150; $i++) {
            $codes[] = 'ZZ' . $i . '9ZZ';
        }

        $this->lookup($this->settings(''), 200)->lookup($codes);

        Assert::same(2, count($this->requests));
        $first = $this->requests[0];
        Assert::same('POST', $first->getMethod());
        Assert::same(PostcodesIoLookup::DEFAULT_URL, (string) $first->getUri());
        Assert::same('application/json', $first->getHeaderLine('Content-Type'));
        /** @var array{postcodes: list<string>} $sent */
        $sent = json_decode((string) $first->getBody(), true);
        Assert::same(100, count($sent['postcodes']));
    }

    public function theSavedAddressIsUsed(): void
    {
        $settings = $this->settings('https://lookup.example.test/bulk');

        $this->lookup($settings, 200)->lookup(['ZZ999ZZ']);

        Assert::same(
            'https://lookup.example.test/bulk',
            (string) $this->requests[0]->getUri(),
        );
    }

    public function anAddressThatIsNotHttpsIsRefused(): void
    {
        $lookup = $this->lookup($this->settings('http://lookup.example.test'), 200);

        Assert::true($this->fails(static fn () => $lookup->lookup(['ZZ999ZZ'])));
        Assert::same([], $this->requests);
    }

    public function aServiceErrorIsAnError(): void
    {
        $lookup = $this->lookup($this->settings(''), 500);

        Assert::true($this->fails(static fn () => $lookup->lookup(['ZZ999ZZ'])));
    }

    private function fails(callable $call): bool
    {
        try {
            $call();
        } catch (RuntimeException) {
            return true;
        }

        return false;
    }

    private function settings(string $url): SettingRepository
    {
        $settings = TypedMock::of(SettingRepository::class);
        $settings->allows('getSetting')
            ->with(PostcodesIoLookup::SETTING_KEY)
            ->andReturn($url);

        return $settings;
    }

    private function lookup(
        SettingRepository $settings,
        int $status,
    ): PostcodesIoLookup {
        $this->requests = [];
        $client = TypedMock::of(ClientInterface::class);
        $client->allows('sendRequest')->andReturnUsing(
            function (RequestInterface $request) use ($status): Response {
                $this->requests[] = $request;
                $response = new Response($status);
                $response->getBody()->write('{"status":200,"result":[]}');

                return $response;
            },
        );

        return new PostcodesIoLookup(
            $client,
            new RequestFactory(),
            new StreamFactory(),
            $settings,
        );
    }
}
