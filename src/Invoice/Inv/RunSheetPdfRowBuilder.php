<?php

declare(strict_types=1);

namespace App\Invoice\Inv;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\Family\Family;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Invoice\Dwelling\DwellingRepository as DwR;
use App\Invoice\Enum\AllocationSide;
use App\Invoice\Enum\AllocationStatus;
use App\Invoice\Helpers\GoogleMapsLink;
use App\Invoice\Helpers\RunRouteLegs;
use App\Invoice\InvWorkerAllocation\AllocationSidesSummary;
use App\Invoice\Family\FamilyRepository as FR;

/**
 * Pure row-building/sorting logic for Trait\RunSheetPdf, extracted into its
 * own stateless class so it's directly unit-testable without the HTTP/PDF
 * plumbing (Request, WebViewRenderer, MpdfHelper, ...) that trait also
 * needs -- see that trait's own docblock for the full address-source
 * reasoning (Inv -> Client -> Dwelling -> Family, not the
 * InvItem -> Product -> Family chain) and why non-dwelling rows fall back
 * to Client::getClientAddress1()/getClientAddress2().
 */
final class RunSheetPdfRowBuilder
{
    /**
     * @return list<RunSheetPdfRow>
     */
    public function build(iterable $invs, DwR $dwR, FR $fR): array
    {
        $rows = [];
        /** @var Inv $inv */
        foreach ($invs as $inv) {
            $rows[] = $this->buildRow($inv, $dwR, $fR);
        }
        usort($rows, [$this, 'compareRows']);
        // houses go under their pull points (a no-op for a run with none)
        return (new PullPointGrouper())->group($rows);
    }

    /**
     * Adds each row's per-side allocations ("Front: Dave Smith; Back: Sam Jones") so the printed
     * run sheet says which side is whose; a row whose house has no allocation keeps ''.
     *
     * @param list<RunSheetPdfRow> $rows
     * @param callable(AllocationSide): string $sideLabel
     * @param callable(AllocationStatus): string $statusLabel
     * @return list<RunSheetPdfRow>
     */
    public function withSides(array $rows, AllocationSidesSummary $sides, callable $sideLabel, callable $statusLabel): array
    {
        $workerNames = $sides->workerNames();
        return array_map(
            static fn (RunSheetPdfRow $row): RunSheetPdfRow => $row->withSides(
                $sides->describe($row->invId, $workerNames, $sideLabel, $statusLabel)
            ),
            $rows
        );
    }

    /**
     * Strips client names, phones and amounts from the rows (see {@see RunSheetPdfRow::withoutClientDetails()}),
     * for a run sheet a field worker or the lead prints.
     *
     * @param list<RunSheetPdfRow> $rows
     * @return list<RunSheetPdfRow>
     */
    public function withoutClientDetails(array $rows): array
    {
        return array_map(static fn (RunSheetPdfRow $row): RunSheetPdfRow => $row->withoutClientDetails(), $rows);
    }

    /**
     * The sheet's streets as Google Maps route legs for the phone: each street once, in the sheet's order, nine to a leg,
     * the first leg starting at the run's starting postcode when there is one.
     *
     * @param list<RunSheetPdfRow> $rows
     *
     * @return list<array{url: string, first: int, last: int}>
     */
    public function routeLegs(array $rows, ?string $startPostcode = null): array
    {
        $stops = [];
        foreach ($rows as $row) {
            if ('' !== $row->routeStop && !in_array($row->routeStop, $stops, true)) {
                $stops[] = $row->routeStop;
            }
        }
        return RunRouteLegs::legs($stops, $startPostcode);
    }

    public function compareRows(RunSheetPdfRow $a, RunSheetPdfRow $b): int
    {
        if ($a->streetSortOrder !== null && $b->streetSortOrder !== null) {
            return $a->streetSortOrder <=> $b->streetSortOrder;
        }
        // Dwelling-backed rows (a real street_sort_order) always sort
        // before rows with none (non-HomeCare clients, or a dwelling
        // whose street was never manually ordered).
        return match (true) {
            $a->streetSortOrder !== null => -1,
            $b->streetSortOrder !== null => 1,
            default                      => $a->clientName <=> $b->clientName,
        };
    }

    public function buildRow(Inv $inv, DwR $dwR, FR $fR): RunSheetPdfRow
    {
        $client = $inv->getClient();
        $dwellingId = $inv->getClientDwellingId();
        $dwelling = $dwellingId !== null
            ? $dwR->repoDwellingQuery($dwellingId)
            : null;

        return $dwelling !== null
            ? $this->buildDwellingRow($inv, $client, $dwelling, $fR)
            : $this->buildFallbackRow($inv, $client);
    }

    public function buildDwellingRow(
        Inv $inv,
        ?Client $client,
        Dwelling $dwelling,
        FR $fR,
    ): RunSheetPdfRow {
        $familyId = $dwelling->getFamilyId();
        $family   = $familyId !== null ? $fR->repoFamilyquery($familyId) : null;
        return $this->buildDwellingRowWithFamily($inv, $client, $dwelling, $family);
    }

    /**
     * Split out from buildDwellingRow() purely so a test can supply a
     * Family directly (a plain constructor, unlike FR, which needs a
     * database-backed Select) -- FamilyRepository::repoFamilyquery() is
     * a thin id-to-entity lookup with nothing of its own worth exercising
     * here.
     */
    public function buildDwellingRowWithFamily(
        Inv $inv,
        ?Client $client,
        Dwelling $dwelling,
        ?Family $family,
    ): RunSheetPdfRow {
        $streetName = $family?->getFamilyName() ?? '';
        $addressLine = trim(
            $dwelling->getHouseNumberDisplay() . ' ' . $streetName,
        );
        $postcode = $dwelling->getPostcode();
        $displayAddress = trim(
            $addressLine . ($postcode !== '' ? ', ' . $postcode : ''),
        );

        $latitude  = $dwelling->getLatitude();
        $longitude = $dwelling->getLongitude();
        $destination = ($latitude !== null && $longitude !== null)
            ? $latitude . ',' . $longitude
            : $displayAddress;

        $clientName = $this->clientDisplayName($client);
        return new RunSheetPdfRow(
            address: $displayAddress !== '' ? $displayAddress : $clientName,
            mapsUrl: $this->mapsUrl($destination),
            clientName: $clientName,
            phone: $this->clientPhone($client),
            invNumber: $inv->getNumber() ?? '',
            balance: $inv->getInvAmount()->getBalance(),
            streetSortOrder: $family?->getStreetSortOrder(),
            invId: $inv->hasIdentity() ? $inv->reqId() : 0,
            pullPoint: $dwelling->isPullPoint(),
            houseNumber: $dwelling->getHouseNumberNumeric(),
            delegatedAt: $dwelling->getPullPointSortOrder(),
            familyId: $dwelling->getFamilyId() ?? 0,
            routeStop: RunRouteLegs::stop($streetName, $family?->getPostcode() ?? $postcode),
        );
    }

    public function buildFallbackRow(Inv $inv, ?Client $client): RunSheetPdfRow
    {
        $address1 = $client?->getClientAddress1() ?? '';
        $address2 = $client?->getClientAddress2() ?? '';
        $addressLine = trim($address1 . ' ' . $address2);
        $clientName = $this->clientDisplayName($client);

        return new RunSheetPdfRow(
            address: $addressLine !== '' ? $addressLine : $clientName,
            mapsUrl: $addressLine !== ''
                ? $this->mapsUrl($addressLine)
                : null,
            clientName: $clientName,
            phone: $this->clientPhone($client),
            invNumber: $inv->getNumber() ?? '',
            balance: $inv->getInvAmount()->getBalance(),
            streetSortOrder: null,
            invId: $inv->hasIdentity() ? $inv->reqId() : 0,
        );
    }

    public function clientDisplayName(?Client $client): string
    {
        $name = $client?->getClientName() ?? '';
        $surname = $client?->getClientSurname() ?? '';
        return trim($name . ' ' . $surname);
    }

    /**
     * Prefers the mobile number (more useful in the field than a
     * landline -- a worker can call or text it from the door), falling
     * back to the landline when no mobile is on file. Null, not '',
     * when the client has neither -- lets the view render a plain dash
     * rather than an empty cell.
     */
    public function clientPhone(?Client $client): ?string
    {
        $mobile = $client?->getClientMobile() ?? '';
        if ($mobile !== '') {
            return $mobile;
        }
        $phone = $client?->getClientPhone() ?? '';
        return $phone !== '' ? $phone : null;
    }

    /**
     * A single-destination Google Maps navigation link -- deliberately not
     * a multi-stop route: Google Maps' own plain URL scheme caps at 10
     * total stops (origin + 9 waypoints), while a sequence of these
     * single-destination links has no such limit and defaults to the
     * device's current location as the origin (confirmed against Google's
     * own Maps URLs documentation), matching every stop's own turn-by-turn
     * navigation as the worker completes each visit in street_sort_order.
     */
    public function mapsUrl(string $destination): string
    {
        return GoogleMapsLink::directionsTo($destination);
    }
}
