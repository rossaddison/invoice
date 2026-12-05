<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Invoice\Client\ClientDwellingRepository;
use App\Invoice\Dwelling\DwellingForm;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Dwelling\DwellingService;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Hydrator\Hydrator;
use Yiisoft\Validator\Validator;

/**
 * A dwelling made by the generator can have no postcode, and it must still save from the edit form: the postcode is
 * not required, only limited to the 10 characters its column holds. Virtual data only.
 */
#[Test]
final class DwellingPostcodeRuleTest
{
    /**
     * @return array<string, list<string>>
     */
    private function errorsFor(string $postcode): array
    {
        $form = new DwellingForm();
        new FormHydrator(new Hydrator(), new Validator())->populateAndValidate($form, [
            'family_id' => '5',
            'house_number_numeric' => '1',
            'postcode' => $postcode,
        ]);

        return $form->getValidationResult()->getErrorMessagesIndexedByProperty();
    }

    public function aDwellingWithNoPostcodeIsAccepted(): void
    {
        Assert::same($this->errorsFor(''), []);
    }

    public function aPostcodeOfTenCharactersIsAccepted(): void
    {
        Assert::same($this->errorsFor('ZZ1 1AA'), []);
    }

    public function aPostcodeLongerThanTenCharactersIsRefused(): void
    {
        Assert::true(isset($this->errorsFor('ZZ1234567890')['postcode']));
    }

    public function aDwellingWithNoPostcodeSavesFromTheForm(): void
    {
        /** @var DwellingRepository<Dwelling>&m\MockInterface $repository */
        $repository = m::mock(DwellingRepository::class);
        $repository->shouldReceive('save');
        /** @var ClientDwellingRepository<Client>&m\MockInterface $clients */
        $clients = m::mock(ClientDwellingRepository::class);
        $dwelling = new Dwelling(family_id: 5, house_number_numeric: 1);

        new DwellingService($repository, $clients)->saveDwelling($dwelling, [
            'family_id' => '5',
            'house_number_numeric' => '1',
            'postcode' => '',
            'note' => 'Side gate sticks',
        ]);

        Assert::same($dwelling->getPostcode(), '');
        Assert::same($dwelling->getNote(), 'Side gate sticks');
    }
}
