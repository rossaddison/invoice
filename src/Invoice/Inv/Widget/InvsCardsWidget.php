<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Widget;

use App\Infrastructure\Persistence\Inv\Inv;
use App\Invoice\Inv\HomeCareCardData;
use App\Invoice\Inv\HomeCareCards;
use App\Invoice\Inv\PullPointMapDownload;
use App\Invoice\Setting\SettingRepository;
use Stringable;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Html\Html;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Widget\Widget;
use Yiisoft\Yii\DataView\ListView\ListView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;
use Yiisoft\Yii\DataView\YiiRouter\UrlParameterProvider;

/**
 * The HomeCare card view of the invoice index: the same filtered invoices as the grid, one card per house, in run
 * order (see {@see HomeCareCards}). Only offered when HomeCare is on. The paginator it is given is already in card
 * order, so the pager here is the same slider pager and page size slider as the grid has (see InvsSliderPaging).
 *
 * The cards are laid out by yii-dataview's ListView. An invoice whose client has no dwelling gets a plain card
 * under a "No dwelling" heading, which comes once, before the first of them.
 */
final class InvsCardsWidget extends Widget
{
    public const string DOM_ID = 'InvsCardsView';

    /** @var OffsetPaginator<array-key, array<array-key, mixed>|object>|null */
    private ?OffsetPaginator $paginator = null;
    private ?HomeCareCards $cards = null;
    private ?SettingRepository $sR = null;
    private string|Stringable $csrf = '';
    private string $gridSummary = '';
    private bool $gpsEnabled = false;
    private ?PullPointMapDownload $pullPointMapDownload = null;

    public function __construct(
        private readonly CurrentRoute $currentRoute,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * @param OffsetPaginator<array-key, array<array-key, mixed>|object> $paginator
     */
    public function withPaginator(OffsetPaginator $paginator): static
    {
        $new = clone $this;
        $new->paginator = $paginator;
        return $new;
    }

    public function withSR(SettingRepository $sR): static
    {
        $new = clone $this;
        $new->sR = $sR;
        return $new;
    }

    public function withCards(HomeCareCards $cards): static
    {
        $new = clone $this;
        $new->cards = $cards;
        return $new;
    }

    public function withCsrf(string|Stringable $csrf): static
    {
        $new = clone $this;
        $new->csrf = $csrf;
        return $new;
    }

    public function withGridSummary(string $gridSummary): static
    {
        $new = clone $this;
        $new->gridSummary = $gridSummary;
        return $new;
    }

    /**
     * Whether a pull point card offers the GPS button: only to someone who may edit (the server refuses anyone else).
     */
    public function withGpsEnabled(bool $gpsEnabled): static
    {
        $new = clone $this;
        $new->gpsEnabled = $gpsEnabled;
        return $new;
    }

    /**
     * The toolbar's pull point map: a download button and how many pull points have and have not got GPS. Null (or
     * a list with no pull point at all) shows nothing.
     */
    public function withPullPointMapDownload(?PullPointMapDownload $download): static
    {
        $new = clone $this;
        $new->pullPointMapDownload = $download;
        return $new;
    }

    #[\Override]
    public function render(): string
    {
        if (null === $this->paginator || null === $this->cards) {
            return '';
        }
        $cards = $this->cards;
        $labels = HomeCareCardLabels::fromTranslator($this->translator);
        $gpsUrl = $this->urlGenerator->generate('dwelling/setGps');

        $htmxAttrs = [
            'hx-indicator'   => '#' . self::DOM_ID,
            'hx-target'      => '#' . self::DOM_ID,
            'hx-replace-url' => 'true',
            'hx-swap'        => 'outerHTML',
        ];
        $pagination = InvsSliderPaging::pagination(
            ['hx-boost' => 'true', ...$htmxAttrs],
            ['data-hx-target' => '#' . self::DOM_ID, 'data-hx-swap' => 'outerHTML'],
        );
        $listLimitUrl = null === $this->sR
            ? ''
            : InvsSliderPaging::staffListLimitUrl($this->sR, $this->urlGenerator, $this->currentRoute);

        // The card data is wanted twice per item (the heading check, then the card); each is built once.
        /** @var array<int, HomeCareCardData> $memo */
        $memo = [];
        $dataFor = static function (array|object $item) use ($cards, &$memo): HomeCareCardData {
            if (!$item instanceof Inv) {
                return new HomeCareCardData(0, '');
            }
            return $memo[spl_object_id($item)] ??= $cards->data($item);
        };
        // whether the card before this one had a dwelling, so the "No dwelling" heading comes once
        $previousHadDwelling = true;

        return ListView::widget()
            ->containerAttributes(['id' => self::DOM_ID, 'class' => 'position-relative'])
            ->dataReader($this->paginator)
            ->urlCreator(new UrlCreator($this->urlGenerator))
            ->urlParameterProvider(new UrlParameterProvider($this->currentRoute))
            ->paginationWidget($pagination)
            ->pageSizeConstraint(InvsSliderPaging::sizes($this->paginator->getPageSize()))
            ->pageSizeWidget(InvsSliderPaging::pageSize($listLimitUrl))
            ->pageSizeTemplate(InvsSliderPaging::PAGE_SIZE_TEMPLATE)
            ->layout(InvsSliderPaging::layout())
            ->accessibility(true)
            ->listTag('div')
            ->listAttributes(['class' => 'row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3'])
            ->itemTag('div')
            ->itemAttributes(['class' => 'col'])
            ->beforeItem(
                // ListView calls this with the item and then the context (its own docblock says only the context)
                static function (array|object $item) use ($dataFor, $labels, &$previousHadDwelling): string {
                    $card = $dataFor($item);
                    $heading = !$card->hasDwelling() && $previousHadDwelling
                        ? HomeCareCardHtml::noDwellingHeading($labels)
                        : '';
                    $previousHadDwelling = $card->hasDwelling();
                    return $heading;
                }
            )
            ->itemView(
                fn (array|object $item): string => $item instanceof Inv ? HomeCareCardHtml::card(
                    $dataFor($item),
                    $labels,
                    $this->urlGenerator->generate('inv/view', ['id' => $item->reqId()]),
                    $gpsUrl,
                    $this->csrf,
                    $this->gpsEnabled,
                ) : ''
            )
            ->toolbar($this->pullPointMapToolbar())
            ->summaryAttributes(['class' => 'mt-3 me-3 summary d-flex justify-content-between align-items-center'])
            ->summaryTemplate('<div class="d-flex align-items-center">' . $this->gridSummary . '</div>')
            ->noResultsText($this->translator->translate('no.records'))
            ->render();
    }

    private function pullPointMapToolbar(): string
    {
        $download = $this->pullPointMapDownload;
        if (null === $download || (0 === $download->withGps && 0 === $download->withoutGps)) {
            return '';
        }
        $counts = 0 === $download->withGps
            ? $this->translator->translate('homecare.pullpointmap.none')
            : sprintf(
                $this->translator->translate('homecare.pullpointmap.counts'),
                $download->withGps,
                $download->withoutGps,
            );
        $button = 0 === $download->withGps ? '' : Html::a(
            '🗺 ' . Html::encode($this->translator->translate('homecare.pullpointmap.button')),
            $download->url,
            ['class' => 'btn btn-outline-primary btn-sm', 'hx-boost' => 'false']
        )->encode(false)->render();
        return Html::div(
            $button . Html::span($counts, ['class' => 'small text-secondary'])->render(),
            ['class' => 'd-flex flex-wrap align-items-center gap-2 mb-2']
        )->encode(false)->render();
    }
}
