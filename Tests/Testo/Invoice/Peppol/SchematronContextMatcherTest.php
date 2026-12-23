<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Peppol;

use App\Invoice\Helpers\Peppol\Ast\ExpressionEvaluator;
use App\Invoice\Helpers\Peppol\SchematronContextMatcher;
use App\Invoice\Helpers\Peppol\SchematronParser;
use App\Invoice\Helpers\Peppol\SchematronRuleRunner;
use App\Invoice\Helpers\Peppol\XPathParser;
use DOMDocument;
use DOMXPath;
use Testo\Assert;
use Testo\Test;

/**
 * A Schematron context is a match pattern with XPath 2.0 predicates. libxml
 * reads XPath 1.0 only, so the matcher walks the steps and evaluates each
 * predicate with the project's XPath 2.0 evaluator. A rule that cannot be
 * evaluated is reported as skipped, never silently passed.
 */
#[Test]
final class SchematronContextMatcherTest
{
    private const string XML = '<doc xmlns:cac="urn:cac" xmlns:cbc="urn:cbc">'
        . '<cac:Line><cbc:Code>ab</cbc:Code></cac:Line>'
        . '<cac:Group><cac:Line><cbc:Code>30</cbc:Code></cac:Line></cac:Group>'
        . '<cac:Empty/>'
        . '</doc>';

    private function dom(): DOMDocument
    {
        $dom = new DOMDocument();
        $dom->loadXML(self::XML);
        return $dom;
    }

    private function xpath(DOMDocument $dom): DOMXPath
    {
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('cac', 'urn:cac');
        $xpath->registerNamespace('cbc', 'urn:cbc');
        return $xpath;
    }

    /**
     * @param array<string, mixed> $bindings
     * @return list<string>
     */
    private function names(string $context, array $bindings = []): array
    {
        $dom = $this->dom();
        $matcher = new SchematronContextMatcher(new ExpressionEvaluator());
        $names = [];
        foreach ($matcher->match(
            $context,
            $this->xpath($dom),
            $dom,
            $bindings,
        ) as $node) {
            $names[] = $node->nodeName;
        }
        return $names;
    }

    /** Whether the callable throws a RuntimeException. */
    private function throws(callable $call): bool
    {
        try {
            $call();
        } catch (\RuntimeException) {
            return true;
        }
        return false;
    }

    public function aRelativeContextMatchesAtAnyDepth(): void
    {
        Assert::same(['cac:Line', 'cac:Line'], $this->names('cac:Line'));
    }

    public function anAbsoluteContextMatchesOnlyFromTheRoot(): void
    {
        Assert::same(['doc'], $this->names('/doc'));
        Assert::same(['cac:Line'], $this->names('/doc/cac:Line'));
    }

    public function aUnionIsEachAlternativeOnce(): void
    {
        Assert::same(
            ['cac:Group', 'cac:Empty'],
            $this->names('(cac:Group | cac:Empty | cac:Group)'),
        );
    }

    public function aGroupedUnionMayBeFollowedByAPredicate(): void
    {
        $context = '(cac:Group | cac:Empty)[$on]';

        Assert::same(
            ['cac:Group', 'cac:Empty'],
            $this->names($context, ['on' => true]),
        );
        Assert::same([], $this->names($context, ['on' => false]));
    }

    public function aGroupedAbsoluteUnionWithAPredicateKeepsItsRoots(): void
    {
        $context = '(/doc/cac:Group | /doc/cac:Line)[$on]';

        Assert::same(
            ['cac:Group', 'cac:Line'],
            $this->names($context, ['on' => true]),
        );
    }

    public function aQueryLibxmlCannotRunIsAnErrorNotAnEmptyMatch(): void
    {
        Assert::true($this->throws(
            fn () => $this->names('cac:Line[1]/@*:'),
        ));
    }
    public function aPredicateMayUseXpathTwoFunctions(): void
    {
        Assert::same(
            ['cac:Line'],
            $this->names("cac:Line[upper-case(cbc:Code) = 'AB']"),
        );
    }

    public function aPredicateMayCompareAValueWithASequence(): void
    {
        Assert::same(
            ['cac:Line'],
            $this->names('cac:Line[cbc:Code = (30, 58)]'),
        );
    }

    public function aPredicateMaySayWhetherAValueIsInAList(): void
    {
        $context = "cac:Line[some \$c in tokenize('ab cd', '\\s') "
            . 'satisfies normalize-space(cbc:Code) = $c]';

        Assert::same(['cac:Line'], $this->names($context));
    }

    public function aPredicateMayUseASchemaVariable(): void
    {
        Assert::same(
            ['cac:Group'],
            $this->names("cac:Group[\$country = 'NO']", ['country' => 'NO']),
        );
        Assert::same(
            [],
            $this->names("cac:Group[\$country = 'NO']", ['country' => 'GB']),
        );
    }

    public function aStepAfterAPredicateIsFollowed(): void
    {
        Assert::same(
            ['cac:Line'],
            $this->names('cac:Group[$yes]/cac:Line', ['yes' => true]),
        );
    }

    public function aPredicateOnlyLibxmlReadsIsLeftToLibxml(): void
    {
        Assert::same(
            ['cac:Empty'],
            $this->names('//*[not(*) and not(normalize-space())]'),
        );
    }

    public function aPredicateNeitherCanReadIsAnErrorNotAPass(): void
    {
        Assert::true($this->throws(
            fn (): array => $this->names('cac:Line[not(*) and $unknown]'),
        ));
    }

    public function theRunnerReportsWhatItCouldNotEvaluate(): void
    {
        $schema = (new SchematronParser())->parseString(
            '<schema xmlns="http://purl.oclc.org/dsdl/schematron">'
            . '<ns prefix="cbc" uri="urn:cbc"/><ns prefix="cac" uri="urn:cac"/>'
            . '<pattern><rule context="cbc:Code">'
            . '<assert id="T-1" test="false()" flag="fatal">no</assert>'
            . '<assert id="T-2" test="no-such-function(.)" flag="fatal">no</assert>'
            . '</rule></pattern></schema>',
        );
        $runner = new SchematronRuleRunner(new ExpressionEvaluator());

        $violations = $runner->run($schema, $this->dom());

        Assert::same(['T-1', 'T-1'], array_map(
            static fn ($v): string => $v->ruleId,
            $violations,
        ));
        Assert::same(['T-2'], array_keys($runner->skipped()));
    }

    public function onlyAFatalRuleThatCouldNotBeEvaluatedBlocks(): void
    {
        $schema = (new SchematronParser())->parseString(
            '<schema xmlns="http://purl.oclc.org/dsdl/schematron">'
            . '<ns prefix="cbc" uri="urn:cbc"/>'
            . '<pattern><rule context="cbc:Code">'
            . '<assert id="F-1" test="no-such-function(.)" '
            . 'flag="fatal">x</assert>'
            . '<assert id="W-1" test="no-such-function(.)" '
            . 'flag="warning">x</assert>'
            . '</rule></pattern></schema>',
        );
        $runner = new SchematronRuleRunner(new ExpressionEvaluator());

        $runner->run($schema, $this->dom());

        Assert::same(['F-1', 'W-1'], array_keys($runner->skipped()));
        Assert::same(['F-1'], array_keys($runner->skippedFatal()));
    }

    public function aReleaseThreePointOneMessageHasNoIdOrLineBreaks(): void
    {
        $schema = (new SchematronParser())->parseString(
            '<schema xmlns="http://purl.oclc.org/dsdl/schematron">'
            . '<ns prefix="cbc" uri="urn:cbc"/>'
            . '<pattern><rule context="cbc:Code">'
            . "<assert id=\"T-9\" test=\"false()\" flag=\"fatal\">[T-9]-GLN13\n"
            . '        MUST have a valid format.</assert>'
            . '</rule></pattern></schema>',
        );

        $violations = (new SchematronRuleRunner(new ExpressionEvaluator()))
            ->run($schema, $this->dom());

        Assert::same('GLN13 MUST have a valid format.', $violations[0]->message);
        Assert::same('T-9', $violations[0]->ruleId);
    }

    public function theSchemaFunctionsTheEvaluatorKnows(): void
    {
        $dom = $this->dom();
        $xpath = $this->xpath($dom);
        $evaluator = new ExpressionEvaluator();
        $parser = new XPathParser();
        $check = static fn (string $e): mixed => $evaluator->evaluate(
            $parser->parse($e),
            $xpath,
            $dom->documentElement,
        );

        Assert::true($check('u:slack(10.00, 10.02, 0.02)'));
        Assert::false($check('u:slack(10.00, 10.03, 0.02)'));
        Assert::true($check("xs:date('2026-02-01') >= xs:date('2026-01-31')"));
        Assert::false($check("xs:date('2026-01-30') >= xs:date('2026-01-31')"));
        Assert::same('a-b', $check("concat('a', '-', 'b')"));
        Assert::same('a_b', $check("replace('a-b', '-', '_')"));
        Assert::same('a,b', $check("string-join(tokenize('a b', '\\s'), ',')"));
        Assert::true($check("ends-with('invoice.xml', '.xml')"));
        Assert::true($check("boolean('x')"));
        Assert::true($this->throws(
            static fn (): mixed => $check("xs:date('not a date')"),
        ));
    }
}
