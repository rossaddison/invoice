<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Widget;

use App\Invoice\Helpers\GoogleMapsLink;
use App\Invoice\Inv\HomeCareCardData;
use Stringable;
use Yiisoft\Html\Html;

/**
 * One HomeCare card on the invoice index: the dwelling's post code, street, house number and, when the house is
 * a pull point, a badge and a GPS button. Every card with a dwelling also has a map link; the whole card opens
 * the invoice. A card for an invoice whose client has no dwelling shows only its invoice number.
 *
 * Only someone who may edit gets the GPS button (the server refuses anyone else).
 *
 * The GPS button carries what src/typescript/dwelling-gps.ts needs as data attributes: where to post, the
 * dwelling, the CSRF token, whether coordinates already exist (it then asks before replacing them) and the
 * wording of that question.
 */
final class HomeCareCardHtml
{
    public static function card(
        HomeCareCardData $card,
        HomeCareCardLabels $labels,
        string $invoiceUrl,
        string $gpsUrl,
        string|Stringable $csrf,
        bool $gpsEnabled = true,
    ): string {
        return $card->hasDwelling()
            ? self::dwellingCard($card, $labels, $invoiceUrl, $gpsUrl, $csrf, $gpsEnabled)
            : self::noDwellingCard($card, $invoiceUrl, $labels);
    }

    /** The heading above the first card of the invoices that have no dwelling. */
    public static function noDwellingHeading(HomeCareCardLabels $labels): string
    {
        return Html::div(
            Html::tag('h2', Html::encode($labels->noDwelling), ['class' => 'h6 text-secondary mb-0 mt-3']),
            ['class' => 'col-12']
        )->encode(false)->render();
    }

    private static function dwellingCard(
        HomeCareCardData $card,
        HomeCareCardLabels $labels,
        string $invoiceUrl,
        string $gpsUrl,
        string|Stringable $csrf,
        bool $gpsEnabled,
    ): string {
        $badge = $card->pullPoint
            ? Html::span('📍 ' . Html::encode($labels->pullPoint), ['class' => 'badge text-bg-warning mb-2'])
                ->encode(false)->render()
            : '';
        $fields = Html::tag('dl', self::field($labels->postcode, $card->postcode, $labels->notSet)
            . self::field($labels->street, $card->street, $labels->notSet)
            . self::field($labels->houseNumber, $card->houseNumber, $labels->notSet), ['class' => 'row mb-0'])
            ->encode(false)->render();
        $open = Html::a(
            Html::encode($labels->viewInvoice . ' ' . $card->invNumber),
            $invoiceUrl,
            ['class' => 'stretched-link text-decoration-none small text-secondary']
        )->encode(false)->render();
        $body = Html::div($badge . $fields . $open, ['class' => 'card-body'])->encode(false)->render();

        $map = $card->destination === '' ? '' : Html::a(
            '🧭 ' . Html::encode($labels->map),
            GoogleMapsLink::directionsTo($card->destination),
            ['class' => 'btn btn-outline-primary btn-sm', 'target' => '_blank', 'rel' => 'noopener noreferrer']
        )->encode(false)->render();
        $gps = $card->pullPoint && $gpsEnabled ? self::gpsButton($card, $labels, $gpsUrl, $csrf) : '';
        $footer = Html::div($map . $gps, ['class' => 'card-footer position-relative d-flex flex-wrap gap-2 align-items-center'])
            ->encode(false)->render();

        return Html::div($body . $footer, [
            'class' => 'card h-100 homecare-card' . ($card->pullPoint ? ' border-warning' : ''),
        ])->encode(false)->render();
    }

    private static function noDwellingCard(HomeCareCardData $card, string $invoiceUrl, HomeCareCardLabels $labels): string
    {
        $open = Html::a(
            Html::encode($labels->viewInvoice . ' ' . $card->invNumber),
            $invoiceUrl,
            ['class' => 'stretched-link text-decoration-none']
        )->encode(false)->render();
        return Html::div(
            Html::div($open, ['class' => 'card-body'])->encode(false)->render(),
            ['class' => 'card h-100 homecare-card border-secondary']
        )->encode(false)->render();
    }

    /** An empty value shows the "not set" text in red, as the grid does, so missing data is not mistaken for a fault. */
    private static function field(string $label, string $value, string $notSet): string
    {
        $missing = trim($value) === '';
        return Html::tag('dt', Html::encode($label), ['class' => 'col-5 text-secondary fw-normal small'])
                ->encode(false)->render()
            . Html::tag('dd', Html::encode($missing ? $notSet : $value), [
                'class' => 'col-7 mb-1 ' . ($missing ? 'text-danger' : 'fw-semibold'),
            ])->encode(false)->render();
    }

    private static function gpsButton(
        HomeCareCardData $card,
        HomeCareCardLabels $labels,
        string $gpsUrl,
        string|Stringable $csrf,
    ): string {
        $id = $card->dwellingId;
        if (null === $id) {
            return '';
        }
        return self::gpsControl($id, $card->hasGps, $labels, $gpsUrl, $csrf);
    }

    /**
     * The GPS button and its status line for one dwelling; used by the card
     * and by the pull point column of the dwelling list.
     */
    public static function gpsControl(
        int $dwellingId,
        bool $hasGps,
        HomeCareCardLabels $labels,
        string $gpsUrl,
        string|Stringable $csrf,
    ): string {
        $label = $hasGps ? $labels->refreshGps : $labels->setGps;
        $button = Html::tag('button', ($hasGps ? '🔄 ' : '📡 ') . Html::encode($label), [
            'type' => 'button',
            'class' => 'btn btn-outline-secondary btn-sm',
            'data-dwelling-gps' => '1',
            'data-gps-url' => $gpsUrl,
            'data-dwelling-id' => (string) $dwellingId,
            'data-csrf' => (string) $csrf,
            'data-has-gps' => $hasGps ? '1' : '0',
            'data-label-set' => $labels->setGps,
            'data-label-refresh' => $labels->refreshGps,
            'data-confirm' => $labels->confirmReplaceGps,
            'data-msg-reading' => $labels->gpsReading,
            'data-msg-denied' => $labels->gpsDenied,
            'data-msg-unavailable' => $labels->gpsUnavailable,
            'data-msg-unsupported' => $labels->gpsUnsupported,
            'data-msg-network' => $labels->gpsNetwork,
        ])->encode(false)->render();
        $status = Html::span('', ['class' => 'small text-secondary', 'role' => 'status', 'data-gps-status' => '1'])
            ->render();
        return $button . $status;
    }
}
