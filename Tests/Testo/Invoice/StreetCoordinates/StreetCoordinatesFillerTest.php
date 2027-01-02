<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\StreetCoordinates;

use App\Infrastructure\Persistence\Family\Family;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\StreetCoordinates\PostcodesIoLookup;
use App\Invoice\StreetCoordinates\StreetCoordinatesFiller;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;

#[Test]
final class StreetCoordinatesFillerTest
{
    /** @var list<string> */
    private array $asked = [];
    /** @var list<Family> */
    private array $saved = [];

    public function aStreetGetsItsPostcodesCoordinates(): void
    {
        $street = $this->street('zz99 9zz');

        $result = $this->filler([$street])->fill(false, false);

        Assert::same(1, $result->checked);
        Assert::same(1, $result->updated);
        Assert::same([], $result->notFound);
        Assert::same(51.5, $street->getLatitude());
        Assert::same(-0.1, $street->getLongitude());
        Assert::same(1, count($this->saved));
    }

    public function aStreetThatHasCoordinatesIsLeftAloneUnlessForced(): void
    {
        $street = $this->street('ZZ999ZZ');
        $street->setCoordinates(1.0, 2.0);

        $left = $this->filler([$street])->fill(false, false);
        $forced = $this->filler([$street])->fill(true, false);

        Assert::same(0, $left->checked);
        Assert::same(1, $forced->updated);
        Assert::same(51.5, $street->getLatitude());
    }

    public function aPostcodeSharedByStreetsIsAskedForOnce(): void
    {
        $streets = [$this->street('ZZ999ZZ'), $this->street('zz99 9zz')];

        $result = $this->filler($streets)->fill(false, false);

        Assert::same(2, $result->updated);
        Assert::same(['ZZ999ZZ'], $this->asked);
    }

    public function aPostcodeNotFoundIsReportedAndLeftEmpty(): void
    {
        $street = $this->street('ZZ88ZZ');

        $result = $this->filler([$street])->fill(false, false);

        Assert::same(0, $result->updated);
        Assert::same(['ZZ88ZZ'], $result->notFound);
        Assert::null($street->getLatitude());
        Assert::same([], $this->saved);
    }

    public function aDryRunCountsButSavesNothing(): void
    {
        $street = $this->street('ZZ999ZZ');

        $result = $this->filler([$street])->fill(false, true);

        Assert::same(1, $result->updated);
        Assert::null($street->getLatitude());
        Assert::same([], $this->saved);
    }

    private function street(string $postcode): Family
    {
        $street = new Family('Test Street');
        $street->setPostcode($postcode);

        return $street;
    }

    /** @param list<Family> $streets */
    private function filler(array $streets): StreetCoordinatesFiller
    {
        $this->asked = [];
        $this->saved = [];
        $families = TypedMock::of(FamilyRepository::class);
        $families->allows('repoStreetsWithPostcode')->andReturn($streets);
        $families->allows('save')->andReturnUsing(
            function (Family $street): void {
                $this->saved[] = $street;
            },
        );
        $lookup = TypedMock::of(PostcodesIoLookup::class);
        $lookup->allows('lookup')->andReturnUsing(
            /** @param list<string> $postcodes */
            function (array $postcodes): array {
                $this->asked = $postcodes;

                return array_intersect_key(
                    ['ZZ999ZZ' => [51.5, -0.1]],
                    array_flip($postcodes),
                );
            },
        );

        return new StreetCoordinatesFiller($families, $lookup);
    }
}
