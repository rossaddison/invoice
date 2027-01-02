<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareRunSheetEmail;

/** The addresses typed into an email template's BCC field. */
final class RunSheetRecipients
{
    /**
     * Separated by commas, semicolons or white space; anything that is not
     * an email address is dropped, and each address is kept once.
     *
     * @return list<string>
     */
    public static function parse(?string $field): array
    {
        $parts = preg_split('/[\s,;]+/', (string) $field, -1, PREG_SPLIT_NO_EMPTY);
        $found = [];
        foreach ($parts === false ? [] : $parts as $part) {
            if (filter_var($part, FILTER_VALIDATE_EMAIL) !== false) {
                $found[strtolower($part)] ??= $part;
            }
        }
        return array_values($found);
    }
}
