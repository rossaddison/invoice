<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Ubl;

use App\Invoice\Ubl\Contact;
use Sabre\Xml\Service;
use Testo\Assert;
use Testo\Test;

/**
 * A client's email is optional, so a Contact built from a client without
 * one must not write an empty cbc:ElectronicMail element: an empty element
 * is not a valid value in a UBL 2.4 / Peppol invoice.
 */
#[Test]
final class ContactElectronicMailTest
{
    private function serialize(?string $email): string
    {
        $ubl = 'urn:oasis:names:specification:ubl:schema:xsd:';
        $service = new Service();
        $service->namespaceMap = [
            $ubl . 'CommonBasicComponents-2' => 'cbc',
            $ubl . 'CommonAggregateComponents-2' => 'cac',
        ];
        $phone = '01632 960010';
        $contact = new Contact('Virtual Test', null, null, $phone, null, $email);

        return $service->write('Contact', $contact);
    }

    public function omitsTheElementWhenTheEmailIsEmpty(): void
    {
        Assert::false(str_contains($this->serialize(''), 'ElectronicMail'));
    }

    public function omitsTheElementWhenTheEmailIsNull(): void
    {
        Assert::false(str_contains($this->serialize(null), 'ElectronicMail'));
    }

    public function writesTheElementWhenThereIsAnEmail(): void
    {
        Assert::true(str_contains(
            $this->serialize('virtual@example.test'),
            '<cbc:ElectronicMail>virtual@example.test</cbc:ElectronicMail>',
        ));
    }
}
