<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

use App\Invoice\Php\PhpReleases;
use Yiisoft\Aliases\Aliases;

/**
 * PhpReleases that answers from memory and counts the downloads, so no
 * test reaches php.net.
 */
final class FakePhpReleases extends PhpReleases
{
    private int $downloaded = 0;

    /** When true the final move fails, as a full or locked disk would. */
    public bool $failReplace = false;

    /** When true php.net cannot be reached. */
    public bool $unreachable = false;

    public function downloads(): int
    {
        return $this->downloaded;
    }

    public function __construct(
        Aliases $aliases,
        private string|false $active,
        private string|false $states,
    ) {
        parent::__construct($aliases);
    }

    #[\Override]
    protected function replace(string $from, string $to): bool
    {
        return !$this->failReplace && parent::replace($from, $to);
    }

    #[\Override]
    protected function download(string $url): string|false
    {
        $this->downloaded++;
        if ($this->unreachable) {
            return false;
        }
        return $url === self::ACTIVE_URL ? $this->active : $this->states;
    }
}
