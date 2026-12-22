<?php

declare(strict_types=1);

namespace App\Invoice\Peppol;

use Yiisoft\Aliases\Aliases;

/**
 * The Peppol BIS Billing 3.0 Schematron the validator runs, read from the
 * comment Peppol puts at the top of the file ("Last update: 2026 November
 * release 3.1.0."), so it changes when the file is replaced and cannot be
 * left saying an old release.
 */
final readonly class SchematronVersion
{
    public const string FILE = '/resources/peppol/PEPPOL-EN16931-UBL.sch';

    public function __construct(private Aliases $aliases)
    {
    }

    /**
     * @return array{release: string|null, last_update: string|null}
     */
    public function bundled(): array
    {
        $path = $this->aliases->get('@root') . self::FILE;
        $head = is_file($path)
            ? (string) file_get_contents($path, false, null, 0, 2048)
            : '';
        $found = preg_match(
            '/Last update:\s*(.*?)\s*release\s+(\d+(?:\.\d+)*)/s',
            $head,
            $m,
        ) === 1;
        return [
            'release' => $found ? $m[2] : null,
            'last_update' => $found ? $m[1] : null,
        ];
    }
}
