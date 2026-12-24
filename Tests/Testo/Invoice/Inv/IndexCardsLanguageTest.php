<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Invoice\Inv\PullPointMap;
use App\Invoice\Inv\PullPointMapDownload;
use RuntimeException;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Router\FastRoute\UrlGenerator;
use Yiisoft\Router\Group;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;
use Yiisoft\Router\RouteCollection;
use Yiisoft\Router\RouteCollector;

/**
 * Every route is under `/{_language}`, and the controller's own URL generator is the concrete FastRoute one, which has no
 * default for it. The card view's pull point map address must therefore carry `_language`, or the page fails with
 * "Route inv/pullPointMap expects at least argument values for [_language]".
 */
#[Test]
final class IndexCardsLanguageTest
{
    private function generator(): UrlGenerator
    {
        $collector = new RouteCollector();
        $collector->addRoute(new Group('/{_language}')->routes(
            new Get('/inv/pullPointMap')->name('inv/pullPointMap'),
        ));

        return new UrlGenerator(new RouteCollection($collector));
    }

    public function theMapAddressCarriesTheLanguageAndTheFilter(): void
    {
        $download = PullPointMapDownload::forMap(
            $this->generator(),
            'de',
            ['filterStatus' => '2'],
            new PullPointMap([], 2),
        );

        Assert::same($download->url, '/de/inv/pullPointMap?filterStatus=2');
        Assert::same($download->withGps, 0);
        Assert::same($download->withoutGps, 2);
    }

    public function withoutTheLanguageTheConcreteGeneratorFails(): void
    {
        $thrown = null;
        try {
            $this->generator()->generate('inv/pullPointMap');
        } catch (RuntimeException $e) {
            $thrown = $e;
        }

        Assert::true($thrown instanceof RuntimeException);
        Assert::true(str_contains($thrown->getMessage(), '_language'));
    }
}
