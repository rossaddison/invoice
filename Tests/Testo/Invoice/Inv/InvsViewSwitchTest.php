<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Invoice\Inv\Widget\InvsViewSwitch;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The Table / Cards switch above the invoice index.
 */
#[Test]
final class InvsViewSwitchTest
{
    /** @param array<string, string> $query */
    private function html(bool $cardView, array $query): string
    {
        /** @var UrlGeneratorInterface&m\MockInterface $urls */
        $urls = m::mock(UrlGeneratorInterface::class);
        $urls->shouldReceive('generate')->with('inv/index', [], m::type('array'))->andReturnUsing(
            static fn (string $name, array $args, array $q): string => '/inv/index?' . http_build_query($q),
        );
        /** @var TranslatorInterface&m\MockInterface $t */
        $t = m::mock(TranslatorInterface::class);
        $t->shouldReceive('translate')->andReturnUsing(
            static fn (string $key): string => $key === 'homecare.view.cards' ? 'Cards' : 'Table',
        );
        return InvsViewSwitch::html($cardView, $urls, $query, $t);
    }

    public function theCurrentViewIsMarkedActiveAndPressed(): void
    {
        $cards = $this->html(true, []);
        Assert::same(substr_count($cards, 'aria-pressed="true"'), 1);
        Assert::true(strpos($cards, 'Table') < strpos($cards, 'btn-primary active'));

        $table = $this->html(false, []);
        Assert::same(substr_count($table, 'aria-pressed="true"'), 1);
        Assert::true(strpos($table, 'btn-primary active') < strpos($table, 'Cards'));
    }

    public function eachSideLinksToTheSameIndexWithItsViewAndKeepsTheFilters(): void
    {
        $html = $this->html(false, ['filterClient' => '7', 'page' => '3', 'view' => 'table']);

        Assert::true(str_contains($html, 'href="/inv/index?view=cards&amp;filterClient=7"'));
        Assert::true(str_contains($html, 'href="/inv/index?view=table&amp;filterClient=7"'));
    }

    public function thePageNumberIsDroppedBecauseTheTwoViewsDoNotPageAlike(): void
    {
        $html = $this->html(true, ['page' => '3']);

        Assert::false(str_contains($html, 'page='));
    }
}
