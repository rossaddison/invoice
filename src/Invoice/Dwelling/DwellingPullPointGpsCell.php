<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Invoice\Inv\Widget\HomeCareCardHtml;
use App\Invoice\Inv\Widget\HomeCareCardLabels;
use Stringable;

/**
 * The pull point column of the dwelling list: a tick and the GPS button for a
 * pull point, nothing for any other dwelling.
 */
final readonly class DwellingPullPointGpsCell
{
    public function __construct(
        private HomeCareCardLabels $labels,
        private string $gpsUrl,
        private string|Stringable $csrf,
    ) {
    }

    public function render(Dwelling $dwelling): string
    {
        if (!$dwelling->isPullPoint()) {
            return '';
        }
        $hasGps = null !== $dwelling->getLatitude()
            && null !== $dwelling->getLongitude();
        $control = HomeCareCardHtml::gpsControl(
            $dwelling->reqId(),
            $hasGps,
            $this->labels,
            $this->gpsUrl,
            $this->csrf,
        );

        return '✔ ' . $control;
    }
}
