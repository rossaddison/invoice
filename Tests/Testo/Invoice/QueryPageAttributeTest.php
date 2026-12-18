<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Testo\Assert;
use Testo\Test;

/**
 * Every list action that takes its page from the query reads it from the key
 * the grid's page links use, 'page'. A typo in that attribute would leave the
 * list on page 1 whatever page the link names, and nothing would fail.
 */
#[Test]
final class QueryPageAttributeTest
{
    /**
     * Code of each file that binds a query value, comments removed so that a
     * docblock's "@param string $queryPage" is not counted as a parameter.
     *
     * @return array<string, string> code by path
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
            if (!is_string($source)) {
                continue;
            }
            $binds = str_contains($source, '$queryPage')
                || str_contains($source, '#[Query(');
            if ($binds) {
                $found[$file->getPathname()]
                    = preg_replace('~/\*.*?\*/~s', '', $source) ?? '';
            }
        }
        return $found;
    }

    public function everyQueryPageParameterIsReadFromThePageKey(): void
    {
        $sources = $this->sources();
        Assert::true(count($sources) > 20);
        foreach ($sources as $path => $code) {
            $declared = preg_match_all(
                '/\??(?:int|string)\s+\$queryPage\b/',
                $code,
            );
            $named = preg_match_all(
                '/#\[Query\(\'page\'\)\]\s*\??(?:int|string)\s+\$queryPage\b/',
                $code,
            );
            Assert::same($named, $declared, $path);
        }
    }

    public function noPageParameterIsBoundToAnotherQueryKey(): void
    {
        foreach ($this->sources() as $path => $code) {
            $wrong = preg_match_all(
                '/#\[Query\(\'(?!page\')[^\']*\'\)\]\s*\??(?:int|string)'
                . '\s+\$(?:queryPage|page)\b/',
                $code,
            );
            Assert::same($wrong, 0, $path);
        }
    }
}
