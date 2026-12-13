<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\CategoryPrimary;

use App\Infrastructure\Persistence\{Trait\RequireId};
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository as CPR;
use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use Cycle\Annotated\Annotation\Table\Index;

#[Entity(repository: CPR::class)]
#[Index(columns: ['abbreviated_name_code'], name: 'category_primary_code_idx', unique: true)]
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
         * when not set. Unique in the database (category_primary_code_idx); the form checks it first so the user
         * sees a message. Several nulls are allowed.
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
