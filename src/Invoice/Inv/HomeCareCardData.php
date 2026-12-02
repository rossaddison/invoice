<?php

declare(strict_types=1);

namespace App\Invoice\Inv;

/**
 * What one HomeCare card on the invoice index shows: the four dwelling fields (post code, street, house number,
 * pull point) and the little the buttons need. A card for an invoice whose client has no dwelling has no
 * dwelling id and shows only its invoice number.
 */
final readonly class HomeCareCardData
{
    public function __construct(
        public int $invId,
        public string $invNumber,
        public ?int $dwellingId = null,
        public string $street = '',
        public string $houseNumber = '',
        public string $postcode = '',
        public bool $pullPoint = false,
        /** The dwelling already has coordinates, so the GPS button offers a refresh. */
        public bool $hasGps = false,
        /** Where the map link takes the driver: "lat,lng" when known, otherwise the address, otherwise ''. */
        public string $destination = '',
        public ?float $latitude = null,
        public ?float $longitude = null,
    ) {
    }

    public function hasDwelling(): bool
    {
        return null !== $this->dwellingId;
    }
}
