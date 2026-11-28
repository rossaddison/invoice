<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Invoice\Family\Widget\FamilyListWidget;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The Dwelling Generator button sits in the family list's toolbar, in a form of its own that the family checkboxes join,
 * and it only appears while Home Care is switched on. The product generator button is there either way.
 */
#[Test]
final class FamilyListWidgetDwellingButtonTest
{
    private function toolbar(bool $homeCareEnabled): string
    {
        $urlGenerator = TypedMock::of(UrlGeneratorInterface::class);
        $urlGenerator->shouldReceive('generate')->andReturnUsing(static fn (string $name): string => '/invoice/' . $name);
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => $id);

        $widget = (new FamilyListWidget(new CurrentRoute(), $urlGenerator, $translator))
            ->withCsrf('token-1')
            ->withHomeCareEnabled($homeCareEnabled);
        $method = new \ReflectionMethod($widget, 'buildToolbarString');

        return (string) $method->invoke($widget);
    }

    public function theButtonAndItsFormAppearWhileHomeCareIsOn(): void
    {
        $html = $this->toolbar(true);

        Assert::true(str_contains($html, 'id="btn-generate-dwellings"'));
        Assert::true(str_contains($html, 'id="generate-dwellings-form"'));
        // the button joins that form by its id, wherever it sits in the toolbar
        Assert::true(str_contains($html, 'form="generate-dwellings-form"'));
        Assert::true(str_contains($html, '/invoice/family/generateDwellings'));
    }

    public function theFormCarriesTheCsrfToken(): void
    {
        $html = $this->toolbar(true);

        Assert::true(str_contains($html, 'token-1'));
    }

    public function noButtonAndNoFormWhileHomeCareIsOff(): void
    {
        $html = $this->toolbar(false);

        Assert::false(str_contains($html, 'btn-generate-dwellings'));
        Assert::false(str_contains($html, 'generate-dwellings-form'));
        Assert::false(str_contains($html, 'generateDwellings'));
    }

    public function theProductGeneratorButtonIsThereEitherWay(): void
    {
        Assert::true(str_contains($this->toolbar(true), 'id="btn-generate-products"'));
        Assert::true(str_contains($this->toolbar(false), 'id="btn-generate-products"'));
    }

    public function theWidgetDefaultsToHomeCareOff(): void
    {
        $urlGenerator = TypedMock::of(UrlGeneratorInterface::class);
        $urlGenerator->shouldReceive('generate')->andReturn('/x');
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => $id);
        $widget = new FamilyListWidget(new CurrentRoute(), $urlGenerator, $translator);
        $method = new \ReflectionMethod($widget, 'buildToolbarString');

        Assert::false(str_contains((string) $method->invoke($widget), 'btn-generate-dwellings'));
    }
}
