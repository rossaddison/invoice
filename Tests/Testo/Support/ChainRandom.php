<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

/**
 * A tiny deterministic number generator for the chain test.
 *
 * The same seed always rebuilds the same quote, so a failing run can be
 * replayed exactly. It is not used for anything that must stay secret.
 */
final class ChainRandom
{
    private int $state;

    public function __construct(int $seed)
    {
        // 16-bit multiplier: a 32-bit seed times it cannot overflow.
        $this->state = (($seed & 0xFFFFFFFF) * 40503 + 12345) & 0xFFFFFFFF;
    }

    /** A whole number from min to max, both included. */
    public function getInt(int $min, int $max): int
    {
        $this->state = ($this->state * 1664525 + 1013904223) & 0xFFFFFFFF;
        return $min + (($this->state >> 8) % ($max - $min + 1));
    }
}
