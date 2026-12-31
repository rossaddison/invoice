<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

/**
 * What the dwelling list's Active and Inactive buttons post: the ticked
 * dwellings and which way to set them. Setting a dwelling inactive also notes
 * it as Cancelled, added to what the note already says and never repeated,
 * as the run import does. Setting it active again takes the Cancelled entry
 * out and keeps the rest of the note.
 */
final class DwellingBulkActive
{
    public const string CANCELLED = 'Cancelled';
    public const int NOTE_MAX = 255;
    private const string SEPARATOR = '. ';

    /**
     * The ticked dwellings: plain positive numbers, each once.
     *
     * @return list<int>
     */
    public static function ids(mixed $posted): array
    {
        if (!is_array($posted)) {
            return [];
        }
        $ids = [];
        /** @var mixed $value */
        foreach ($posted as $value) {
            if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
                $ids[(int) $value] = (int) $value;
            }
        }

        return array_values($ids);
    }

    /** 1 sets the dwellings active, 0 inactive; anything else sets nothing. */
    public static function flag(mixed $posted): ?bool
    {
        return match ($posted) {
            '1' => true,
            '0' => false,
            default => null,
        };
    }

    /**
     * The note after the dwelling is set active or inactive. Active takes
     * out any Cancelled entry and keeps the rest; inactive adds Cancelled,
     * trimming the old note only so far as the word must fit.
     */
    public static function noteFor(?string $note, bool $active): ?string
    {
        return $active ? self::withoutCancelled($note) : self::withCancelled($note);
    }

    /** The note with Cancelled added, unless it is there already. */
    private static function withCancelled(?string $note): ?string
    {
        $old = trim($note ?? '');
        if (self::hasCancelledEntry($old)) {
            return $note;
        }
        if ('' === $old) {
            return self::CANCELLED;
        }
        $room = self::NOTE_MAX - strlen(self::SEPARATOR . self::CANCELLED);

        return rtrim(mb_substr($old, 0, $room), ' .')
            . self::SEPARATOR . self::CANCELLED;
    }

    /**
     * The note without its Cancelled entries, each taken out with the full
     * stop, comma, semicolon or line break that follows it; other entries keep
     * their own punctuation. A note with none is returned as it is, and one
     * left empty becomes null.
     */
    private static function withoutCancelled(?string $note): ?string
    {
        $flags = PREG_SPLIT_DELIM_CAPTURE;
        $parts = preg_split('/([.,;]+|\R)/u', $note ?? '', -1, $flags);
        $kept = [];
        $found = false;
        foreach (array_chunk($parts ?: [], 2) as $pair) {
            $isCancelled = self::hasCancelledEntry($pair[0]);
            $found = $found || $isCancelled;
            $kept[] = $isCancelled ? '' : implode('', $pair);
        }
        $rest = trim(rtrim(implode('', $kept), " \t.,;\r\n"));

        if (!$found) {
            return $note;
        }

        return '' === $rest ? null : $rest;
    }

    /**
     * Whether Cancelled stands as an entry of its own: between full stops,
     * commas, semicolons or line breaks, with any spacing or tabs around it. A
     * phrase that merely holds the word (Not cancelled yet) is not an entry.
     */
    private static function hasCancelledEntry(string $note): bool
    {
        foreach (preg_split('/[.,;]+|\R/u', $note) ?: [] as $entry) {
            $lead = preg_replace('/^[\s\p{Z}]+/u', '', $entry) ?? $entry;
            $bare = preg_replace('/[\s\p{Z}]+$/u', '', $lead) ?? $lead;
            if (0 === strcasecmp($bare, self::CANCELLED)) {
                return true;
            }
        }

        return false;
    }
}
