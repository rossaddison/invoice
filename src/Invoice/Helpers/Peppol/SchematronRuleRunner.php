<?php

declare(strict_types=1);

namespace App\Invoice\Helpers\Peppol;

use App\Invoice\Helpers\Peppol\Ast\ExpressionEvaluator;
use App\Invoice\Helpers\Peppol\Ast\Rule;
use App\Invoice\Helpers\Peppol\Rule\Severity;
use App\Invoice\Helpers\Peppol\Rule\ValidationViolation;
use DOMDocument;
use DOMNode;
use DOMXPath;

/**
 * Executes a parsed SchematronDocument against a loaded UBL invoice DOMDocument.
 *
 * Pipeline:
 *   1. Register namespace prefixes from SchematronDocument::$namespaces with DOMXPath.
 *   2. Evaluate schema-level variables (SchematronDocument::$variables) against the
 *      document root to build the initial $bindings map.
 *   3. For each Rule, query the document for all context nodes.
 *   4. For each context node, evaluate every Assertion test via ExpressionEvaluator.
 *      A test evaluating to FALSE is a violation (Schematron <assert> convention).
 *   5. Collect and return ValidationViolation objects.
 *
 * Usage:
 *   $doc     = (new SchematronParser())->parseFile('/path/to/peppol-bis.sch');
 *   $runner  = new SchematronRuleRunner(new ExpressionEvaluator($checksumHandlers));
 *   $issues  = $runner->run($doc, $invoiceDom);
 */
/** @psalm-suppress UnusedClass */
final class SchematronRuleRunner implements SchematronRunnerInterface
{
    /** @var array<string, string> rule or assertion id => why it was skipped */
    private array $skipped = [];

    private readonly SchematronContextMatcher $matcher;

    public function __construct(
        private readonly ExpressionEvaluator $evaluator,
    ) {
        $this->matcher = new SchematronContextMatcher($evaluator);
    }

    /**
     * The assertions the last run could not evaluate, so that a rule which
     * never ran is not mistaken for a rule which passed.
     *
     * @return array<string, string> assertion id => reason
     */
    public function skipped(): array
    {
        return $this->skipped;
    }

    /**
     * Validate $document against all rules in $doc and return every violation found.
     *
     * @return array<int, ValidationViolation>
     */
    #[\Override]
    public function run(SchematronDocument $doc, DOMDocument $document): array
    {
        $this->skipped = [];
        $xpath = new DOMXPath($document);
        $this->registerNamespaces($xpath, $doc->namespaces);
        $bindings   = $this->buildBindings($doc, $xpath);
        /** @var array<int, ValidationViolation> $violations */
        $violations = [];

        foreach ($doc->rules as $rule) {
            array_push($violations, ...$this->runRule($rule, $xpath, $bindings));
        }

        return $violations;
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * @param array<string, string> $namespaces
     */
    private function registerNamespaces(DOMXPath $xpath, array $namespaces): void
    {
        foreach ($namespaces as $prefix => $uri) {
            $xpath->registerNamespace($prefix, $uri);
        }
    }

    /**
     * Evaluate schema-level <sch:variable> select expressions against the document root.
     *
     * @return array<string, mixed>
     */
    private function buildBindings(SchematronDocument $doc, DOMXPath $xpath): array
    {
        $bindings = [];
        foreach ($doc->variables as $name => $selectExpr) {
            try {
                /** @psalm-suppress MixedAssignment */
                $bindings[$name] = $this->evaluator->evaluate($selectExpr, $xpath);
            } catch (\RuntimeException) {
                // Variable uses an XPath 2.0 function not yet supported by the evaluator.
                // Leave the binding absent; assertions that reference it will also be skipped.
            }
        }
        return $bindings;
    }

    /**
     * Run all assertions in one rule and return any violations.
     *
     * @param array<string, mixed> $bindings
     * @return array<int, ValidationViolation>
     */
    private function runRule(Rule $rule, DOMXPath $xpath, array $bindings): array
    {
        $violations   = [];
        $contextNodes = $this->contextNodes($rule, $xpath, $bindings);

        if ($contextNodes === null) {
            return $violations;
        }

        foreach ($contextNodes as $contextNode) {
            foreach ($rule->assertions as $assertion) {
                try {
                    $passes = $this->evaluator->evaluateBool($assertion->test, $xpath, $contextNode, $bindings);
                } catch (\RuntimeException $e) {
                    // Assertion uses an XPath 2.0 feature not yet implemented.
                    // Skip it rather than crash validation, but record it.
                    $this->skipped[$assertion->id] = $e->getMessage();
                    continue;
                }
                if (!$passes) {
                    $violations[] = new ValidationViolation(
                        severity: $this->mapFlag($assertion->flag),
                        ruleId:   $assertion->id,
                        message:  $this->plainMessage($assertion->message),
                        line:     (string) $contextNode->getLineNo(),
                        xpath:    XPathHelper::buildPath($contextNode),
                    );
                }
            }
        }

        return $violations;
    }

    /**
     * The nodes a rule applies to; see SchematronContextMatcher. Null when
     * its context cannot be evaluated, which is recorded.
     *
     * @param array<string, mixed> $bindings
     * @return list<DOMNode>|null
     */
    private function contextNodes(
        Rule $rule,
        DOMXPath $xpath,
        array $bindings
    ): ?array {
        try {
            return $this->matcher->match(
                $rule->context,
                $xpath,
                $xpath->document,
                $bindings
            );
        } catch (\RuntimeException $e) {
            foreach ($rule->assertions as $assertion) {
                $this->skipped[$assertion->id] = $e->getMessage();
            }
            return null;
        }
    }
    /**
     * The 3.1.0 messages read "[RULE-ID]-text" over several lines. The id is
     * shown on its own beside the message, so only the text is kept.
     */
    private function plainMessage(string $message): string
    {
        $text = (string) preg_replace('/^\s*\[[^\]]+\]-\s*/', '', $message);
        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    private function mapFlag(string $flag): Severity
    {
        return $flag === 'warning' ? Severity::Warning : Severity::Fatal;
    }
}
