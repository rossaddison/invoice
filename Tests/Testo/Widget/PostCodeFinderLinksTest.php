<?php

declare(strict_types=1);

namespace Tests\Testo\Widget;

use App\Invoice\Client\ClientForm;
use App\Invoice\Company\CompanyForm;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\WindowCleaning\FrontPageContact;
use App\Widget\ClientFormFields;
use App\Widget\CompanyFormFields;
use App\Widget\PostCodeFinderLinks;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Form\Theme\ThemeContainer;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * Above a Post Code input are a link to the Post Code Finder address (the
 * post_code_finder_url setting) and, beside it, a link to the Settings input
 * where that address is changed. Virtual data only.
 */
#[Test]
final class PostCodeFinderLinksTest
{
    private const string CUSTOM = 'https://finder.example.test/postcodes';

    private function translator(): TranslatorInterface
    {
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')
            ->andReturnUsing(static fn (string $id): string => $id);

        return $translator;
    }

    private function widget(string $saved): PostCodeFinderLinks
    {
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')
            ->with(PostCodeFinderLinks::SETTING_KEY)
            ->andReturn($saved);
        $urlGenerator = TypedMock::of(UrlGeneratorInterface::class);
        $urlGenerator->shouldReceive('generate')
            ->andReturnUsing(
                /** @param array<string, string> $query */
                static fn (
                    string $name,
                    array $arguments = [],
                    array $query = [],
                    ?string $hash = null,
                ): string => '/' . $name . '?active=' . ($query['active'] ?? '')
                    . '#' . ($hash ?? ''),
            );

        return new PostCodeFinderLinks(
            $settings,
            $urlGenerator,
            $this->translator(),
        );
    }

    public function anEmptySettingUsesTheRoyalMailDefault(): void
    {
        Assert::same(
            $this->widget('')->finderUrl(),
            'https://www.royalmail.com/find-a-postcode',
        );
        Assert::same(
            $this->widget('  ')->finderUrl(),
            PostCodeFinderLinks::DEFAULT_URL,
        );
    }

    public function aSavedAddressIsUsed(): void
    {
        Assert::same($this->widget(self::CUSTOM)->finderUrl(), self::CUSTOM);
    }

    public function theWordsPostCodeFinderAreTheLinkToTheFinder(): void
    {
        $html = $this->widget(self::CUSTOM)->links();

        Assert::true(str_contains(
            $html,
            '<a href="' . self::CUSTOM . '" target="_blank"',
        ));
        // a new tab, which cannot reach back into this page
        Assert::true(str_contains($html, 'rel="noopener noreferrer"'));
        Assert::true(str_contains($html, '>post.code.finder</a>'));
    }

    public function theSettingsLinkUsesTheHashArgumentNotAConcatenation(): void
    {
        $widget = $this->widget('');

        Assert::same(
            $widget->settingsUrl(),
            '/setting/tabIndex?active=location#post_code_setting',
        );
        Assert::same(PostCodeFinderLinks::INPUT_ID, 'post_code_setting');
        Assert::true(str_contains(
            $widget->links(),
            'href="/setting/tabIndex?active=location#post_code_setting"',
        ));
    }

    public function theSettingsLinkIsAnEmojiWithATitle(): void
    {
        $html = $this->widget('')->links();

        Assert::true(str_contains($html, '⚙️'));
        Assert::true(str_contains($html, 'title="post.code.finder.change"'));
        Assert::true(str_contains($html, 'aria-label="post.code.finder.change"'));
    }

    public function theLinksAreOneLineOutsideAnyLabel(): void
    {
        $html = $this->widget('')->links();

        Assert::true(str_starts_with($html, '<div class="mb-1">'));
        Assert::false(str_contains($html, '<label'));
    }

    public function onlyAWebAddressIsLinked(): void
    {
        foreach (['javascript:alert(1)', 'ftp://x.example.test/a', 'not a url'] as $bad) {
            $widget = $this->widget($bad);
            $html = $widget->links();

            Assert::same($widget->finderUrl(), '');
            // no link to the finder, only the plain words and the settings link
            Assert::false(str_contains($html, $bad));
            Assert::false(str_contains($html, 'target="_blank"'));
            Assert::true(str_contains($html, 'post.code.finder <a'));
        }
    }

    public function theClientZipFieldDrawsTheLinksAboveItsInput(): void
    {
        $links = $this->widget('')->links();
        $fields = new ClientFormFields($this->translator());

        $html = $fields->clientTextField(new ClientForm(), 'client_zip', 'zip', false, $links);

        $label = (int) strpos($html, '</label>');
        $finder = (int) strpos($html, 'target="_blank"');
        $input = (int) strpos($html, '<input');
        // label first, then the links, then the input
        Assert::true($label > 0 && $finder > $label && $input > $finder);
        // the label itself is plain text
        Assert::true(str_contains($html, '>zip</label>'));
    }

    public function theCompanyZipFieldDrawsTheLinksAboveItsInput(): void
    {
        $links = $this->widget('')->links();
        $fields = new CompanyFormFields($this->translator());

        $html = $fields->companyTextField(new CompanyForm(), 'zip', 'zip', false, $links);

        $label = (int) strpos($html, '</label>');
        $finder = (int) strpos($html, 'target="_blank"');
        $input = (int) strpos($html, '<input');
        Assert::true($label > 0 && $finder > $label && $input > $finder);
        Assert::true(str_contains($html, '>zip</label>'));
    }

    public function theFloatingLabelThemeDoesNotPutTheLabelOverTheLinks(): void
    {
        $themes = [
            'default' => [
                'containerClass' => 'form-floating mb-3',
                'template' => '{input}{label}{hint}{error}',
            ],
            'bootstrap5-vertical' => [
                'containerClass' => 'mb-3',
                'template' => "{label}\n{input}\n{hint}\n{error}",
            ],
        ];
        ThemeContainer::initialize($themes, 'default');
        $links = $this->widget('')->links();
        $fields = new ClientFormFields($this->translator());

        $html = $fields->clientTextField(new ClientForm(), 'client_zip', 'zip', false, $links);
        ThemeContainer::initialize();

        Assert::false(str_contains($html, 'form-floating'));
        Assert::true(strpos($html, '</label>') < strpos($html, '<input'));
    }
    public function theCompanyEmailInputHasTheIdTheSettingLinksTo(): void
    {
        $fields = new CompanyFormFields($this->translator());

        $html = $fields->companyEmailField(new CompanyForm());

        Assert::true(str_contains($html, 'id="' . FrontPageContact::COMPANY_EMAIL_ID . '"'));
    }

    public function withoutLinksTheFieldHasNoFinder(): void
    {
        $fields = new ClientFormFields($this->translator());

        $html = $fields->clientTextField(new ClientForm(), 'client_zip', 'zip', false);

        Assert::true(str_contains($html, '>zip</label>'));
        Assert::false(str_contains($html, 'target="_blank"'));
    }
}
