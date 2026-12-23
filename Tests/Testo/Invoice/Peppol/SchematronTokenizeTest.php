<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Peppol;

use App\Invoice\Helpers\Peppol\Ast\ExpressionEvaluator;
use App\Invoice\Helpers\Peppol\XPathParser;
use DOMDocument;
use DOMXPath;
use Testo\Assert;
use Testo\Test;

/**
 * The Peppol Schematron declares its code lists as
 * tokenize('a b c', '\s'). When the evaluator could not read that, the list
 * was missing, and `some $code in $LIST satisfies ...` was false for every
 * code: any element a code list rule reached was reported as invalid.
 */
#[Test]
final class SchematronTokenizeTest
{
    private function evaluate(string $expression): mixed
    {
        $xpath = new DOMXPath(new DOMDocument());
        return (new ExpressionEvaluator())->evaluate(
            (new XPathParser())->parse($expression),
            $xpath,
        );
    }

    public function aListIsSplitAtTheWhitespace(): void
    {
        Assert::same(
            ['ABK', 'FC', 'ZZZ'],
            $this->evaluate("tokenize('ABK FC ZZZ', '\\s')"),
        );
    }

    public function twoSeparatorsTogetherGiveAnEmptyToken(): void
    {
        Assert::same(
            ['ABK', 'FC', '', 'ZZZ'],
            $this->evaluate("tokenize('ABK FC  ZZZ', '\\s')"),
        );
    }

    public function aSeparatorAtEitherEndGivesAnEmptyToken(): void
    {
        Assert::same(
            ['', 'AB', ''],
            $this->evaluate("tokenize(' AB ', '\\s')"),
        );
    }

    public function anEmptyStringIsAnEmptyList(): void
    {
        Assert::same([], $this->evaluate("tokenize('', '\\s')"));
    }

    public function aCodeInTheListIsFoundAndOneNotInItIsNot(): void
    {
        $found = $this->evaluate(
            "some \$code in tokenize('95 64 ABK', '\\s') satisfies 'ABK' = \$code",
        );
        $missing = $this->evaluate(
            "some \$code in tokenize('95 64 ABK', '\\s') satisfies 'XYZ' = \$code",
        );
        Assert::true($found);
        Assert::false($missing);
    }
}
