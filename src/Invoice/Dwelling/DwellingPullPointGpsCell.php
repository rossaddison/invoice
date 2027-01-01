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
        $position = [$dwelling->getLatitude(), $dwelling->getLongitude()];
        $hasGps = !in_array(null, $position, true);
        $rest = [$this->labels, $this->gpsUrl, $this->csrf];

        $id = $dwelling->reqId();
        $control = HomeCareCardHtml::gpsControl($id, $hasGps, ...$rest);

        return '✔ ' . $control;
    }
}
