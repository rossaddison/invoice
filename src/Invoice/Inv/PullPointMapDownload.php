<?php

declare(strict_types=1);

namespace App\Invoice\Inv;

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
}
