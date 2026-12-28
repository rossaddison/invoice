<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

/**
 * What the dwelling list's Active and Inactive buttons post: the ticked
 * dwellings and which way to set them. Setting a dwelling inactive also notes
 * it as Cancelled, added to what the note already says and never repeated,
 * as the run import does.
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
     * The note after the dwelling is set active or inactive. Active leaves
     * it alone; inactive adds Cancelled, trimming the old note only so far
     * as the word must fit.
     */
    public static function noteFor(?string $note, bool $active): ?string
    {
        if ($active) {
            return $note;
        }
        $old = trim($note ?? '');
        foreach (explode(self::SEPARATOR, $old) as $entry) {
            if (0 === strcasecmp(trim($entry, ' .'), self::CANCELLED)) {
                return $note;
            }
        }
        if ('' === $old) {
            return self::CANCELLED;
        }
        $room = self::NOTE_MAX - strlen(self::SEPARATOR . self::CANCELLED);

        return rtrim(mb_substr($old, 0, $room), ' .')
            . self::SEPARATOR . self::CANCELLED;
    }
}
