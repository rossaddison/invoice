<?php

declare(strict_types=1);

namespace App\Invoice\Helpers;

use App\Infrastructure\Persistence\Client\Client;
use App\Invoice\Setting\SettingRepository;
use Yiisoft\Translator\TranslatorInterface as Translator;

class ClientHelper
{
    public function __construct(private readonly SettingRepository $s)
    {
    }

    public function formatClient(array|object|null $client): string
    {
        if ($client instanceof Client) {
            $trimmedName = trim($client->getClientName());
            $trimmedSurname = trim($client->getClientSurname() ?? '');
            $ln = strlen($trimmedName);
            $ls = strlen($trimmedSurname);
            $ns = trim($trimmedName . ' ' . $trimmedSurname);

            return match(true) {
                $ls > 0              => $ns,
                $ls === 0 && $ln > 0  => $trimmedName, // LooseEqualityComparison
                default              => '',
            };
        }

        return '';
    }

    /**
     * The client's name for a page anyone holding the invoice link can open: each word is cut down
     * to its first and last letter, so "Alice Brown" shows as "A…E B…N". A full name would be
     * personal data on a page with no login.
     */
    public function formatClientMasked(array|object|null $client): string
    {
        if (!$client instanceof Client) {
            return '';
        }
        return trim(self::maskName($client->getClientName()) . ' ' . self::maskName($client->getClientSurname() ?? ''));
    }

    public static function maskName(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        if ($words === false) {
            return '';
        }
        $masked = array_map(static function (string $word): string {
            $length = mb_strlen($word);
            if ($length <= 1) {
                return mb_strtoupper($word);
            }
            $first = mb_strtoupper(mb_substr($word, 0, 1));
            // two letters would reveal the whole word, so only the first is shown
            return $length === 2 ? $first . '…' : $first . '…' . mb_strtoupper(mb_substr($word, -1));
        }, $words);
        return implode(' ', $masked);
    }
    /**
     * A phone number for a page anyone holding the invoice link can open: everything but the last four
     * digits is replaced, so "01632 960123" shows as "•••• 0123". A number of four digits or fewer is
     * hidden completely, since showing it would reveal all of it.
     */
    public static function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) <= 4) {
            return $digits === '' ? '' : '••••';
        }
        return '•••• ' . substr($digits, -4);
    }
    public function formatGender(int $gender, Translator $t): string
    {
        if ($gender === 0) { // LooseEqualityComparison
            return $t->translate('gender.male');
        }

        if ($gender === 1) { // LooseEqualityComparison
            return $t->translate('gender.female');
        }

        return $t->translate('gender.other');
    }
}
