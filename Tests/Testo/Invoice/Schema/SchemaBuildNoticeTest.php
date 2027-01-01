<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Schema;

use App\Invoice\Schema\SchemaBuildNotice;
use Testo\Assert;
use Testo\Test;

#[Test]
final class SchemaBuildNoticeTest
{
    public function anyTruthyValueSwitchesItOnAsTheSchemaProviderDoes(): void
    {
        Assert::true(SchemaBuildNotice::isOn(['BUILD_DATABASE' => 'true']));
        Assert::true(SchemaBuildNotice::isOn(['BUILD_DATABASE' => '1']));
        Assert::false(SchemaBuildNotice::isOn(['BUILD_DATABASE' => '']));
        Assert::false(SchemaBuildNotice::isOn(['BUILD_DATABASE' => '0']));
        Assert::false(SchemaBuildNotice::isOn([]));
        Assert::true(SchemaBuildNotice::isOn(['BUILD_DATABASE' => true]));
        Assert::false(SchemaBuildNotice::isOn(['BUILD_DATABASE' => false]));
    }

    public function itIsEmptyWhenOffOrForAGuest(): void
    {
        $on = ['BUILD_DATABASE' => 'true'];
        Assert::same(SchemaBuildNotice::html([], true, 'm', 'l', 't', 1.0), '');
        Assert::same(SchemaBuildNotice::html($on, false, 'm', 'l', 't', 1.0), '');
    }

    public function itShowsTheMessageTheTimeAndTheOverlayText(): void
    {
        $html = SchemaBuildNotice::html(
            ['BUILD_DATABASE' => 'true'],
            true,
            'Schema <on>',
            'Please wait',
            'Seconds:',
            4.26,
        );

        Assert::true(str_contains($html, 'id="schema-build-notice"'));
        Assert::true(str_contains($html, 'Schema &lt;on&gt; Seconds: 4.3'));
        Assert::true(str_contains($html, 'data-loading-text="Please wait"'));
    }
}
