<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Infrastructure\Persistence\Inv\Inv;
use App\Invoice\Inv\HomeCareCardData;
use App\Invoice\Inv\HomeCareCards;
use App\Invoice\Inv\PullPointMapDownload;
use App\Invoice\Inv\Widget\InvsCardsWidget;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Reader\Iterable\IterableDataReader;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Widget\WidgetFactory;

/**
 * Renders the whole card list through yii-dataview's ListView, so a wrong callback signature or a missing
 * option fails here and not on the live invoice index.
 */
#[Test]
final class InvsCardsWidgetTest
{
    private function house(int $id, bool $pullPoint = false, bool $hasGps = false): HomeCareCardData
    {
        return new HomeCareCardData(
            $id,
            'INV-' . $id,
            100 + $id,
            'Elm Street',
            (string) $id,
            'ZZ11AA',
            $pullPoint,
            $hasGps,
            '1 Elm Street, ZZ11AA',
        );
    }

    private function noDwelling(int $id): HomeCareCardData
    {
        return new HomeCareCardData($id, 'INV-' . $id);
    }

    /**
     * @param list<HomeCareCardData> $cards in display order; the invoice ids are 1..n
     * @param positive-int $pageSize
     * @param positive-int $page
     */
    private function html(array $cards, int $pageSize = 10, int $page = 1, string $summary = 'Summary', bool $gpsEnabled = true): string
    {
        /** @var UrlGeneratorInterface&m\MockInterface $urls */
        $urls = m::mock(UrlGeneratorInterface::class);
        $urls->shouldReceive('generate')->andReturnUsing(
            /** @param array<array-key, int|string> $args */
            static fn (string $name, array $args = []): string => '/' . $name . ($args === [] ? '' : '/' . implode('/', $args)),
        );
        $urls->shouldReceive('generateFromCurrent')->andReturnUsing(
            static fn (array $args = [], array $query = []): string => '/inv/index?' . http_build_query($query),
        );
        /** @var TranslatorInterface&m\MockInterface $translator */
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $key): string => $key);
        WidgetFactory::initialize(new Container(ContainerConfig::create()->withDefinitions([
            UrlGeneratorInterface::class => $urls,
            TranslatorInterface::class => $translator,
            CurrentRoute::class => new CurrentRoute(),
        ])));

        $invs = [];
        $dataById = [];
        foreach ($cards as $i => $card) {
            $inv = new Inv();
            $inv->setId($i + 1);
            $invs[] = $inv;
            $dataById[$i + 1] = $card;
        }
        /** @var HomeCareCards&m\MockInterface $homeCareCards */
        $homeCareCards = m::mock(HomeCareCards::class);
        $homeCareCards->shouldReceive('data')->andReturnUsing(
            static fn (Inv $inv): HomeCareCardData => $dataById[$inv->reqId()],
        );

        /** @var OffsetPaginator<array-key, array<array-key, mixed>|object> $paginator */
        $paginator = (new OffsetPaginator(new IterableDataReader($invs)))
            ->withPageSize($pageSize)
            ->withCurrentPage($page);

        return InvsCardsWidget::widget()
            ->withPaginator($paginator)
            ->withCards($homeCareCards)
            ->withCsrf('tok')
            ->withGridSummary($summary)
            ->withGpsEnabled($gpsEnabled)
            ->render();
    }

    public function itRendersOneCardPerInvoiceInsideTheSwappableContainer(): void
    {
        $html = $this->html([$this->house(1), $this->house(2, true)]);

        Assert::same(substr_count($html, 'homecare-card'), 2);
        Assert::true(str_contains($html, 'id="InvsCardsView"'));
        Assert::true(str_contains($html, 'row-cols-md-2'));
        Assert::true(str_contains($html, 'Summary'));
    }

    public function theCardsKeepTheOrderTheyWereGivenInAndLinkToTheirInvoices(): void
    {
        $html = $this->html([$this->house(1), $this->house(2), $this->house(3)]);

        $first = strpos($html, 'INV-1');
        $second = strpos($html, 'INV-2');
        $third = strpos($html, 'INV-3');
        Assert::true($first !== false && $second !== false && $third !== false);
        Assert::true($first < $second && $second < $third);
        Assert::true(str_contains($html, 'href="/inv/view/2"'));
    }

    public function onlyAPullPointCardGetsAGpsButton(): void
    {
        $html = $this->html([$this->house(1), $this->house(2, true), $this->house(3, true, true)]);

        Assert::same(substr_count($html, 'data-dwelling-gps'), 2);
        Assert::true(str_contains($html, 'data-gps-url="/dwelling/setGps"'));
        Assert::true(str_contains($html, 'data-csrf="tok"'));
    }

    public function noCardGetsAGpsButtonForSomeoneWhoMayNotEdit(): void
    {
        $html = $this->html([$this->house(1, true), $this->house(2, true, true)], 10, 1, 'Summary', false);

        Assert::same(substr_count($html, 'homecare-card'), 2);
        Assert::false(str_contains($html, 'data-dwelling-gps'));
        Assert::true(str_contains($html, 'dwelling.pull.point'));
    }

    public function theNoDwellingHeadingComesOnceBeforeTheFirstInvoiceWithNoDwelling(): void
    {
        $html = $this->html([$this->house(1), $this->noDwelling(2), $this->noDwelling(3)]);

        Assert::same(substr_count($html, 'homecare.card.no.dwelling'), 1);
        $heading = strpos($html, 'homecare.card.no.dwelling');
        Assert::true($heading !== false);
        Assert::true(strpos($html, 'INV-1') < $heading);
        Assert::true($heading < strpos($html, 'INV-2'));
        Assert::true(strpos($html, 'INV-2') < strpos($html, 'INV-3'));
    }

    public function thereIsNoHeadingWhenEveryInvoiceHasADwelling(): void
    {
        $html = $this->html([$this->house(1), $this->house(2)]);

        Assert::false(str_contains($html, 'homecare.card.no.dwelling'));
    }

    public function aPageThatStartsWithNoDwellingInvoicesStillGetsTheHeading(): void
    {
        // page 2 of 2: the two houses are on page 1, only the no-dwelling invoices are left
        $html = $this->html([$this->house(1), $this->house(2), $this->noDwelling(3), $this->noDwelling(4)], 2, 2);

        Assert::same(substr_count($html, 'homecare.card.no.dwelling'), 1);
        Assert::false(str_contains($html, 'INV-1'));
        Assert::true(str_contains($html, 'INV-3'));
    }

    public function itOnlyShowsTheCurrentPageAndOffersTheNext(): void
    {
        $html = $this->html([$this->house(1), $this->house(2), $this->house(3)], 2, 1);

        Assert::true(str_contains($html, 'INV-1'));
        Assert::true(str_contains($html, 'INV-2'));
        Assert::false(str_contains($html, 'INV-3'));
        Assert::true(str_contains($html, 'hx-boost'));
    }

    public function itShowsTheNoRecordsTextWhenThereAreNoInvoices(): void
    {
        $html = $this->html([]);

        Assert::true(str_contains($html, 'no.records'));
        Assert::false(str_contains($html, 'homecare-card'));
    }

    public function itRendersNothingWithoutAPaginatorOrCards(): void
    {
        WidgetFactory::initialize(new Container(ContainerConfig::create()->withDefinitions([
            UrlGeneratorInterface::class => m::mock(UrlGeneratorInterface::class),
            TranslatorInterface::class => m::mock(TranslatorInterface::class),
            CurrentRoute::class => new CurrentRoute(),
        ])));

        Assert::same(InvsCardsWidget::widget()->render(), '');
    }

    private function htmlWithDownload(?PullPointMapDownload $download): string
    {
        /** @var UrlGeneratorInterface&m\MockInterface $urls */
        $urls = m::mock(UrlGeneratorInterface::class);
        $urls->shouldReceive('generate')->andReturn('/x');
        $urls->shouldReceive('generateFromCurrent')->andReturn('/inv/index');
        /** @var TranslatorInterface&m\MockInterface $translator */
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $key): string => match ($key) {
            'homecare.pullpointmap.counts' => '%d with GPS, %d without',
            default => $key,
        });
        WidgetFactory::initialize(new Container(ContainerConfig::create()->withDefinitions([
            UrlGeneratorInterface::class => $urls,
            TranslatorInterface::class => $translator,
            CurrentRoute::class => new CurrentRoute(),
        ])));
        /** @var HomeCareCards&m\MockInterface $homeCareCards */
        $homeCareCards = m::mock(HomeCareCards::class);
        $homeCareCards->shouldReceive('data')->andReturn($this->house(1, true));
        $inv = new Inv();
        $inv->setId(1);

        /** @var OffsetPaginator<array-key, array<array-key, mixed>|object> $paginator */
        $paginator = (new OffsetPaginator(new IterableDataReader([$inv])))->withPageSize(10)->withCurrentPage(1);

        return InvsCardsWidget::widget()
            ->withPaginator($paginator)
            ->withCards($homeCareCards)
            ->withPullPointMapDownload($download)
            ->render();
    }

    public function theToolbarOffersTheMapDownloadWithItsCounts(): void
    {
        $html = $this->htmlWithDownload(new PullPointMapDownload('/inv/pullpointmap?filterClient=7', 8, 2));

        Assert::true(str_contains($html, 'href="/inv/pullpointmap?filterClient=7"'));
        Assert::true(str_contains($html, 'homecare.pullpointmap.button'));
        Assert::true(str_contains($html, '8 with GPS, 2 without'));
        Assert::true(str_contains($html, 'hx-boost="false"'));
    }

    public function withNoGpsYetTheToolbarSaysSoAndOffersNoDownload(): void
    {
        $html = $this->htmlWithDownload(new PullPointMapDownload('/inv/pullpointmap', 0, 4));

        Assert::true(str_contains($html, 'homecare.pullpointmap.none'));
        Assert::false(str_contains($html, '/inv/pullpointmap'));
    }

    public function withNoPullPointsAtAllTheToolbarShowsNothing(): void
    {
        $html = $this->htmlWithDownload(new PullPointMapDownload('/inv/pullpointmap', 0, 0));

        Assert::false(str_contains($html, 'homecare.pullpointmap'));
    }

    public function withoutADownloadTheToolbarShowsNothing(): void
    {
        $html = $this->htmlWithDownload(null);

        Assert::false(str_contains($html, 'homecare.pullpointmap'));
    }
}
