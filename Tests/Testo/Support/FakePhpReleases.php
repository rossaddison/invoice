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
    protected function download(string $url): string|false
    {
        $this->downloaded++;
        return $url === self::ACTIVE_URL ? $this->active : $this->states;
    }
}
