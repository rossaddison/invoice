<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\Family\Family;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Invoice\Inv\RunSheetPdfRow;
use App\Invoice\Inv\RunSheetPdfRowBuilder;
use Testo\Assert;
use Testo\Test;

/**
 * Pure logic only -- no database, no HTTP -- see RunSheetPdfRowBuilder's
 * own docblock for why this is directly testable without the trait's
 * Request/WebViewRenderer/MpdfHelper wiring.
 */
#[Test]
final class RunSheetPdfRowBuilderTest
{
    public function dwellingRowUsesHouseNumberStreetAndPostcode(): void
    {
        $builder = new RunSheetPdfRowBuilder();
        $inv = $this->invWithNumber('INV-1');
        $dwelling = new Dwelling(
            house_number_numeric: 12,
            house_number_suffix: 'A',
            postcode: 'ZZ11AA',
        );
        $family = new Family(family_name: 'Elm Street', street_sort_order: 3);

        $row = $builder->buildDwellingRowWithFamily($inv, null, $dwelling, $family);

        Assert::same($row->address, '12A Elm Street, ZZ11AA');
        Assert::same($row->streetSortOrder, 3);
        Assert::true(str_contains(
            $row->mapsUrl ?? '',
            'destination=12A%20Elm%20Street%2C%20ZZ11AA',
        ));
        // A freshly constructed Inv always has a default InvAmount
        // (balance 0.00, set in Inv's own constructor) -- confirms
        // getInvAmount()->getBalance() is actually wired into the row.
        Assert::same($row->balance, 0.00);
    }

    public function dwellingRowPrefersLatitudeLongitudeWhenBothSet(): void
    {
        $builder = new RunSheetPdfRowBuilder();
        $inv = $this->invWithNumber('INV-2');
        $dwelling = new Dwelling(
            house_number_numeric: 5,
            postcode: 'ZZ1 2CD',
            latitude: 51.5074,
            longitude: -0.1278,
        );
        $family = new Family(family_name: 'Oak Avenue');

        $row = $builder->buildDwellingRowWithFamily($inv, null, $dwelling, $family);

        Assert::true(str_contains($row->mapsUrl ?? '', 'destination=51.5074%2C-0.1278'));
    }

    public function dwellingRowIgnoresPartialCoordinates(): void
    {
        $builder = new RunSheetPdfRowBuilder();
        $inv = $this->invWithNumber('INV-3');
        $dwelling = new Dwelling(
            house_number_numeric: 7,
            postcode: 'ZZ1 2CD',
            latitude: 51.5074,
            longitude: null,
        );
        $family = new Family(family_name: 'Pine Road');

        $row = $builder->buildDwellingRowWithFamily($inv, null, $dwelling, $family);

        Assert::false(str_contains($row->mapsUrl ?? '', '51.5074'));
        Assert::true(str_contains($row->mapsUrl ?? '', 'Pine%20Road'));
    }

    /**
     * Dwelling.house_number_numeric is a non-nullable int defaulting to 0
     * -- a real dwelling always displays at least "0" (getHouseNumberDisplay()
     * is never truly empty) -- so the address is never blank even with no
     * Family/street name, unlike the fallback row below (which genuinely can
     * be blank when the client has no address at all).
     */
    public function dwellingRowWithNoFamilyStillShowsHouseNumber(): void
    {
        $builder = new RunSheetPdfRowBuilder();
        $inv = $this->invWithNumber('INV-4');
        $dwelling = new Dwelling(house_number_numeric: 9);
        $client = new Client(client_name: 'Jane', client_surname: 'Doe');

        $row = $builder->buildDwellingRowWithFamily($inv, $client, $dwelling, null);

        Assert::same($row->address, '9');
        Assert::null($row->streetSortOrder);
    }

    public function fallbackRowUsesClientAddressLines(): void
    {
        $builder = new RunSheetPdfRowBuilder();
        $inv = $this->invWithNumber('INV-5');
        $client = new Client(
            client_name: 'John',
            client_surname: 'Smith',
            client_address_1: '221B Baker Street',
            client_address_2: 'Marylebone',
        );

        $row = $builder->buildFallbackRow($inv, $client);

        Assert::same($row->address, '221B Baker Street Marylebone');
        Assert::null($row->streetSortOrder);
        Assert::true($row->mapsUrl !== null);
    }

    public function fallbackRowHasNoMapsUrlWhenClientHasNoAddress(): void
    {
        $builder = new RunSheetPdfRowBuilder();
        $inv = $this->invWithNumber('INV-6');
        $client = new Client(client_name: 'No', client_surname: 'Address');

        $row = $builder->buildFallbackRow($inv, $client);

        Assert::same($row->address, 'No Address');
        Assert::null($row->mapsUrl);
    }

    public function compareRowsOrdersByStreetSortOrderAscending(): void
    {
        $builder = new RunSheetPdfRowBuilder();
        $second = $this->row(streetSortOrder: 2);
        $first  = $this->row(streetSortOrder: 1);

        Assert::true($builder->compareRows($first, $second) < 0);
        Assert::true($builder->compareRows($second, $first) > 0);
    }

    public function compareRowsPutsDwellingBackedRowsBeforeFallbackRows(): void
    {
        $builder = new RunSheetPdfRowBuilder();
        $dwellingBacked = $this->row(streetSortOrder: 5);
        $fallback = $this->row(streetSortOrder: null);

        Assert::true($builder->compareRows($dwellingBacked, $fallback) < 0);
        Assert::true($builder->compareRows($fallback, $dwellingBacked) > 0);
    }

    public function compareRowsSortsTwoFallbackRowsByClientName(): void
    {
        $builder = new RunSheetPdfRowBuilder();
        $alice = $this->row(streetSortOrder: null, clientName: 'Alice');
        $bob   = $this->row(streetSortOrder: null, clientName: 'Bob');

        Assert::true($builder->compareRows($alice, $bob) < 0);
    }

    public function clientDisplayNameTrimsAndJoinsNameAndSurname(): void
    {
        $builder = new RunSheetPdfRowBuilder();

        Assert::same(
            $builder->clientDisplayName(new Client(client_name: 'Ada')),
            'Ada',
        );
        Assert::same($builder->clientDisplayName(null), '');
    }

    public function clientPhonePrefersMobileOverLandline(): void
    {
        $builder = new RunSheetPdfRowBuilder();
        $client = new Client(client_mobile: '01632960001', client_phone: '01632960002');

        Assert::same($builder->clientPhone($client), '01632960001');
    }

    public function clientPhoneFallsBackToLandlineWhenNoMobile(): void
    {
        $builder = new RunSheetPdfRowBuilder();
        $client = new Client(client_phone: '01632960002');

        Assert::same($builder->clientPhone($client), '01632960002');
    }

    public function clientPhoneIsNullWhenClientHasNeither(): void
    {
        $builder = new RunSheetPdfRowBuilder();

        Assert::null($builder->clientPhone(new Client()));
        Assert::null($builder->clientPhone(null));
    }

    private function row(?int $streetSortOrder, string $clientName = ''): RunSheetPdfRow
    {
        return new RunSheetPdfRow(
            address: 'x',
            mapsUrl: null,
            clientName: $clientName,
            phone: null,
            invNumber: '',
            balance: null,
            streetSortOrder: $streetSortOrder,
        );
    }

    private function invWithNumber(string $number): Inv
    {
        $inv = new Inv();
        $inv->setNumber($number);
        return $inv;
    }

    private function stopRow(string $routeStop): RunSheetPdfRow
    {
        return new RunSheetPdfRow('x', null, '', null, '', null, null, routeStop: $routeStop);
    }

    public function aDwellingRowCarriesItsStreetAndPostcodeAsARouteStop(): void
    {
        $builder = new RunSheetPdfRowBuilder();
        $family = new Family(family_name: 'Virtual Lane');
        $family->setPostcode('ZZ12AB');
        $dwelling = new Dwelling(house_number_numeric: 4, postcode: 'ZZ99XX');

        $row = $builder->buildDwellingRowWithFamily($this->invWithNumber('INV-9'), null, $dwelling, $family);

        Assert::same($row->routeStop, 'Virtual Lane, ZZ1 2AB');
        // it survives the copies made for the sides and for a worker's sheet
        Assert::same($row->withSides('Front: Test')->routeStop, 'Virtual Lane, ZZ1 2AB');
        Assert::same($row->withoutClientDetails()->routeStop, 'Virtual Lane, ZZ1 2AB');
    }

    public function aStreetWithoutAPostcodeUsesTheHousePostcode(): void
    {
        $builder = new RunSheetPdfRowBuilder();
        $dwelling = new Dwelling(house_number_numeric: 4, postcode: 'ZZ99XX');

        $row = $builder->buildDwellingRowWithFamily(
            $this->invWithNumber('INV-9'),
            null,
            $dwelling,
            new Family(family_name: 'Virtual Lane'),
        );

        Assert::same($row->routeStop, 'Virtual Lane, ZZ9 9XX');
    }

    public function theRouteLegsHaveEachStreetOnceInTheSheetsOrder(): void
    {
        $rows = [
            $this->stopRow('Virtual Lane, ZZ1 2AB'),
            $this->stopRow('Virtual Lane, ZZ1 2AB'),
            $this->stopRow(''),
            $this->stopRow('Test Road, ZZ3 4CD'),
            $this->stopRow('Virtual Lane, ZZ1 2AB'),
        ];

        $legs = (new RunSheetPdfRowBuilder())->routeLegs($rows);

        Assert::same(count($legs), 1);
        Assert::same([$legs[0]['first'], $legs[0]['last']], [1, 2]);
        Assert::true(str_contains($legs[0]['url'], 'destination=' . rawurlencode('Test Road, ZZ3 4CD')));
        Assert::true(str_contains($legs[0]['url'], 'waypoints=' . rawurlencode('Virtual Lane, ZZ1 2AB')));
    }

    public function theFirstLegStartsAtTheRunsStartingPostcode(): void
    {
        $legs = (new RunSheetPdfRowBuilder())->routeLegs([$this->stopRow('Virtual Lane, ZZ1 2AB')], 'ZZ0 0AA');

        Assert::true(str_contains($legs[0]['url'], 'origin=' . rawurlencode('ZZ0 0AA')));
    }

    public function aSheetWithNoStreetsHasNoRouteLegs(): void
    {
        Assert::same((new RunSheetPdfRowBuilder())->routeLegs([$this->stopRow('')]), []);
    }

    public function aWorkersRowsNameNoClientAndGiveNoPhoneOrAmount(): void
    {
        $named = new RunSheetPdfRow('12 High St, ZZ1 1AA', 'https://maps/x', 'Jane Smith', '01632 960003', 'INV-1', 10.0, 1, 5, 'Front: Dave');
        // no address on file: the address was only the client's name
        $nameAsAddress = new RunSheetPdfRow('Joe Bloggs', null, 'Joe Bloggs', '0777', 'INV-2', 5.0, null, 6);

        $rows = (new RunSheetPdfRowBuilder())->withoutClientDetails([$named, $nameAsAddress]);

        Assert::same($rows[0]->clientName, '');
        Assert::null($rows[0]->phone);
        // workers never see prices
        Assert::null($rows[0]->balance);
        Assert::null($rows[1]->balance);
        // everything that identifies the house or the job is kept
        Assert::same($rows[0]->address, '12 High St, ZZ1 1AA');
        Assert::same($rows[0]->mapsUrl, 'https://maps/x');
        Assert::same($rows[0]->invNumber, 'INV-1');
        Assert::same($rows[0]->invId, 5);
        Assert::same($rows[0]->sides, 'Front: Dave');
        Assert::same($rows[0]->streetSortOrder, 1);
        // a client's name must not survive as the address
        Assert::same($rows[1]->address, '');
        Assert::false(str_contains(serialize($rows), 'Jane Smith'));
        Assert::false(str_contains(serialize($rows), 'Joe Bloggs'));
        Assert::false(str_contains(serialize($rows), '0777'));
    }
}
