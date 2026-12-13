<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice;

use App\Invoice\CategoryPrimary\CategoryPrimaryController;
use App\Invoice\CategorySecondary\CategorySecondaryController;
use App\Invoice\FromDropDown\FromDropDownController;
use App\Invoice\Group\GroupController;
use App\Invoice\InvRecurring\InvRecurringController;
use App\Invoice\PaymentPeppol\PaymentPeppolController;
use App\Invoice\PostalAddress\PostalAddressController;
use App\Invoice\ProductProperty\ProductPropertyController;
use App\Invoice\Profile\ProfileController;
use App\Invoice\Unit\UnitController;
use App\Invoice\Worker\WorkerController;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\IndexPager;

/**
 * The index pagers: the grid links to ?page=N, so each list must show the page the query names,
 * the route's page when the query names none, and page 1 when neither does.
 */
#[Test]
final class IndexPagingTest
{
    private IndexPager $pager;

    public function __construct()
    {
        $this->pager = new IndexPager();
    }

    /**
     * @param class-string $controllerClass
     */
    private function assertPaging(string $controllerClass): void
    {
        Assert::same(3, $this->pager->pageShown($controllerClass, '3', null), 'the query page');
        Assert::same(2, $this->pager->pageShown($controllerClass, null, '2'), 'the route page');
        Assert::same(3, $this->pager->pageShown($controllerClass, '3', '2'), 'the query beats the route');
        Assert::same(1, $this->pager->pageShown($controllerClass, null, null), 'page 1 by default');
    }

    #[Test]
    public function categoryPrimaryShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(CategoryPrimaryController::class);
    }

    #[Test]
    public function categorySecondaryShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(CategorySecondaryController::class);
    }

    #[Test]
    public function fromDropDownShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(FromDropDownController::class);
    }

    #[Test]
    public function groupShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(GroupController::class);
    }

    #[Test]
    public function invRecurringShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(InvRecurringController::class);
    }

    #[Test]
    public function paymentPeppolShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(PaymentPeppolController::class);
    }

    #[Test]
    public function postalAddressShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(PostalAddressController::class);
    }

    #[Test]
    public function productPropertyShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(ProductPropertyController::class);
    }

    #[Test]
    public function profileShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(ProfileController::class);
    }

    #[Test]
    public function unitShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(UnitController::class);
    }

    #[Test]
    public function workerShowsThePageTheQueryNames(): void
    {
        $this->assertPaging(WorkerController::class);
    }
}
