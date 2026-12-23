<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Peppol;

use App\Invoice\Helpers\Peppol\Ast\EvaluationException;
use App\Invoice\Helpers\Peppol\Ast\ExpressionEvaluator;
use App\Invoice\Helpers\Peppol\XPathParser;
use App\Invoice\Peppol\PeppolDemoData;
use App\Invoice\Peppol\PeppolReadiness;
use DOMDocument;
use DOMXPath;
use Testo\Assert;
use Testo\Test;

/**
 * A path may start at a let variable ($quantity/@unitCode), and sum() may
 * end in an xs:decimal(.) step: libxml knows neither.
 */
#[Test]
final class ExpressionEvaluatorVariablePathTest
{
    private DOMDocument $dom;

    private DOMXPath $xpath;

    public function __construct()
    {
        $this->dom = new DOMDocument();
        $this->xpath = new DOMXPath($this->dom);
    }

    private function load(): void
    {
        $this->dom = new DOMDocument();
        $this->dom->loadXML(
            '<r><q unit="C62">2</q><a>1.5</a><a>2.5</a></r>',
        );
        $this->xpath = new DOMXPath($this->dom);
    }

    /**
     * @param array<string, mixed> $bindings
     */
    private function evaluate(string $expression, array $bindings): mixed
    {
        return (new ExpressionEvaluator())->evaluate(
            (new XPathParser())->parse($expression),
            $this->xpath,
            $this->dom->documentElement,
            $bindings,
        );
    }

    public function aPathCanStartAtAVariable(): void
    {
        $this->load();
        $nodes = $this->xpath->query('/r/q');
        $same = $this->evaluate(
            '$quantity/@unit = \'C62\'',
            ['quantity' => $nodes],
        );
        Assert::same($same, true);
    }

    public function aVariableOnItsOwnIsItsValue(): void
    {
        $this->load();
        Assert::same($this->evaluate('$x', ['x' => 'seven']), 'seven');
    }

    public function aVariableThatIsNotBoundIsAnError(): void
    {
        $this->load();
        $failed = false;
        try {
            $this->evaluate('$missing/@unit', []);
        } catch (EvaluationException) {
            $failed = true;
        }
        Assert::true($failed);
    }

    public function aVariableInsideAPathIsAnError(): void
    {
        $this->load();
        $failed = false;
        try {
            $this->evaluate('/r/a[. = $x]', ['x' => '1.5']);
        } catch (EvaluationException) {
            $failed = true;
        }
        Assert::true($failed);
    }

    public function sumAcceptsAClosingDecimalStep(): void
    {
        $this->load();
        Assert::same($this->evaluate('sum(/r/a/xs:decimal(.))', []), 4.0);
    }

    public function everyClientPeppolFieldHasALabel(): void
    {
        $fields = PeppolReadiness::clientPeppolFields();
        Assert::same(
            array_keys($fields),
            array_keys(PeppolDemoData::clientPeppolValues()),
        );
    }
}
