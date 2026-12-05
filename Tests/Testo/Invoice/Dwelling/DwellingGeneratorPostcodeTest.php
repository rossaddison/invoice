<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\Family\Family;
use App\Invoice\Client\ClientDwellingRepository;
use App\Invoice\Dwelling\DwellingGenerator;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Dwelling\DwellingService;
use App\Invoice\Family\FamilyForm;
use App\Invoice\Family\FamilyService;
use Tests\Testo\Support\TypedMock;
use Testo\Assert;
use Testo\Test;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Hydrator\Hydrator;
use Yiisoft\Validator\Validator;

/**
 * A street (Family) has a postcode and the Dwelling Generator copies it onto the dwellings it makes. A dwelling that is
 * already there gets it only when it has none: a postcode someone entered is never overwritten. Virtual data only.
 */
#[Test]
final class DwellingGeneratorPostcodeTest
{
    private const int STREET = 4;

    /** @var list<Dwelling> */
    private array $saved = [];

    private function generator(?Dwelling $alreadyThere = null): DwellingGenerator
    {
        $this->saved = [];
        $repository = TypedMock::of(DwellingRepository::class);
        $repository->shouldReceive('repoDwellingByFamilyIdAndHouseNumberQuery')->andReturn($alreadyThere);
        $next = 100;
        $repository->shouldReceive('save')->andReturnUsing(function (Dwelling $dwelling) use (&$next): void {
            if (!$dwelling->isPersisted()) {
                $dwelling->setId(++$next);
            }
            $this->saved[] = $dwelling;
        });
        $service = new DwellingService($repository, TypedMock::of(ClientDwellingRepository::class));

        return new DwellingGenerator($repository, $service);
    }

    private function existing(string $postcode): Dwelling
    {
        $dwelling = new Dwelling(family_id: self::STREET, house_number_numeric: 3, postcode: $postcode);
        $dwelling->setId(55);

        return $dwelling;
    }

    public function theStreetsPostcodeIsGivenToEachNewDwelling(): void
    {
        $this->generator()->generate(self::STREET, '1, 2', 'ZZ11AA');

        Assert::same(array_map(static fn (Dwelling $d): string => $d->getPostcode(), $this->saved), ['ZZ11AA', 'ZZ11AA']);
    }

    public function noStreetPostcodeLeavesTheDwellingsPostcodeEmpty(): void
    {
        $this->generator()->generate(self::STREET, '1');

        Assert::same($this->saved[0]->getPostcode(), '');
    }

    public function anExistingDwellingWithoutAPostcodeGetsTheStreetsPostcode(): void
    {
        $dwelling = $this->existing('');

        $result = $this->generator($dwelling)->generate(self::STREET, '3', 'ZZ11AA');

        Assert::same($dwelling->getPostcode(), 'ZZ11AA');
        Assert::same($result->existingIds, [55]);
        Assert::same($result->createdIds, []);
    }

    public function anExistingDwellingsOwnPostcodeIsNeverOverwritten(): void
    {
        $dwelling = $this->existing('ZZ29ZZ');

        $this->generator($dwelling)->generate(self::STREET, '3', 'ZZ11AA');

        Assert::same($dwelling->getPostcode(), 'ZZ29ZZ');
        Assert::same($this->saved, []);
    }

    public function aStreetPostcodeIsStoredUpperCaseWithoutSpaces(): void
    {
        $family = new Family();
        $family->setPostcode('zz1 1aa');

        Assert::same($family->getPostcode(), 'ZZ11AA');
    }

    public function anEmptyStreetPostcodeIsStoredAsNothing(): void
    {
        $family = new Family();
        $family->setPostcode('ZZ11AA');
        $family->setPostcode('  ');

        Assert::null($family->getPostcode());
    }

    /**
     * Cycle builds an entity without running its constructor. When the schema it is using has no postcode column yet
     * (a cached schema just after the column was added) nothing sets the property, and reading it must not throw.
     */
    public function aStreetBuiltWithoutItsConstructorReadsAnEmptyPostcode(): void
    {
        $family = new \ReflectionClass(Family::class)->newInstanceWithoutConstructor();

        Assert::null($family->getPostcode());
    }

    public function theStreetFormSavesAndShowsThePostcode(): void
    {
        $repository = TypedMock::of(\App\Invoice\Family\FamilyRepository::class);
        $repository->shouldReceive('save');
        $family = new Family();

        new FamilyService($repository)->saveFamily($family, ['family_name' => 'Virtual Close', 'postcode' => 'zz1 1aa']);

        Assert::same(FamilyForm::show($family)->getPostcode(), 'ZZ11AA');
    }

    public function aSaveThatDoesNotPostThePostcodeLeavesItAlone(): void
    {
        $repository = TypedMock::of(\App\Invoice\Family\FamilyRepository::class);
        $repository->shouldReceive('save');
        $family = new Family();
        $family->setPostcode('ZZ11AA');

        new FamilyService($repository)->saveFamily($family, ['family_name' => 'Virtual Close']);

        Assert::same($family->getPostcode(), 'ZZ11AA');
    }

    public function aStreetPostcodeLongerThanTenCharactersIsRefused(): void
    {
        $form = new FamilyForm();
        new FormHydrator(new Hydrator(), new Validator())
            ->populateAndValidate($form, ['family_name' => 'Virtual Close', 'postcode' => 'ZZ1234567890']);

        Assert::true(isset($form->getValidationResult()->getErrorMessagesIndexedByProperty()['postcode']));
    }
}
