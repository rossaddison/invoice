<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Invoice\Family\FamilySortParameterProvider;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Yii\DataView\Url\UrlParameterProviderInterface;
use Yiisoft\Yii\DataView\Url\UrlParameterType;

/** The grid must be told the settled sort, not the raw query value. */
#[Test]
final class FamilySortParameterProviderTest
{
    private function provider(): FamilySortParameterProvider
    {
        $inner = new class implements UrlParameterProviderInterface {
            #[\Override]
            public function get(string $name, UrlParameterType $type): ?string
            {
                return 'inner-' . $name;
            }
        };
        return new FamilySortParameterProvider($inner, '-street_sort_order,id');
    }

    public function sortQueryValueIsTheSettledSort(): void
    {
        $got = $this->provider()->get('sort', UrlParameterType::Query);
        Assert::same($got, '-street_sort_order,id');
    }

    public function otherParametersComeFromTheInnerProvider(): void
    {
        $got = $this->provider()->get('page', UrlParameterType::Query);
        Assert::same($got, 'inner-page');
        $path = $this->provider()->get('sort', UrlParameterType::Path);
        Assert::same($path, 'inner-sort');
    }
}
