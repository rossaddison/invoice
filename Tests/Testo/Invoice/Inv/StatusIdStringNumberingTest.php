<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\Quote\Quote;
use App\Invoice\Group\GroupRepository;
use App\Invoice\Inv\InvService;
use App\Invoice\Quote\QuoteService;
use ReflectionMethod;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;

/**
 * Browser forms post status_id as a string. The number a draft gets when it
 * is sent (invoice) or saved as draft (quote) must not depend on whether the
 * body carries '2' or 2, which a strict comparison once broke.
 */
#[Test]
final class StatusIdStringNumberingTest
{
    /** @return array{0: GroupRepository, 1: int} */
    private function groups(int $calls): array
    {
        $gR = TypedMock::of(GroupRepository::class);
        $gR->shouldReceive('generateNumber')->times($calls)->andReturn(7);

        return [$gR, 7];
    }

    private function invoice(): Inv
    {
        $inv = new Inv();
        $inv->setId(5);

        return $inv;
    }

    private function quote(): Quote
    {
        $quote = new Quote();
        $quote->setId(5);

        return $quote;
    }

    private function numberInvoice(Inv $inv, array $body, int $calls): void
    {
        [$gR] = $this->groups($calls);
        $service = (new \ReflectionClass(InvService::class))
            ->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(InvService::class, 'assignInvoiceNumberIfNeeded');
        $method->invoke($service, $inv, $body, $gR);
    }

    private function numberQuote(Quote $quote, array $body, int $calls): void
    {
        [$gR] = $this->groups($calls);
        $service = (new \ReflectionClass(QuoteService::class))
            ->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(QuoteService::class, 'numberADraft');
        $method->invoke($service, $quote, $body, $gR);
    }

    public function aStringStatusOfSentGivesAnInvoiceItsNumber(): void
    {
        $inv = $this->invoice();
        $this->numberInvoice($inv, ['status_id' => '2', 'group_id' => '1'], 1);

        Assert::same($inv->getNumber(), '7');
    }

    public function anIntegerStatusOfSentGivesAnInvoiceItsNumber(): void
    {
        $inv = $this->invoice();
        $this->numberInvoice($inv, ['status_id' => 2, 'group_id' => 1], 1);

        Assert::same($inv->getNumber(), '7');
    }

    public function aDraftInvoiceStaysUnnumbered(): void
    {
        $inv = $this->invoice();
        $this->numberInvoice($inv, ['status_id' => '1', 'group_id' => '1'], 0);

        Assert::same(strlen($inv->getNumber() ?? ''), 0);
    }

    public function aStringStatusOfDraftGivesAQuoteItsNumber(): void
    {
        $quote = $this->quote();
        $this->numberQuote($quote, ['status_id' => '1', 'group_id' => '1'], 1);

        Assert::same($quote->getNumber(), '7');
    }

    public function aSentQuoteIsNotNumberedAsADraft(): void
    {
        $quote = $this->quote();
        $this->numberQuote($quote, ['status_id' => '2', 'group_id' => '1'], 0);

        Assert::same(strlen($quote->getNumber() ?? ''), 0);
    }
}
