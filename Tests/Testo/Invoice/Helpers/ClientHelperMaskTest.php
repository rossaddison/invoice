<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Helpers;

use App\Infrastructure\Persistence\Client\Client;
use App\Invoice\Helpers\ClientHelper;
use App\Invoice\Setting\SettingRepository;
use ReflectionClass;
use Testo\Assert;
use Testo\Test;

#[Test]
final class ClientHelperMaskTest
{
    private function helper(): ClientHelper
    {
        $sRepo = (new ReflectionClass(SettingRepository::class))->newInstanceWithoutConstructor(); // NOSONAR: php:S3011
        return new ClientHelper($sRepo);
    }

    public function maskNameKeepsOnlyTheFirstAndLastLetter(): void
    {
        Assert::same(ClientHelper::maskName('Virtual'), 'V…L');
        Assert::same(ClientHelper::maskName('Test'), 'T…T');
    }

    public function maskNameShowsOnlyTheFirstLetterOfATwoLetterName(): void
    {
        Assert::same(ClientHelper::maskName('Li'), 'L…');
    }

    public function maskNameLeavesAOneLetterNameAsItIs(): void
    {
        Assert::same(ClientHelper::maskName('x'), 'X');
    }

    public function maskNameMasksEveryWordOfAMultiWordName(): void
    {
        Assert::same(ClientHelper::maskName('Mary  Ann'), 'M…Y A…N');
    }

    public function maskNameHandlesMultibyteLetters(): void
    {
        Assert::same(ClientHelper::maskName('Émile'), 'É…E');
    }

    public function maskNameOfBlankTextIsEmpty(): void
    {
        Assert::same(ClientHelper::maskName('   '), '');
    }

    public function formatClientMaskedMasksFirstNameAndSurname(): void
    {
        $client = new Client();
        $client->setClientName('Virtual');
        $client->setClientSurname('Testerson');

        Assert::same($this->helper()->formatClientMasked($client), 'V…L T…N');
    }

    public function formatClientMaskedNeverContainsTheFullName(): void
    {
        $client = new Client();
        $client->setClientName('Virtual');
        $client->setClientSurname('Testerson');
        $masked = $this->helper()->formatClientMasked($client);

        Assert::false(str_contains($masked, 'Virtual'));
        Assert::false(str_contains($masked, 'Testerson'));
    }

    public function formatClientMaskedOfNothingIsEmpty(): void
    {
        Assert::same($this->helper()->formatClientMasked(null), '');
    }

    public function maskPhoneShowsOnlyTheLastFourDigits(): void
    {
        Assert::same(ClientHelper::maskPhone('01632 960123'), '•••• 0123');
        Assert::same(ClientHelper::maskPhone('01632 960 456'), '•••• 0456');
    }

    public function maskPhoneHidesAShortNumberCompletely(): void
    {
        Assert::same(ClientHelper::maskPhone('1234'), '••••');
    }

    public function maskPhoneOfNoDigitsIsEmpty(): void
    {
        Assert::same(ClientHelper::maskPhone(' - '), '');
    }
}
