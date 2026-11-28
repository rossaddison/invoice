<?php

declare(strict_types=1);

namespace App\Auth;

use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\Family\FamilyRepository;

/**
 * The "My area is not listed" choice of the HomeCare sign-up.
 *
 * A resident whose area is not in the list gets a placeholder area (a CategorySecondary named `not_set_yet_<time>`) for
 * staff to file and rename later. A street is found by its name and its area, so a placeholder of its own for every
 * sign-up gave every sign-up a street and a house of its own: two residents of one house never met, and the house was
 * never seen as already taken. A street that already sits under a placeholder is reused, so the second resident of
 * "High Street, 3" lands on the same street and house as the first.
 *
 * Only a placeholder is reused, never a listed area: a resident who says their area is not listed does not live in the
 * listed area that has a street of the same name. Two towns that both have an unfiled "High Street" would share a
 * placeholder until staff file them; that is the price of matching by street name alone.
 */
final readonly class HomeCareAreaPlaceholder
{
    /** What a placeholder area is named, followed by the time it was made. */
    public const string NAME_PREFIX = 'not_set_yet_';

    public function __construct(
        private FamilyRepository $families,
        private CategorySecondaryRepository $areas,
    ) {
    }

    /**
     * The placeholder area that already holds a street of this name, or null when there is none (then the caller
     * makes a new one).
     */
    public function existingFor(string $street): ?int
    {
        $street = trim($street);
        if ('' === $street) {
            return null;
        }
        foreach ($this->families->repoFamiliesByNameQuery($street) as $family) {
            $areaId = $family->getCategorySecondaryId();
            if (null === $areaId) {
                continue;
            }
            $area = $this->areas->repoCategorySecondaryQuery($areaId);
            if (null !== $area && str_starts_with((string) $area->getName(), self::NAME_PREFIX)) {
                return $area->reqId();
            }
        }

        return null;
    }
}
