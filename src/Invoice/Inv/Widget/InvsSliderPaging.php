<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Widget;

use App\Invoice\Setting\SettingRepository;
use App\Widget\DataView\PageSize\SliderPageSize;
use App\Widget\DataView\Pagination\SliderPagination;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;

/**
 * The page slider and the page size slider that the two invoice lists, inv/index and inv/guest, share: which sizes the
 * slider offers, how the two widgets are set up for this app (no inline JavaScript, the saved list limit), and where in
 * the grid they go. The behaviour itself is in the widgets in App\Widget\DataView and in
 * src/typescript/slider-paginator.ts.
 */
final class InvsSliderPaging
{
    /**
     * The sizes the slider steps over. There is no "all": a long invoice list on a phone is the thing the paginator is
     * there to prevent.
     *
     * @var list<positive-int>
     */
    public const array SIZES = [1, 3, 5, 25, 50, 100, 250];

    /** Where the chosen size goes in a list limit URL template; the TypeScript replaces it. */
    public const string SIZE_PLACEHOLDER = '__SIZE__';

    /** The page size part of the layout is the button alone: the label "Results per page" has no room on a phone, and the button says it. */
    public const string PAGE_SIZE_TEMPLATE = '{widget}';

    /** The id of the panel the page size button opens; one list per page, so one is enough. */
    public const string POPOVER_ID = 'invs-page-size-popover';

    /** The class of the box that holds the page slider and the page size slider; the stylesheet lays it out. */
    public const string CONTAINER_CLASS = 'invs-paging';

    /**
     * The sizes to offer: the standard ones, plus the size in effect when it is not one of them. GridView falls back to
     * the first size in the list when the paginator's own size is not in it, which would show page size 1 to a user whose
     * saved limit is, say, 10.
     *
     * @return list<positive-int>
     */
    public static function sizes(int $current): array
    {
        $sizes = self::SIZES;
        if ($current > 0) {
            $sizes[] = $current;
        }
        $sizes = array_values(array_unique($sizes));
        sort($sizes);

        return $sizes;
    }

    /**
     * @param array<string, mixed> $linkAttributes for the previous and next links, e.g. the htmx attributes
     * @param array<string, mixed> $sliderAttributes for the range input, e.g. the element htmx should swap
     */
    public static function pagination(array $linkAttributes = [], array $sliderAttributes = []): SliderPagination
    {
        return SliderPagination::widget()
            // script-src is 'self': the delegated handlers in slider-paginator.ts do the work, not inline attributes
            ->useInlineJs(false)
            ->containerAttributes(['class' => 'invs-pager'])
            ->sliderAttributes(['class' => 'invs-pager-slider', ...$sliderAttributes])
            ->outputAttributes(['class' => 'invs-pager-output'])
            ->linkAttributes(['class' => 'btn btn-outline-secondary btn-sm', ...$linkAttributes])
            ->disabledLinkAttributes(['class' => 'btn btn-outline-secondary btn-sm disabled']);
    }

    /**
     * @param string $listLimitUrlTemplate the URL that saves the size, with {@see SIZE_PLACEHOLDER} where the size goes;
     * an empty string leaves the size as a query parameter
     */
    public static function pageSize(string $listLimitUrlTemplate): SliderPageSize
    {
        $widget = SliderPageSize::widget()
            ->useInlineJs(false)
            // a button with the size in effect opens the slider in a panel next to it, so the strip stays short on a phone
            ->popover(true, self::POPOVER_ID)
            ->containerAttributes(['class' => 'invs-page-size'])
            ->toggleAttributes(['class' => 'invs-page-size-toggle btn btn-outline-secondary btn-sm'])
            ->popoverAttributes(['class' => 'invs-page-size-popout'])
            ->attributes(['class' => 'invs-page-size-slider'])
            ->outputAttributes(['class' => 'invs-page-size-output']);

        return $listLimitUrlTemplate === ''
            ? $widget
            : $widget->addAttributes(['data-listlimit-url' => $listLimitUrlTemplate]);
    }

    /**
     * The grid's layout with the pager and the page size slider together in one box.
     */
    public static function layout(): string
    {
        return "{header}\n{toolbar}\n{items}\n{summary}\n"
            . '<div class="' . self::CONTAINER_CLASS . "\">\n{pager}\n{pageSize}\n</div>";
    }

    /**
     * The URL, for the staff list, that saves the size as the list limit setting and returns to the list.
     * An empty string when the setting row does not exist.
     */
    public static function staffListLimitUrl(
        SettingRepository $settings,
        UrlGeneratorInterface $urlGenerator,
        CurrentRoute $currentRoute,
    ): string {
        $setting = $settings->withKey('default_list_limit');
        if ($setting === null) {
            return '';
        }

        return $urlGenerator->generate('setting/listlimit', [
            '_language' => $currentRoute->getArgument('_language'),
            'setting_id' => $setting->reqSettingId(),
            'limit' => self::SIZE_PLACEHOLDER,
            'origin' => 'inv',
        ]);
    }

    /**
     * The URL, for the guest list, that saves the size on the signed-in user's own row and returns to the list.
     */
    public static function guestListLimitUrl(UrlGeneratorInterface $urlGenerator, int $userInvId): string
    {
        return $urlGenerator->generate('userinv/guestlimit', [
            'userinv_id' => $userInvId,
            'limit' => self::SIZE_PLACEHOLDER,
            'origin' => 'inv',
        ]);
    }
}
