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
 * A dwelling carries a short note for the office. It is saved from the form, an empty box clears it, a save that does
 * not post it leaves it alone (the pull point toggle posts only its own field), and it is at most 255 characters.
 * Virtual data only.
 */
#[Test]
final class DwellingNoteTest
{
    private function service(): DwellingService
    {
        /** @var DwellingRepository<Dwelling>&m\MockInterface $repository */
        $repository = m::mock(DwellingRepository::class);
        $repository->shouldReceive('save');
        /** @var ClientDwellingRepository<Client>&m\MockInterface $clients */
        $clients = m::mock(ClientDwellingRepository::class);

        return new DwellingService($repository, $clients);
    }

    public function aNewDwellingHasNoNote(): void
    {
        Assert::null(new Dwelling()->getNote());
    }

    public function theNoteIsSavedFromTheForm(): void
    {
        $dwelling = new Dwelling();

        $this->service()->saveDwelling($dwelling, ['note' => 'Dog in the back garden, side gate sticks']);

        Assert::same($dwelling->getNote(), 'Dog in the back garden, side gate sticks');
    }

    public function anEmptyBoxClearsTheNote(): void
    {
        $dwelling = new Dwelling(note: 'Side gate sticks');

        $this->service()->saveDwelling($dwelling, ['note' => '']);

        Assert::null($dwelling->getNote());
    }

    public function aSaveThatDoesNotPostTheNoteLeavesItAlone(): void
    {
        $dwelling = new Dwelling(note: 'Side gate sticks');

        $this->service()->saveDwelling($dwelling, ['pull_point' => '1']);

        Assert::same($dwelling->getNote(), 'Side gate sticks');
    }

    public function theFormShowsTheNote(): void
    {
        $form = DwellingForm::show(new Dwelling(family_id: 5, house_number_numeric: 1, postcode: 'ZZ11AA', note: 'Dog'));

        Assert::same($form->getNote(), 'Dog');
    }

    /**
     * @return array<string, list<string>>
     */
    private function errorsFor(string $note): array
    {
        $form = new DwellingForm();
        new FormHydrator(new Hydrator(), new Validator())->populateAndValidate($form, [
            'family_id' => '5',
            'house_number_numeric' => '1',
            'postcode' => 'ZZ11AA',
            'note' => $note,
        ]);

        return $form->getValidationResult()->getErrorMessagesIndexedByProperty();
    }

    public function aNoteOfTwoHundredAndFiftyFiveCharactersIsAccepted(): void
    {
        Assert::same($this->errorsFor(str_repeat('a', 255)), []);
    }

    public function aNoteOfTwoHundredAndFiftySixCharactersIsRefused(): void
    {
        Assert::true(isset($this->errorsFor(str_repeat('a', 256))['note']));
    }
}
