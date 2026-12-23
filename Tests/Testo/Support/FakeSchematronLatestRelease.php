<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

use App\Invoice\Peppol\SchematronLatestRelease;
use Yiisoft\Aliases\Aliases;

/**
 * A SchematronLatestRelease that answers from memory and counts how often
 * it was asked, so no test reaches GitHub.
 */
final class FakeSchematronLatestRelease extends SchematronLatestRelease
{
    public int $downloads = 0;

    /** When true the final move fails, as a full or locked disk would. */
    public bool $failReplace = false;

    public function __construct(Aliases $aliases, private string|false $answer)
    {
        parent::__construct($aliases);
    }

    #[\Override]
    protected function replace(string $from, string $to): bool
    {
        return !$this->failReplace && parent::replace($from, $to);
    }

    #[\Override]
    protected function download(): string|false
    {
        $this->downloads++;
        return $this->answer;
    }
}
