<?php

declare(strict_types=1);

namespace Tests\Testo\Widget;

use App\Invoice\Client\ClientForm;
use App\Invoice\Company\CompanyForm;
use App\Invoice\Setting\SettingRepository;
use App\Widget\ClientFormFields;
use App\Widget\CompanyFormFields;
use App\Widget\PostCodeFinderLabel;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The Post Code label carries a link to the Post Code Finder address (the
 * post_code_finder_url setting) and, beside it, a link to the Settings input
 * where that address is changed. Virtual data only.
 */
#[Test]
final class PostCodeFinderLabelTest
{
    private const string CUSTOM = 'https://finder.example.test/postcodes';

    private function translator(): TranslatorInterface
    {
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')
            ->andReturnUsing(static fn (string $id): string => $id);

        return $translator;
    }

    private function widget(string $saved): PostCodeFinderLabel
    {
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')
            ->with(PostCodeFinderLabel::SETTING_KEY)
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

        return new PostCodeFinderLabel(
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
            PostCodeFinderLabel::DEFAULT_URL,
        );
    }

    public function aSavedAddressIsUsed(): void
    {
        Assert::same($this->widget(self::CUSTOM)->finderUrl(), self::CUSTOM);
    }

    public function theLabelTextIsTheLinkToTheFinder(): void
    {
        $html = $this->widget(self::CUSTOM)->label('Postcode');

        Assert::true(str_contains(
            $html,
            '<a href="' . self::CUSTOM . '" target="_blank"',
        ));
        Assert::true(str_contains($html, 'rel="noopener noreferrer"'));
        Assert::true(str_contains($html, '>Postcode</a>'));
    }

    public function theSettingsLinkUsesTheHashArgumentNotAConcatenation(): void
    {
        $widget = $this->widget('');

        Assert::same(
            $widget->settingsUrl(),
            '/setting/tabIndex?active=location#post_code_setting',
        );
        Assert::same(PostCodeFinderLabel::INPUT_ID, 'post_code_setting');
        Assert::true(str_contains(
            $widget->label('Postcode'),
            'href="/setting/tabIndex?active=location#post_code_setting"',
        ));
    }

    public function theSettingsLinkIsAnEmojiWithATitle(): void
    {
        $html = $this->widget('')->label('Postcode');

        Assert::true(str_contains($html, '⚙️'));
        Assert::true(str_contains($html, 'title="post.code.finder.change"'));
        Assert::true(str_contains($html, 'aria-label="post.code.finder.change"'));
    }

    public function onlyAWebAddressIsLinked(): void
    {
        foreach (['javascript:alert(1)', 'ftp://x.example.test/a', 'not a url'] as $bad) {
            $widget = $this->widget($bad);

            Assert::same($widget->finderUrl(), '');
            // no link to the finder, only the plain text and the settings link
            Assert::false(str_contains($widget->label('Postcode'), $bad));
            Assert::true(str_contains($widget->label('Postcode'), 'Postcode '));
        }
    }

    public function theLabelTextIsEncoded(): void
    {
        $html = $this->widget('javascript:x')->label('<b>Post</b>');

        Assert::false(str_contains($html, '<b>'));
        Assert::true(str_contains($html, '&lt;b&gt;Post&lt;/b&gt;'));
    }

    public function theClientZipFieldShowsTheLabelHtmlUnencoded(): void
    {
        $label = $this->widget('')->label('zip');
        $fields = new ClientFormFields($this->translator());

        $html = $fields->clientTextField(new ClientForm(), 'client_zip', 'zip', false, $label);

        Assert::true(str_contains($html, 'target="_blank"'));
        Assert::false(str_contains($html, '&lt;a '));
    }

    public function theCompanyZipFieldShowsTheLabelHtmlUnencoded(): void
    {
        $label = $this->widget('')->label('zip');
        $fields = new CompanyFormFields($this->translator());

        $html = $fields->companyTextField(new CompanyForm(), 'zip', 'zip', false, $label);

        Assert::true(str_contains($html, 'target="_blank"'));
        Assert::false(str_contains($html, '&lt;a '));
    }

    public function withoutLabelHtmlTheFieldKeepsItsTranslatedLabel(): void
    {
        $fields = new ClientFormFields($this->translator());

        $html = $fields->clientTextField(new ClientForm(), 'client_zip', 'zip', false);

        Assert::true(str_contains($html, '>zip</label>'));
        Assert::false(str_contains($html, 'target="_blank"'));
    }
}
