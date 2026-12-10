<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Infrastructure\Persistence\Setting\Setting;
use App\Invoice\Inv\Widget\InvsSliderPaging;
use App\Invoice\Setting\SettingRepository;
use App\Widget\DataView\PageSize\SliderPageSize;
use App\Widget\DataView\Pagination\SliderPagination;
use ReflectionClass;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Reader\Iterable\IterableDataReader;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Yii\DataView\PageSize\PageSizeContext;
use Yiisoft\Yii\DataView\Pagination\PaginationContext;

/**
 * What inv/index and inv/guest share about their page slider and page size slider: the sizes on offer (1, 3, 5, 25, 50,
 * 100, 250, and no "all"), the widgets set up without inline JavaScript, and the URLs that save the chosen size.
 */
#[Test]
final class InvsSliderPagingTest
{
    public function theStandardSizesAreOffered(): void
    {
        Assert::same(InvsSliderPaging::sizes(25), [1, 3, 5, 25, 50, 100, 250]);
    }

    public function thereIsNoAllSize(): void
    {
        foreach (InvsSliderPaging::sizes(25) as $size) {
            Assert::true($size > 0 && $size <= 250);
        }
    }

    public function aSavedSizeThatIsNotAStandardOneIsAddedInOrder(): void
    {
        // the default list limit is 10; GridView would otherwise fall back to the first size in the list, 1
        Assert::same(InvsSliderPaging::sizes(10), [1, 3, 5, 10, 25, 50, 100, 250]);
        Assert::same(InvsSliderPaging::sizes(1000), [1, 3, 5, 25, 50, 100, 250, 1000]);
    }

    public function aSizeThatIsNotPositiveIsNotAdded(): void
    {
        Assert::same(InvsSliderPaging::sizes(0), InvsSliderPaging::SIZES);
        Assert::same(InvsSliderPaging::sizes(-4), InvsSliderPaging::SIZES);
    }

    public function theLayoutPutsThePagerAndThePageSizeTogetherAfterTheSummary(): void
    {
        $layout = InvsSliderPaging::layout();

        Assert::true(str_contains($layout, '{items}'));
        Assert::true(str_contains($layout, '{summary}'));
        Assert::true(preg_match(
            '/\{summary\}\n<div class="' . InvsSliderPaging::CONTAINER_CLASS . '">\n\{pager\}\n\{pageSize\}\n<\/div>$/',
            $layout,
        ) === 1);
    }

    public function thePaginationIsSetUpForTheDelegatedHandlers(): void
    {
        $rows = array_map(static fn (int $i): array => ['id' => $i], range(1, 55));
        /** @var OffsetPaginator<array-key, array<array-key, mixed>|object> $paginator */
        $paginator = (new OffsetPaginator(new IterableDataReader($rows)))->withPageSize(10)->withCurrentPage(2);

        $html = InvsSliderPaging::pagination(['hx-boost' => 'true'], ['data-hx-target' => '#grid'])
            ->paginator($paginator)
            ->context(new PaginationContext('/i?page=' . PaginationContext::URL_PLACEHOLDER, '/i?page=' . PaginationContext::URL_PLACEHOLDER, '/i'))
            ->render();

        Assert::true(str_contains($html, SliderPagination::DELEGATED_MARKER));
        Assert::false(str_contains($html, 'onchange='));
        Assert::true(str_contains($html, 'data-hx-target="#grid"'));
        // the htmx attributes are on the links, so a link click swaps the grid just as before
        Assert::true(str_contains($html, 'hx-boost="true"'));
    }

    public function thePageSizeSliderIsSetUpForTheDelegatedHandlersAndCarriesTheSavedPreferenceUrl(): void
    {
        $html = $this->renderPageSize('/setting/listlimit/7/__SIZE__/inv');

        Assert::true(str_contains($html, SliderPageSize::DELEGATED_MARKER));
        Assert::false(str_contains($html, 'onchange='));
        Assert::true(str_contains($html, 'data-listlimit-url="/setting/listlimit/7/__SIZE__/inv"'));
    }

    public function thePageSizeSliderIsInAPanelOpenedByAButton(): void
    {
        $html = $this->renderPageSize('');

        Assert::true(str_contains($html, 'popovertarget="' . InvsSliderPaging::POPOVER_ID . '"'));
        Assert::true(str_contains($html, 'id="' . InvsSliderPaging::POPOVER_ID . '" popover'));
    }

    public function withoutASavedPreferenceUrlThePageSizeSliderHasNone(): void
    {
        Assert::false(str_contains($this->renderPageSize(''), 'data-listlimit-url'));
    }

    public function theStaffUrlSavesTheListLimitSetting(): void
    {
        $setting = TypedMock::of(Setting::class);
        $setting->shouldReceive('reqSettingId')->andReturn(7);
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('withKey')->once()->with('default_list_limit')->andReturn($setting);
        $route = TypedMock::of(CurrentRoute::class);
        $route->shouldReceive('getArgument')->with('_language')->andReturn('en');
        $generator = TypedMock::of(UrlGeneratorInterface::class);
        $generator->shouldReceive('generate')
            ->once()
            ->with('setting/listlimit', ['_language' => 'en', 'setting_id' => 7, 'limit' => '__SIZE__', 'origin' => 'inv'])
            ->andReturn('/en/setting/listlimit/7/__SIZE__/inv');

        Assert::same(
            InvsSliderPaging::staffListLimitUrl($settings, $generator, $route),
            '/en/setting/listlimit/7/__SIZE__/inv',
        );
    }

    public function theStaffUrlIsEmptyWhenThereIsNoListLimitSettingRow(): void
    {
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('withKey')->with('default_list_limit')->andReturn(null);
        $generator = TypedMock::of(UrlGeneratorInterface::class);
        $generator->shouldReceive('generate')->never();

        Assert::same(
            InvsSliderPaging::staffListLimitUrl($settings, $generator, TypedMock::of(CurrentRoute::class)),
            '',
        );
    }

    public function theGuestUrlSavesTheSizeOnTheUsersOwnRow(): void
    {
        $generator = TypedMock::of(UrlGeneratorInterface::class);
        $generator->shouldReceive('generate')
            ->once()
            ->with('userinv/guestlimit', ['userinv_id' => 12, 'limit' => '__SIZE__', 'origin' => 'inv'])
            ->andReturn('/userinv/guestlimit/12/__SIZE__/inv');

        Assert::same(InvsSliderPaging::guestListLimitUrl($generator, 12), '/userinv/guestlimit/12/__SIZE__/inv');
    }

    private function renderPageSize(string $listLimitUrlTemplate): string
    {
        // the constructor is internal to yiisoft/yii-dataview; the list view builds the context
        $context = (new ReflectionClass(PageSizeContext::class))->newInstance(
            25,
            25,
            InvsSliderPaging::sizes(25),
            '/inv/index?pagesize=' . PageSizeContext::URL_PLACEHOLDER,
            '/inv/index',
        );

        return InvsSliderPaging::pageSize($listLimitUrlTemplate)->withContext($context)->render();
    }
}
