<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\CategorySecondary;

use App\Infrastructure\Persistence\CategoryPrimary\CategoryPrimary;
use App\Infrastructure\Persistence\CategorySecondary\CategorySecondary;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository as CPR;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\CategorySecondary\CategorySecondaryService;
use Mockery as m;
use Testo\Assert;
use Testo\Test;

/**
 * Covers CategorySecondaryService: saveCategorySecondary's category-primary
 * relation persistence and field assignment, and deleteCategorySecondary.
 */
#[Test]
final class CategorySecondaryServiceTest
{
    private function makeService(
        ?CategorySecondaryRepository $repository = null,
        ?CPR $cpR = null,
    ): CategorySecondaryService {
        /** @var CategorySecondaryRepository&m\MockInterface $repository */
        $repository = $repository ?? m::mock(CategorySecondaryRepository::class);
        /** @var CPR&m\MockInterface $cpR */
        $cpR = $cpR ?? m::mock(CPR::class);
        return new CategorySecondaryService($repository, $cpR);
    }

    public function saveCategorySecondarySetsRelationAndFieldsAndSaves(): void
    {
        $model = new CategorySecondary();
        $array = ['category_primary_id' => 4, 'name' => 'Cloud Hosting'];

        /** @var CategoryPrimary&m\MockInterface $categoryPrimary */
        $categoryPrimary = m::mock(CategoryPrimary::class);

        /** @var CPR&m\MockInterface $cpR */
        $cpR = m::mock(CPR::class);
        $e = $cpR->expects('repoCategoryPrimaryQuery');
        $e->once()->with(4)->andReturn($categoryPrimary);

        /** @var CategorySecondaryRepository&m\MockInterface $repository */
        $repository = m::mock(CategorySecondaryRepository::class);
        $e2 = $repository->expects('save');
        $e2->once()->with($model);

        $service = $this->makeService($repository, $cpR);
        $service->saveCategorySecondary($model, $array);

        Assert::same($categoryPrimary, $model->getCategoryPrimary());
        Assert::same(4, $model->reqCategoryPrimaryId());
        Assert::same('Cloud Hosting', $model->getName());
    }

    public function saveCategorySecondaryStoresTheStartPostcodeInCanonicalForm(): void
    {
        $model = new CategorySecondary();

        /** @var CategorySecondaryRepository&m\MockInterface $repository */
        $repository = m::mock(CategorySecondaryRepository::class);
        $e = $repository->expects('save');
        $e->twice()->with($model);

        $service = $this->makeService($repository);
        $service->saveCategorySecondary($model, ['name' => 'Virtual Town 1', 'start_postcode' => ' zz1 2ab ']);
        Assert::same('ZZ1 2AB', $model->getStartPostcode());

        $service->saveCategorySecondary($model, ['start_postcode' => '']);
        Assert::null($model->getStartPostcode());
    }

    public function saveCategorySecondarySkipsRelationWhenIdMissing(): void
    {
        $model = new CategorySecondary();

        /** @var CPR&m\MockInterface $cpR */
        $cpR = m::mock(CPR::class);
        $cpR->shouldNotReceive('repoCategoryPrimaryQuery');

        /** @var CategorySecondaryRepository&m\MockInterface $repository */
        $repository = m::mock(CategorySecondaryRepository::class);
        $e = $repository->expects('save');
        $e->once()->with($model);

        $service = $this->makeService($repository, $cpR);
        $service->saveCategorySecondary($model, []);

        Assert::null($model->getCategoryPrimary());
    }

    public function deleteCategorySecondaryCallsRepositoryDelete(): void
    {
        $model = new CategorySecondary();

        /** @var CategorySecondaryRepository&m\MockInterface $repository */
        $repository = m::mock(CategorySecondaryRepository::class);
        $e = $repository->expects('delete');
        $e->once()->with($model);

        $service = $this->makeService($repository);
        $service->deleteCategorySecondary($model);
    }
}
