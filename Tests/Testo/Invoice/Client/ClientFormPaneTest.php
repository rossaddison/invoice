<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Client;

use App\Invoice\Client\ClientFormPane;
use Testo\Assert;
use Testo\Test;

/**
 * The client form opens on the tab holding the first field that failed validation, so the message under the field is on
 * show: the age is on Details, and the form comes back on Personal.
 */
#[Test]
final class ClientFormPaneTest
{
    public function noErrorOpensPersonal(): void
    {
        Assert::same(ClientFormPane::forErrors([]), ClientFormPane::PERSONAL);
    }

    public function anAgeErrorOpensDetails(): void
    {
        Assert::same(
            ClientFormPane::forErrors(['client_age' => ['Client_age must be no less than 16.']]),
            ClientFormPane::DETAILS,
        );
    }

    public function anAddressErrorOpensAddress(): void
    {
        Assert::same(ClientFormPane::forErrors(['client_city' => ['too long']]), ClientFormPane::ADDRESS);
        Assert::same(ClientFormPane::forErrors(['dwelling_id' => ['taken']]), ClientFormPane::ADDRESS);
    }

    public function aPersonalErrorWinsOverLaterTabs(): void
    {
        Assert::same(
            ClientFormPane::forErrors(['client_age' => ['x'], 'client_mobile' => ['x']]),
            ClientFormPane::PERSONAL,
        );
    }

    public function anAddressErrorWinsOverDetails(): void
    {
        Assert::same(
            ClientFormPane::forErrors(['client_age' => ['x'], 'client_city' => ['x']]),
            ClientFormPane::ADDRESS,
        );
    }

    public function anErrorOnAFieldNoTabHoldsOpensPersonal(): void
    {
        Assert::same(ClientFormPane::forErrors(['something_else' => ['x']]), ClientFormPane::PERSONAL);
    }
}
