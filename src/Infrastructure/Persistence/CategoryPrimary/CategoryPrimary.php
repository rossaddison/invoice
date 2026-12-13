<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\CategoryPrimary;

use App\Infrastructure\Persistence\{Trait\RequireId};
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository as CPR;
use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;

#[Entity(repository: CPR::class)]
class CategoryPrimary
{
    use RequireId;

    #[Column(type: 'primary')]
    private ?int $id = null;

    public function __construct(
        #[Column(type: 'text', nullable: true)]
        public ?string $name = '',
        /**
         * The HomeCare run area's meeting point: the UK postcode, in canonical form ("AB1 2CD"), where the
         * workers get into the van. Null when not set.
         */
        #[Column(type: 'string(10)', nullable: true)]
        private ?string $postcode = null,
        /**
         * Two upper-case letters that mark the area's run dates in the Copy Invoice calendar (e.g. "NE"). Null
         * when not set. Kept unique by the form's check, not by a database index, because an index added in the
         * same schema sync as its column fails (see the note in docs/HOMECARE_SCHEDULER_DECEMBER_2026.md).
         */
        #[Column(type: 'string(2)', nullable: true)]
        private ?string $abbreviated_name_code = null,
    ) {
        $this->name = $name;
    }

    public function reqId(): int
    {
        return $this->requireId($this->id, 'CategoryPrimary');
    }

    public function hasIdentity(): bool
    {
        return $this->id !== null;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getPostcode(): ?string
    {
        return $this->postcode;
    }

    public function setPostcode(?string $postcode): void
    {
        $this->postcode = $postcode;
    }

    public function getAbbreviatedNameCode(): ?string
    {
        return $this->abbreviated_name_code;
    }

    public function setAbbreviatedNameCode(?string $abbreviatedNameCode): void
    {
        $this->abbreviated_name_code = $abbreviatedNameCode;
    }
}
