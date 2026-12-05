<?php

declare(strict_types=1);

namespace App\Invoice\Inv;

use Yiisoft\Router\UrlGeneratorInterface;

/**
 * What the card view's toolbar needs to offer the pull point map: where the download is, and the two counts it
 * shows beside the button.
 */
final readonly class PullPointMapDownload
{
    public function __construct(
        public string $url,
        public int $withGps,
        public int $withoutGps,
    ) {
    }

    /**
     * The download for these pull points. Every route is under `/{_language}` and the controller's URL generator has no
     * default for it, so the language is passed here; without it the page fails with "expects at least argument values
     * for [_language]".
     *
     * @param array<array-key, mixed> $query the current filter, carried to the download
     */
    public static function forMap(
        UrlGeneratorInterface $urlGenerator,
        string $language,
        array $query,
        PullPointMap $map,
    ): self {
        return new self(
            $urlGenerator->generate('inv/pullPointMap', ['_language' => $language], $query),
            $map->withGps(),
            $map->withoutGps,
        );
    }
}
