<?php

declare(strict_types=1);

namespace Tests\Testo\Widget\DataView;

use App\Widget\DataView\PageSize\SliderPageSize;
use LogicException;
use ReflectionClass;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Yii\DataView\PageSize\PageSizeContext;

/**
 * The page size slider steps over the sizes the constraint lists (here 1, 3, 5, 25, 50, 100, 250), so the distance
 * between steps need not be equal. The size in effect is always one of the steps.
 */
#[Test]
final class SliderPageSizeTest
{
    private const SIZES = [1, 3, 5, 25, 50, 100, 250];

    /**
     * @param array<array-key, mixed>|bool|int $constraint
     */
    private function context(int $current = 25, array|bool|int $constraint = self::SIZES): PageSizeContext
    {
        // the constructor is internal to yiisoft/yii-dataview (the list view builds the context), so it is called through
        // reflection; that also lets the tests pass constraints a list view would not, such as unsorted or non-positive sizes
        return (new ReflectionClass(PageSizeContext::class))->newInstance(
            $current,
            10,
            $constraint,
            '/inv/index?pagesize=' . PageSizeContext::URL_PLACEHOLDER,
            '/inv/index',
        );
    }

    private function widget(int $current = 25, array|bool|int $constraint = self::SIZES): SliderPageSize
    {
        return (new SliderPageSize())->withContext($this->context($current, $constraint));
    }

    public function itRendersARangeInputWithOneStepPerSize(): void
    {
        $html = $this->widget(25)->render();

        Assert::true(str_contains($html, 'type="range"'));
        Assert::true(str_contains($html, 'min="0"'));
        Assert::true(str_contains($html, 'max="6"'));
        Assert::true(str_contains($html, 'step="1"'));
        Assert::true(str_contains($html, 'data-page-sizes="1,3,5,25,50,100,250"'));
    }

    public function theThumbSitsOnTheStepOfTheCurrentSize(): void
    {
        // 25 is the fourth size, so the position is 3
        Assert::true(str_contains($this->widget(25)->render(), 'value="3"'));
        Assert::true(str_contains($this->widget(250)->render(), 'value="6"'));
        Assert::true(str_contains($this->widget(1)->render(), 'value="0"'));
    }

    public function theCurrentSizeIsShownInAnOutputBesideTheSlider(): void
    {
        Assert::true(str_contains($this->widget(50)->render(), '<output>50</output>'));
    }

    public function aCurrentSizeOutsideTheConstraintIsAddedAsAStep(): void
    {
        $html = $this->widget(10)->render();

        Assert::true(str_contains($html, 'data-page-sizes="1,3,5,10,25,50,100,250"'));
        Assert::true(str_contains($html, 'max="7"'));
        // 10 is the fourth size once added
        Assert::true(str_contains($html, 'value="3"'));
    }

    public function sizesAreSortedAndDuplicatesAndNonPositiveSizesAreDropped(): void
    {
        $html = $this->widget(25, [100, 3, 25, 3, 0, -5, 250, 1])->render();

        Assert::true(str_contains($html, 'data-page-sizes="1,3,25,100,250"'));
    }

    public function itCarriesTheUrlsTheScriptNeeds(): void
    {
        $html = $this->widget()->render();

        Assert::true(str_contains($html, 'data-default-page-size="10"'));
        Assert::true(str_contains($html, 'data-default-url="/inv/index"'));
        Assert::true(str_contains($html, 'data-url-pattern="/inv/index?pagesize=' . PageSizeContext::URL_PLACEHOLDER . '"'));
    }

    public function itRendersNothingWhenTheSizeCannotBeChosen(): void
    {
        Assert::same($this->widget(10, PageSizeContext::FIXED_VALUE)->render(), '');
        Assert::same($this->widget(10, PageSizeContext::ANY_VALUE)->render(), '');
        Assert::same($this->widget(10, 100)->render(), '');
        Assert::same($this->widget(10, [])->render(), '');
        Assert::same($this->widget(10, [10])->render(), '');
        // two entries of which only one is usable are still one size to choose from
        Assert::same($this->widget(10, [10, 0])->render(), '');
    }

    public function inlineJavaScriptIsTheDefault(): void
    {
        $html = $this->widget()->render();

        Assert::true(str_contains($html, 'oninput='));
        Assert::true(str_contains($html, 'onchange='));
        Assert::false(str_contains($html, SliderPageSize::DELEGATED_MARKER));
    }

    public function theInlineHandlerReloadsOnReleaseAndNotWhileDragging(): void
    {
        $html = $this->widget()->render();

        // dragging only moves the number; the location is set by onchange, which fires on release
        Assert::true(preg_match('/oninput="[^"]*location/', $html) === 0);
        Assert::true(preg_match('/onchange="[^"]*window\.location\.href/', $html) === 1);
        Assert::true(str_contains($html, PageSizeContext::URL_PLACEHOLDER));
    }

    public function withoutInlineJavaScriptItIsMarkedForTheDelegatedScript(): void
    {
        $html = $this->widget()->useInlineJs(false)->render();

        Assert::true(str_contains($html, SliderPageSize::DELEGATED_MARKER));
        Assert::false(str_contains($html, 'onchange='));
        Assert::false(str_contains($html, 'oninput='));
    }

    public function theAriaLabelIsSetUnlessTheCallerGaveOne(): void
    {
        Assert::true(str_contains($this->widget()->render(), 'aria-label="Items per page"'));
        Assert::true(str_contains($this->widget()->ariaLabel('Zeilen')->render(), 'aria-label="Zeilen"'));
        Assert::false(str_contains($this->widget()->ariaLabel(null)->render(), 'aria-label'));
        Assert::true(str_contains(
            $this->widget()->attributes(['aria-label' => 'Mine'])->render(),
            'aria-label="Mine"',
        ));
    }

    public function attributesCanBeReplacedOrAdded(): void
    {
        $replaced = $this->widget()->attributes(['class' => 'one'])->addAttributes(['id' => 'size'])->render();

        Assert::true(str_contains($replaced, 'class="one"'));
        Assert::true(str_contains($replaced, 'id="size"'));
        Assert::true(str_contains($this->widget()->containerAttributes(['class' => 'box'])->render(), '<div class="box">'));
        Assert::true(str_contains($this->widget()->outputAttributes(['class' => 'num'])->render(), '<output class="num">'));
    }

    public function theMethodsReturnNewInstances(): void
    {
        $widget = $this->widget();

        Assert::true($widget !== $widget->useInlineJs(false));
        Assert::true($widget !== $widget->ariaLabel('x'));
        Assert::true($widget !== $widget->attributes([]));
        Assert::true($widget !== $widget->addAttributes([]));
        // the original still renders inline JavaScript
        $widget->useInlineJs(false);
        Assert::true(str_contains($widget->render(), 'onchange='));
    }

    public function withoutThePopoverTheSliderIsAlwaysOnShow(): void
    {
        $html = $this->widget()->render();

        Assert::false(str_contains($html, 'popover'));
        Assert::false(str_contains($html, '<button'));
    }

    public function withThePopoverAButtonShowingTheSizeOpensAPanelHoldingTheSlider(): void
    {
        $html = $this->widget(50)->popover(true, 'size-pop')->render();

        // a button inside a form submits it unless it says it is a plain button
        Assert::true(preg_match('/<button [^>]*type="button"[^>]*>50<\/button>/', $html) === 1);
        Assert::true(preg_match('/<button [^>]*popovertarget="size-pop"/', $html) === 1);
        Assert::true(str_contains($html, '<div id="size-pop" popover>'));
        // the slider and its read-out are inside the panel, in that order, so the script finds the read-out beside the slider
        Assert::true(preg_match('/<div id="size-pop" popover><input type="range".*><output>50<\/output><\/div>/', $html) === 1);
    }

    public function theButtonSaysWhatItIsFor(): void
    {
        $html = $this->widget(50)->popover()->render();

        Assert::true(str_contains($html, 'aria-label="Items per page: 50"'));
        Assert::false(str_contains($this->widget(50)->ariaLabel(null)->popover()->render(), 'Items per page: 50'));
    }

    public function thePopoverHasADefaultIdThatCanBeChanged(): void
    {
        Assert::true(str_contains($this->widget()->popover()->render(), 'popovertarget="page-size-popover"'));
        Assert::true(str_contains($this->widget()->popover(true, 'x')->render(), 'id="x"'));
    }

    public function thePopoverCanBeSwitchedOffAgain(): void
    {
        Assert::false(str_contains($this->widget()->popover()->popover(false)->render(), 'popover'));
    }

    public function theButtonAndThePanelTakeTheirOwnAttributes(): void
    {
        $html = $this->widget()
            ->popover()
            ->toggleAttributes(['class' => 'btn'])
            ->popoverAttributes(['class' => 'pop'])
            ->render();

        Assert::true(str_contains($html, 'class="btn"'));
        Assert::true(str_contains($html, 'class="pop"'));
    }

    public function theSliderInAPanelStillHasItsHandlers(): void
    {
        $inline = $this->widget()->popover()->render();
        $delegated = $this->widget()->popover()->useInlineJs(false)->render();

        Assert::true(str_contains($inline, 'onchange='));
        Assert::true(str_contains($delegated, SliderPageSize::DELEGATED_MARKER));
    }

    public function renderingWithoutAContextIsALogicError(): void
    {
        $thrown = null;
        try {
            (new SliderPageSize())->render();
        } catch (LogicException $e) {
            $thrown = $e;
        }

        Assert::true($thrown instanceof LogicException);
    }
}
