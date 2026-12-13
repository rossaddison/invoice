<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\CategoryPrimary;

use App\Infrastructure\Persistence\CategoryPrimary\CategoryPrimary;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use App\Invoice\CategoryPrimary\CategoryPrimaryService;
use Mockery as m;
use Testo\Assert;
use Testo\Test;

/**
 * Covers CategoryPrimaryService: saveCategoryPrimary's field assignment and
 * deleteCategoryPrimary.
 */
#[Test]
final class CategoryPrimaryServiceTest
{
    private function makeService(?CategoryPrimaryRepository $repository = null): CategoryPrimaryService
    {
        /** @var CategoryPrimaryRepository&m\MockInterface $repository */
        $repository = $repository ?? m::mock(CategoryPrimaryRepository::class);
        return new CategoryPrimaryService($repository);
    }

    public function saveCategoryPrimarySetsNameAndSaves(): void
    {
        $model = new CategoryPrimary();
        $array = ['name' => 'Consulting'];

        /** @var CategoryPrimaryRepository&m\MockInterface $repository */
        $repository = m::mock(CategoryPrimaryRepository::class);
        $e = $repository->expects('save');
        $e->once()->with($model);

        $service = $this->makeService($repository);
        $service->saveCategoryPrimary($model, $array);

        Assert::same('Consulting', $model->getName());
    }

    public function saveCategoryPrimarySkipsNameWhenMissing(): void
    {
        $model = new CategoryPrimary();

        /** @var CategoryPrimaryRepository&m\MockInterface $repository */
        $repository = m::mock(CategoryPrimaryRepository::class);
        $e = $repository->expects('save');
        $e->once()->with($model);

        $service = $this->makeService($repository);
        $service->saveCategoryPrimary($model, []);

        Assert::same('', $model->getName());
    }

    public function aPostcodeIsSavedInItsCanonicalForm(): void
    {
        $model = new CategoryPrimary();
        $repository = m::mock(CategoryPrimaryRepository::class);
        $repository->shouldReceive('save')->once()->with($model);

        $this->makeService($repository)->saveCategoryPrimary($model, ['postcode' => ' zz11aa ']);

        Assert::same('ZZ1 1AA', $model->getPostcode());
    }

    public function aBlankOrInvalidPostcodeClearsIt(): void
    {
        $model = new CategoryPrimary('Area', 'ZZ1 1AA');
        $repository = m::mock(CategoryPrimaryRepository::class);
        $repository->shouldReceive('save')->twice();
        $service = $this->makeService($repository);

        $service->saveCategoryPrimary($model, ['postcode' => '']);
        Assert::null($model->getPostcode());

        $model->setPostcode('ZZ1 1AA');
        $service->saveCategoryPrimary($model, ['postcode' => 'not a postcode']);
        Assert::null($model->getPostcode());
    }

    public function aCalendarCodeIsSavedAsTwoUpperCaseLetters(): void
    {
        $model = new CategoryPrimary();
        $repository = m::mock(CategoryPrimaryRepository::class);
        $repository->shouldReceive('save')->once()->with($model);

        $this->makeService($repository)->saveCategoryPrimary($model, ['abbreviated_name_code' => ' ne ']);

        Assert::same('NE', $model->getAbbreviatedNameCode());
    }

    public function aCodeThatIsNotTwoLettersIsCleared(): void
    {
        $model = new CategoryPrimary('Area', null, 'NE');
        $repository = m::mock(CategoryPrimaryRepository::class);
        $repository->shouldReceive('save')->times(4);
        $service = $this->makeService($repository);

        foreach (['', 'N', 'NEW', '1A'] as $bad) {
            $model->setAbbreviatedNameCode('NE');
            $service->saveCategoryPrimary($model, ['abbreviated_name_code' => $bad]);
            Assert::null($model->getAbbreviatedNameCode());
        }
    }

    public function postcodeAndCodeAreLeftAloneWhenTheKeysAreMissing(): void
    {
        $model = new CategoryPrimary('Area', 'ZZ1 1AA', 'NE');
        $repository = m::mock(CategoryPrimaryRepository::class);
        $repository->shouldReceive('save')->once()->with($model);

        $this->makeService($repository)->saveCategoryPrimary($model, ['name' => 'Renamed']);

        Assert::same('ZZ1 1AA', $model->getPostcode());
        Assert::same('NE', $model->getAbbreviatedNameCode());
    }

    public function normaliseCodeAcceptsOnlyTwoLetters(): void
    {
        Assert::same('NE', CategoryPrimaryService::normaliseCode('ne'));
        Assert::null(CategoryPrimaryService::normaliseCode(''));
        Assert::null(CategoryPrimaryService::normaliseCode('N'));
        Assert::null(CategoryPrimaryService::normaliseCode('N1'));
        Assert::null(CategoryPrimaryService::normaliseCode('NEW'));
    }

    public function deleteCategoryPrimaryCallsRepositoryDelete(): void
    {
        $model = new CategoryPrimary();

        /** @var CategoryPrimaryRepository&m\MockInterface $repository */
        $repository = m::mock(CategoryPrimaryRepository::class);
        $e = $repository->expects('delete');
        $e->once()->with($model);

        $service = $this->makeService($repository);
        $service->deleteCategoryPrimary($model);
    }
}
