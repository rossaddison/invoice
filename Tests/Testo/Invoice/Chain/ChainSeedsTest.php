<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Chain;

use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\ChainSeeds;

/**
 * CHAIN_SEEDS replaces the fixed seeds only when every entry is a whole
 * number; anything else keeps the fixed list.
 */
#[Test]
final class ChainSeedsTest
{
    private const array FIXED = [1, 2, 3];

    public function unsetOrBlankKeepsTheFixedSeeds(): void
    {
        Assert::same(self::FIXED, ChainSeeds::parse(false, self::FIXED));
        Assert::same(self::FIXED, ChainSeeds::parse('', self::FIXED));
        Assert::same(self::FIXED, ChainSeeds::parse('  ', self::FIXED));
    }

    public function validListReplacesTheFixedSeeds(): void
    {
        Assert::same(
            [1001, 987654],
            ChainSeeds::parse('1001,987654', self::FIXED),
        );
        Assert::same([7], ChainSeeds::parse(' 7 ', self::FIXED));
    }

    public function anyInvalidEntryKeepsTheFixedSeeds(): void
    {
        foreach ([
            'nope', '1001,nope', '1001,,7', '-5', '1.5', ',',
            '9223372036854775808', '12345678901',
        ] as $bad) {
            Assert::same(self::FIXED, ChainSeeds::parse($bad, self::FIXED));
        }
    }
}
