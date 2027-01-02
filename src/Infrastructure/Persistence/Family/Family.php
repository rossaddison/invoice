<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Family;

use App\Infrastructure\Persistence\Trait\RequireId;
use App\Invoice\Family\FamilyRepository;
use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use Cycle\Annotated\Annotation\Table\Index;

#[Entity(repository: FamilyRepository::class)]
#[Index(columns: ['street_sort_order'])]
class Family
{
    use RequireId;

    #[Column(type: 'primary')]
    private ?int $id = null;

    /**
     * The street's postcode, normalized as a Dwelling's is (uppercase, no space). The Dwelling Generator copies it onto
     * the dwellings it makes. A street whose postcode changes along the road leaves it empty.
     *
     * Declared here, not as a constructor argument: Cycle builds an entity without running its constructor, so a
     * promoted property would be uninitialized (and its getter would throw) whenever the schema Cycle is using does not
     * have the column yet, for example a cached schema read just after this column was added. A default on the property
     * itself still applies.
     */
    #[Column(type: 'string(10)', nullable: true)]
    private ?string $postcode = null;

    /**
     * Whether the work on this street is contracted out. Off until someone
     * says so, so it can later be picked out of the list. Declared here with
     * a default, for the same reason as $postcode.
     */
    #[Column(type: 'boolean', default: false)]
    private bool $contracted = false;

    /**
     * Where the start of the street is, from the postcode (the
     * homecare/fill-street-coordinates command), so a Street View link can be
     * made. Declared here with a default, for the same reason as $postcode.
     */
    #[Column(type: 'float', nullable: true)]
    private ?float $latitude = null;

    #[Column(type: 'float', nullable: true)]
    private ?float $longitude = null;

    public function __construct(
        #[Column(type: 'text', nullable: true)]
        private ?string $family_name = '',
        #[Column(type: 'text', nullable: true)]
        private ?string $family_commalist = '',
        #[Column(type: 'text', nullable: true)]
        private ?string $family_productprefix = '',
        #[Column(type: 'integer(11)', nullable: true)]
        private ?int $category_primary_id = null,
        #[Column(type: 'integer(11)', nullable: true)]
        private ?int $category_secondary_id = null,
        #[Column(type: 'integer(11)', nullable: true)]
        private ?int $street_sort_order = null,
    ) {
    }

    public function getPostcode(): ?string
    {
        return $this->postcode;
    }

    public function setPostcode(?string $postcode): void
    {
        $this->postcode = null === $postcode || '' === trim($postcode)
            ? null
            : strtoupper(str_replace(' ', '', $postcode));
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setCoordinates(?float $latitude, ?float $longitude): void
    {
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function isContracted(): bool
    {
        return $this->contracted;
    }

    public function setContracted(bool $contracted): void
    {
        $this->contracted = $contracted;
    }

    public function reqId(): int
    {
        return $this->requireId($this->id, 'Family');
    }

    public function hasIdentity(): bool
    {
        return $this->id !== null;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getFamilyName(): ?string
    {
        return $this->family_name;
    }

    public function setFamilyName(string $family_name): void
    {
        $this->family_name = $family_name;
    }

    public function getFamilyCommalist(): ?string
    {
        return $this->family_commalist;
    }

    public function setFamilyCommalist(string $family_commalist): void
    {
        $this->family_commalist = $family_commalist;
    }

    public function getFamilyProductprefix(): ?string
    {
        return $this->family_productprefix;
    }

    public function setFamilyProductprefix(
        string $family_productprefix
    ): void {
        $this->family_productprefix = $family_productprefix;
    }

    public function getCategoryPrimaryId(): ?int
    {
        return $this->category_primary_id;
    }

    public function setCategoryPrimaryId(int $category_primary_id): void
    {
        $this->category_primary_id = $category_primary_id;
    }

    public function getCategorySecondaryId(): ?int
    {
        return $this->category_secondary_id;
    }

    public function setCategorySecondaryId(
        int $category_secondary_id
    ): void {
        $this->category_secondary_id = $category_secondary_id;
    }

    public function getStreetSortOrder(): ?int
    {
        return $this->street_sort_order;
    }

    public function setStreetSortOrder(int $street_sort_order): void
    {
        $this->street_sort_order = $street_sort_order;
    }
}
