<?php

declare(strict_types=1);

namespace App\Invoice\Helpers\Peppol;

use App\Invoice\Helpers\Peppol\Ast\EvaluationException;
use App\Invoice\Helpers\Peppol\Ast\Expression;
use App\Invoice\Helpers\Peppol\Ast\ExpressionEvaluator;
use DOMDocument;
use DOMNode;
use DOMXPath;

/**
 * The nodes a Schematron rule context matches.
 *
 * A context is a match pattern: wherever it occurs in the document it
 * applies, so a relative step is looked for at any depth. The patterns of the
 * Peppol schema carry XPath 2.0 predicates (upper-case(), a value compared
 * with a sequence, some ... satisfies, $variables), which libxml's XPath 1.0
 * cannot read. So the steps are walked here, a step's name is selected
 * with DOMXPath and every predicate is evaluated by the same XPath 2.0
 * evaluator as the assertions, with the schema variables bound.
 */
final class SchematronContextMatcher
{
    /** @var array<string, Expression> */
    private array $predicates = [];

    public function __construct(
        private readonly ExpressionEvaluator $evaluator,
        private readonly XPathParser $parser = new XPathParser(),
    ) {
    }

    /**
     * @param array<string, mixed> $bindings
     * @return list<DOMNode>
     * @throws \RuntimeException When a predicate cannot be parsed or evaluated.
     */
    public function match(
        string $context,
        DOMXPath $xpath,
        DOMDocument $document,
        array $bindings,
    ): array {
        $nodes = [];
        foreach ($this->alternatives($context) as $alternative) {
            $found = $this->walk($alternative, $xpath, $document, $bindings);
            foreach ($found as $node) {
                if (!in_array($node, $nodes, true)) {
                    $nodes[] = $node;
                }
            }
        }
        return $nodes;
    }

    /**
     * @param array<string, mixed> $bindings
     * @return list<DOMNode>
     */
    private function walk(
        string $pattern,
        DOMXPath $xpath,
        DOMDocument $document,
        array $bindings,
    ): array {
        $anywhere = !str_starts_with($pattern, '/');
        $steps = $this->steps($pattern);
        $current = [$document];
        $descend = $anywhere;
        foreach ($steps as $step) {
            if ($step === '') {
                // An empty step is the second / of // .
                $descend = true;
                continue;
            }
            $current = $this->step($step, $current, $descend, $xpath, $bindings);
            $descend = false;
        }
        return $current;
    }

    /**
     * @param list<DOMNode> $from
     * @param array<string, mixed> $bindings
     * @return list<DOMNode>
     */
    private function step(
        string $step,
        array $from,
        bool $descend,
        DOMXPath $xpath,
        array $bindings,
    ): array {
        [$name, $predicates] = $this->splitStep($step);
        $axis = $descend ? 'descendant-or-self::node()/' : '';
        $found = [];
        foreach ($from as $node) {
            $selected = @$xpath->query($axis . $name, $node);
            if ($selected === false) {
                // Never an empty match: the rule is reported as not checked.
                throw new EvaluationException(
                    'Cannot select ' . $axis . $name
                );
            }
            foreach ($selected as $candidate) {
                if ($candidate instanceof DOMNode
                    && !in_array($candidate, $found, true)
                    && $this->passes($predicates, $candidate, $xpath, $bindings)
                ) {
                    $found[] = $candidate;
                }
            }
        }
        return $found;
    }

    /**
     * @param list<string> $predicates
     * @param array<string, mixed> $bindings
     */
    private function passes(
        array $predicates,
        DOMNode $node,
        DOMXPath $xpath,
        array $bindings,
    ): bool {
        foreach ($predicates as $predicate) {
            if (!$this->test($predicate, $node, $xpath, $bindings)) {
                return false;
            }
        }
        return true;
    }

    /**
     * One predicate: by the XPath 2.0 evaluator, or, when its parser does not
     * read the predicate and it holds no variable, by libxml where it is
     * valid XPath 1.0.
     *
     * @param array<string, mixed> $bindings
     * @throws \RuntimeException
     */
    private function test(
        string $predicate,
        DOMNode $node,
        DOMXPath $xpath,
        array $bindings,
    ): bool {
        try {
            $this->predicates[$predicate] ??= $this->parser->parse($predicate);
        } catch (\RuntimeException $e) {
            // The string 'true' or 'false' when valid, false when it is not.
            $native = str_contains($predicate, '$')
                ? false
                : @$xpath->evaluate(
                    'string(boolean(' . $predicate . '))',
                    $node
                );
            if ($native === 'true' || $native === 'false') {
                return $native === 'true';
            }
            throw $e;
        }
        return $this->evaluator->evaluateBool(
            $this->predicates[$predicate],
            $xpath,
            $node,
            $bindings
        );
    }

    /**
     * A step is a name and its [predicates].
     *
     * @return array{0: string, 1: list<string>}
     */
    private function splitStep(string $step): array
    {
        $predicates = [];
        $depth = 0;
        $quote = '';
        $nameLength = null;
        $from = 0;
        foreach (str_split($step) as $i => $char) {
            if ($quote !== '') {
                $quote = $char === $quote ? '' : $quote;
            } elseif ($char === '"' || $char === "'") {
                $quote = $char;
            } elseif ($char === '[') {
                if ($depth++ === 0) {
                    $nameLength ??= $i;
                    $from = $i + 1;
                }
            } elseif ($char === ']' && --$depth === 0) {
                $predicates[] = substr($step, $from, $i - $from);
            }
        }
        return [trim(substr($step, 0, $nameLength ?? strlen($step))), $predicates];
    }

    /**
     * The steps of a path: split at each / outside a predicate or quote.
     *
     * @return list<string>
     */
    private function steps(string $pattern): array
    {
        return $this->splitTopLevel($pattern, '/', true);
    }

    /**
     * The alternatives of a union, outer brackets removed.
     *
     * @return list<string>
     */
    private function alternatives(string $context): array
    {
        $alternatives = [];
        foreach ($this->splitTopLevel($context, '|', false) as $part) {
            $part = trim($part);
            if (str_starts_with($part, '(') && str_ends_with($part, ')')
                && $this->enclosing($part)
            ) {
                array_push(
                    $alternatives,
                    ...$this->alternatives(substr($part, 1, -1))
                );
                continue;
            }
            $grouped = $this->groupWithPredicates($part);
            if ($grouped !== null) {
                // (A | B)[p] is A[p] | B[p].
                foreach ($this->alternatives($grouped[0]) as $inner) {
                    $alternatives[] = $inner . $grouped[1];
                }
                continue;
            }
            if ($part !== '') {
                $alternatives[] = $part;
            }
        }
        return $alternatives;
    }

    /**
     * (A | B)[p][q]: the text inside the group and the predicates after it,
     * or null when the part is not a group followed only by predicates.
     *
     * @return array{0: string, 1: string}|null
     */
    private function groupWithPredicates(string $part): ?array
    {
        if (!str_starts_with($part, '(')) {
            return null;
        }
        foreach ($this->bracketSteps($part) as $i => $step) {
            if (!$this->closesToTop($step)) {
                continue;
            }
            $rest = substr($part, $i + 1);
            return $step['char'] === ')' && str_starts_with($rest, '[')
                && str_ends_with($rest, ']')
                ? [substr($part, 1, $i - 1), $rest]
                : null;
        }
        return null;
    }

    /** Whether the first ( closes at the last character. */
    private function enclosing(string $part): bool
    {
        $last = strlen($part) - 1;
        foreach ($this->bracketSteps($part) as $i => $step) {
            if ($i < $last && $this->closesToTop($step)) {
                return false;
            }
        }
        return true;
    }

    /**
     * @return list<string>
     */
    private function splitTopLevel(
        string $text,
        string $separator,
        bool $keepEmpty,
    ): array {
        $parts = [];
        $current = '';
        foreach ($this->bracketSteps($text) as $step) {
            if (
                !$step['quoted']
                && $step['char'] === $separator
                && $step['before'] === 0
            ) {
                $parts[] = trim($current);
                $current = '';
                continue;
            }
            $current .= $step['char'];
        }
        $parts[] = trim($current);
        // The leading / of an absolute path gives one empty first part.
        return $keepEmpty && $parts[0] === ''
            ? array_slice($parts, 1)
            : $parts;
    }

    /**
     * @param array{char: string, before: int, after: int, quoted: bool} $step
     */
    private function closesToTop(array $step): bool
    {
        return !$step['quoted']
            && ($step['char'] === ')' || $step['char'] === ']')
            && $step['after'] === 0;
    }

    /**
     * Each character with its bracket depth before and after it. Quoted
     * text, its quotes included, never changes the depth.
     *
     * @return list<array{char: string, before: int, after: int, quoted: bool}>
     */
    private function bracketSteps(string $text): array
    {
        $steps = [];
        $depth = 0;
        $quote = '';
        foreach (str_split($text) as $char) {
            $before = $depth;
            $quoted = $quote !== '';
            if ($quoted) {
                $quote = $char === $quote ? '' : $quote;
            } elseif ($char === '"' || $char === "'") {
                $quote = $char;
                $quoted = true;
            } elseif ($char === '(' || $char === '[') {
                $depth++;
            } elseif ($char === ')' || $char === ']') {
                $depth--;
            }
            $steps[] = [
                'char' => $char,
                'before' => $before,
                'after' => $depth,
                'quoted' => $quoted,
            ];
        }
        return $steps;
    }
}
