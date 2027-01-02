<?php

declare(strict_types=1);

namespace App\Invoice\StreetCoordinates;

use App\Invoice\Setting\SettingRepository;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use RuntimeException;

/**
 * Looks postcodes up in postcodes.io (open UK postcode data, no key), 100 at a
 * time. Only the postcodes are sent. The address of the service is a setting,
 * on the Settings Location tab.
 */
final class PostcodesIoLookup
{
    public const string SETTING_KEY = 'postcodes_io_url';

    public const string DEFAULT_URL = 'https://api.postcodes.io/postcodes';

    public const int BATCH_SIZE = 100;

    public function __construct(
        private readonly ClientInterface $http,
        private readonly RequestFactoryInterface $requests,
        private readonly StreamFactoryInterface $streams,
        private readonly SettingRepository $settings,
    ) {
    }

    /** The saved address, or the default while none is saved. */
    public static function configuredUrl(SettingRepository $settings): string
    {
        $url = trim($settings->getSetting(self::SETTING_KEY));

        return $url === '' ? self::DEFAULT_URL : $url;
    }

    /** Uppercase, no spaces: the form a street's postcode is stored in. */
    public static function normalise(string $postcode): string
    {
        return strtoupper((string) preg_replace('/\s+/', '', $postcode));
    }

    /**
     * @param list<string> $postcodes
     *
     * @return array<string, array{float, float}> latitude and longitude,
     *         keyed by the normalised postcode; a postcode not found is absent
     */
    public function lookup(array $postcodes): array
    {
        $url = self::configuredUrl($this->settings);
        if (!str_starts_with($url, 'https://')) {
            throw new RuntimeException(
                'The postcodes.io address must start with https://',
            );
        }
        $found = [];
        foreach (array_chunk($postcodes, self::BATCH_SIZE) as $batch) {
            $found += $this->batch($url, $batch);
        }

        return $found;
    }

    /**
     * @param list<string> $batch
     *
     * @return array<string, array{float, float}>
     */
    private function batch(string $url, array $batch): array
    {
        $body = json_encode(['postcodes' => $batch], JSON_THROW_ON_ERROR);
        $request = $this->requests->createRequest('POST', $url)
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('User-Agent', 'invoice-street-coordinates')
            ->withBody($this->streams->createStream($body));
        $response = $this->http->sendRequest($request);
        if ($response->getStatusCode() !== 200) {
            throw new RuntimeException(
                'postcodes.io answered ' . $response->getStatusCode(),
            );
        }

        return self::parse((string) $response->getBody());
    }

    /**
     * The bulk answer: {"status":200,"result":[{"query":"AB1 2CD","result":
     * {"latitude":51.5,"longitude":-0.1}}, {"query":"XX","result":null}]}.
     *
     * @return array<string, array{float, float}>
     */
    public static function parse(string $json): array
    {
        $data = json_decode($json, true);
        if (!is_array($data) || !is_array($data['result'] ?? null)) {
            throw new RuntimeException('postcodes.io sent an answer not understood');
        }
        $found = [];
        foreach (array_map(self::position(...), $data['result']) as $position) {
            if ($position !== null) {
                $found[$position[0]] = [$position[1], $position[2]];
            }
        }

        return $found;
    }

    /** @return array{string, float, float}|null */
    private static function position(mixed $item): ?array
    {
        if (!is_array($item) || !is_string($item['query'] ?? null)
            || !is_array($item['result'] ?? null)) {
            return null;
        }
        $latitude = $item['result']['latitude'] ?? null;
        $longitude = $item['result']['longitude'] ?? null;
        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            return null;
        }

        return [
            self::normalise($item['query']),
            (float) $latitude,
            (float) $longitude,
        ];
    }
}
