<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

use App\Invoice\Helpers\GoogleMapsLink;
use Yiisoft\Html\Html;
use Yiisoft\Translator\TranslatorInterface;

/**
 * Under Latitude and Longitude on the dwelling form: a link that opens Google
 * Maps on the house (or, once the position is known, on that position), and a
 * box that takes the coordinates Google Maps copies on a right-click and
 * splits them into the two fields (src/typescript/dwelling-maps-paste.ts).
 */
final class DwellingMapsPicker
{
    public const string LATITUDE_ID = 'dwelling_latitude';

    public const string LONGITUDE_ID = 'dwelling_longitude';

    public const string POSTCODE_ID = 'dwelling_postcode';

    /** The Location tab's icon on the settings page (tab_index.php). */
    public const string LOCATION_ICON = 'bi bi-geo-alt';

    public const string ICON_TOKEN = '{location_icon}';

    public const string PASTE_ID = 'dwelling_maps_paste';

    public const string STATUS_ID = 'dwelling_maps_status';

    private const string MAPS_HOME = 'https://www.google.com/maps';

    /**
     * Where the link goes: the saved position, else the saved postcode, else
     * Google Maps itself (the script swaps in the postcode as it is typed).
     */
    public static function linkUrl(
        ?float $latitude,
        ?float $longitude,
        ?string $postcode,
    ): string {
        if (null !== $latitude && null !== $longitude) {
            return GoogleMapsLink::search($latitude . ',' . $longitude);
        }
        $code = trim($postcode ?? '');

        return '' === $code ? self::MAPS_HOME : GoogleMapsLink::search($code);
    }

    /**
     * The words beside the box, with the settings page's Location tab icon
     * (the pin) where the message has {location_icon}: "Right click on
     * <pin>, then paste the coordinates here".
     */
    public static function labelHtml(TranslatorInterface $t): string
    {
        $text = $t->translate('dwelling.maps.paste');
        $attributes = ['class' => self::LOCATION_ICON, 'aria-hidden' => 'true'];
        $icon = Html::tag('i', '', $attributes)->render();
        $parts = array_map(Html::encode(...), explode(self::ICON_TOKEN, $text));

        return implode($icon, $parts);
    }

    /** The same words for a screen reader, which cannot see the icon. */
    private static function plainLabel(TranslatorInterface $t): string
    {
        $text = $t->translate('dwelling.maps.paste');

        return str_replace(self::ICON_TOKEN, $t->translate('location'), $text);
    }

    public static function html(DwellingForm $form, TranslatorInterface $t): string
    {
        $latitude = $form->getLatitude();
        $longitude = $form->getLongitude();
        $hasPosition = null !== $latitude && null !== $longitude;
        $url = self::linkUrl($latitude, $longitude, $form->getPostcode());
        $link = Html::a('🗺️ ' . $t->translate('dwelling.maps.open'), $url, [
            'class' => 'btn btn-outline-primary btn-sm',
            'target' => '_blank',
            'rel' => 'noopener noreferrer',
            'data-search-from' => self::POSTCODE_ID,
            'data-search-base' => GoogleMapsLink::SEARCH_URL,
            'data-empty-href' => self::MAPS_HOME,
            'data-has-coordinates' => $hasPosition ? '1' : '0',
        ])->encode(false)->render();
        $box = Html::input('text', '', '', [
            'id' => self::PASTE_ID,
            'class' => 'form-control',
            'autocomplete' => 'off',
            'placeholder' => '51.50001, -0.12000',
            'aria-label' => self::plainLabel($t),
            'data-maps-paste' => '1',
            'data-latitude-target' => self::LATITUDE_ID,
            'data-longitude-target' => self::LONGITUDE_ID,
            'data-status-target' => self::STATUS_ID,
            'data-msg-done' => $t->translate('dwelling.maps.paste.done'),
            'data-msg-bad' => $t->translate('dwelling.maps.paste.bad'),
        ])->render();
        $label = Html::label(self::labelHtml($t), self::PASTE_ID)
            ->encode(false)->addClass('form-label mb-1')->render();
        $hint = Html::div($t->translate('dwelling.maps.paste.hint'), [
            'class' => 'form-text',
        ])->render();
        $status = Html::div('', [
            'id' => self::STATUS_ID,
            'class' => 'small',
            'role' => 'status',
        ])->render();

        return Html::div(
            Html::div($link, ['class' => 'mb-2'])->encode(false)->render()
            . $label . $box . $hint . $status,
            ['class' => 'mt-2 mb-2'],
        )->encode(false)->render();
    }
}
