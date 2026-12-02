<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

/**
 * Why a GPS reading was not saved. The value is the translation key of the message shown to the admin.
 */
enum DwellingGpsRefusal: string
{
    /** Missing, not a number, out of range, or the 0,0 "no fix" position. */
    case Invalid = 'dwelling.gps.invalid';

    /** The phone reported an accuracy worse than {@see DwellingGpsFix::MAX_ACCURACY_METRES}. */
    case TooInaccurate = 'dwelling.gps.accuracy.poor';
}
