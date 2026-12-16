<?php

declare(strict_types=1);

namespace Tests\PHPUnit\Invoice;

use App\Invoice\AllowanceCharge\AllowanceChargeController;
use App\Invoice\Company\CompanyController;
use App\Invoice\CompanyPrivate\CompanyPrivateController;
use App\Invoice\CustomField\CustomFieldController;
use App\Invoice\DeliveryParty\DeliveryPartyController;
use App\Invoice\GeneratorRelation\GeneratorRelationController;
use App\Invoice\InvItemAllowanceCharge\InvItemAllowanceChargeController;
use App\Invoice\ItemLookup\ItemLookupController;
use App\Invoice\Merchant\MerchantController;
use App\Invoice\ProductImage\ProductImageController;
use App\Invoice\QuoteItemAllowanceCharge\QuoteItemAllowanceChargeController;
use App\Invoice\UnitPeppol\UnitPeppolController;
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
use Mockery as m;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Testo\Support\IndexPager;

/**
 * The index pagers: the grid links to ?page=N, so each list must show the page the query names,
 * the route's page when the query names none, and page 1 when neither does.
 *
 * The same checks run under Testo (Tests/Testo/Invoice/IndexPagingTest.php); this copy exists because
 * SonarCloud counts a method's declaration lines from PHPUnit coverage only.
 */
final class IndexPagingTest extends TestCase
{
    #[\Override]
    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }

    /**
     * @return array<string, array{class-string}>
     */
    public static function controllers(): array
    {
        return [
            'CategoryPrimary' => [CategoryPrimaryController::class],
            'CategorySecondary' => [CategorySecondaryController::class],
            'FromDropDown' => [FromDropDownController::class],
            'Group' => [GroupController::class],
            'InvRecurring' => [InvRecurringController::class],
            'PaymentPeppol' => [PaymentPeppolController::class],
            'PostalAddress' => [PostalAddressController::class],
            'ProductProperty' => [ProductPropertyController::class],
            'Profile' => [ProfileController::class],
            'Unit' => [UnitController::class],
            'Worker' => [WorkerController::class],
        ];
    }

    /**
     * @param class-string $controllerClass
     */
    #[DataProvider('controllers')]
    public function testTheListShowsThePageTheQueryNames(string $controllerClass): void
    {
        $pager = new IndexPager();
        $this->assertSame(3, $pager->pageShown($controllerClass, '3', null), 'the query page');
        $this->assertSame(2, $pager->pageShown($controllerClass, null, '2'), 'the route page');
        $this->assertSame(3, $pager->pageShown($controllerClass, '3', '2'), 'the query beats the route');
        $this->assertSame(1, $pager->pageShown($controllerClass, null, null), 'page 1 by default');
    }
    /**
     * @return array<string, array{class-string}>
     */
    public static function queryOnlyControllers(): array
    {
        return [
            'AllowanceCharge' => [AllowanceChargeController::class],
            'Company' => [CompanyController::class],
            'CompanyPrivate' => [CompanyPrivateController::class],
            'CustomField' => [CustomFieldController::class],
            'DeliveryParty' => [DeliveryPartyController::class],
            'GeneratorRelation' => [GeneratorRelationController::class],
            'InvItemAllowanceCharge' => [InvItemAllowanceChargeController::class],
            'ItemLookup' => [ItemLookupController::class],
            'Merchant' => [MerchantController::class],
            'ProductImage' => [ProductImageController::class],
            'QuoteItemAllowanceCharge' => [
                QuoteItemAllowanceChargeController::class,
            ],
            'UnitPeppol' => [UnitPeppolController::class],
        ];
    }

    /**
     * @param class-string $controllerClass
     */
    #[DataProvider('queryOnlyControllers')]
    public function testTheListShowsThePageTheQueryNamesAndNoOther(
        string $controllerClass,
    ): void {
        $pager = new IndexPager();
        $this->assertSame(3, $pager->pageShown($controllerClass, '3', null));
        $this->assertSame(1, $pager->pageShown($controllerClass, null, null));
        $this->assertSame(1, $pager->pageShown($controllerClass, '0', null));
    }

    /**
     * @return array<string, array{class-string, string}>
     */
    public static function itemControllers(): array
    {
        return [
            'InvItemAllowanceCharge' => [
                InvItemAllowanceChargeController::class,
                'repoInvItemquery',
            ],
            'QuoteItemAllowanceCharge' => [
                QuoteItemAllowanceChargeController::class,
                'repoQuoteItemquery',
            ],
        ];
    }

    /**
     * Opened without an item (the list's own links used to drop it), the
     * list is empty on page 1 instead of failing on a missing query key,
     * and the repository is asked for item 0, which no record has.
     *
     * @param class-string $controllerClass
     */
    #[DataProvider('itemControllers')]
    public function testTheItemListOpensWithoutAnItem(
        string $controllerClass,
        string $method,
    ): void {
        $pager = new IndexPager();
        $pager->itemIds = false;
        $this->assertSame(1, $pager->pageShown($controllerClass, null, null));
        $this->assertSame([$method => [0]], $pager->itemQueries);
        $this->assertSame(2, $pager->pageShown($controllerClass, '2', null));
        $this->assertSame([$method => [0]], $pager->itemQueries);
    }

    /**
     * @param class-string $controllerClass
     */
    #[DataProvider('itemControllers')]
    public function testTheItemListAsksForTheItemTheQueryNames(
        string $controllerClass,
        string $method,
    ): void {
        $pager = new IndexPager();
        $pager->pageShown($controllerClass, null, null);
        $this->assertSame([$method => [1]], $pager->itemQueries);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function resetViews(): array
    {
        return [
            'invoice item' => [
                'invitemallowancecharge',
                'inv_item_id',
            ],
            'quote item' => [
                'quoteitemallowancecharge',
                'quote_item_id',
            ],
        ];
    }

    #[DataProvider('resetViews')]
    public function testTheResetLinkKeepsTheItem(
        string $folder,
        string $key,
    ): void {
        $view = file_get_contents(
            dirname(__DIR__, 3) . '/resources/views/invoice/'
            . $folder . '/index.php',
        );
        $this->assertIsString($view);
        $this->assertStringContainsString(
            "['" . $key . "' => $" . $key . '],',
            $view,
        );
    }}
