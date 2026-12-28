<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

/**
 * Which dwellings the list shows: the active ones (the default), the
 * inactive ones, or every one. It is the value of ?active= on the list.
 */
enum DwellingStatusFilter: string
{
    case Active = '1';
    case Inactive = '0';
    case All = 'all';

    /** Anything that is not one of the three values is the default. */
    public static function fromQuery(mixed $value): self
    {
        $found = is_string($value) ? self::tryFrom($value) : null;

        return $found ?? self::Active;
    }

    /** The active flag to match, or null for every dwelling. */
    public function activeFlag(): ?bool
    {
        return match ($this) {
            self::Active => true,
            self::Inactive => false,
            self::All => null,
        };
    }

    /** The message key of the drop-down choice. */
    public function labelKey(): string
    {
        return match ($this) {
            self::Active => 'active',
            self::Inactive => 'inactive',
            self::All => 'all',
        };
    }

    /**
     * What goes on an address to keep the choice: nothing for the default.
     *
     * @return array<string, string>
     */
    public function query(): array
    {
        return self::Active === $this ? [] : ['active' => $this->value];
    }
}
