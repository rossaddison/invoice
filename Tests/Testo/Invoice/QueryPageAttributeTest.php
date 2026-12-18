<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Testo\Assert;
use Testo\Test;

/**
 * Every list action that takes a $queryPage reads it from the query key the
 * grid's page links use, 'page'. A typo in that attribute would leave the list
 * on page 1 whatever page the link names, and nothing would fail.
 */
#[Test]
final class QueryPageAttributeTest
{
    /**
     * @return array<string, string> source by path, for each file with a $queryPage
     */
    private function sources(): array
    {
        $found = [];
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(dirname(__DIR__, 3) . '/src'),
        );
        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }
            $source = file_get_contents($file->getPathname());
            if (is_string($source) && str_contains($source, '$queryPage')) {
                $found[$file->getPathname()] = $source;
            }
        }
        return $found;
    }

    public function everyQueryPageParameterIsReadFromThePageKey(): void
    {
        $sources = $this->sources();
        Assert::true(count($sources) > 20);
        foreach ($sources as $path => $source) {
            $declared = preg_match_all('/^\s*\??string \$queryPage\b/m', $source);
            $named = preg_match_all(
                '/#\[Query\(\'page\'\)\]\s*\??string \$queryPage\b/',
                $source,
            );
            Assert::same($named, $declared, $path);
        }
    }
}
