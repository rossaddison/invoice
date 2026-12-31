<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\WindowCleaning;

use App\Invoice\WindowCleaning\FrontPageContact;
use Testo\Assert;
use Testo\Test;

/**
 * The front page's contact details: the web address becomes a link a visitor
 * can follow, the email address a mailto link. Virtual data only.
 */
#[Test]
final class FrontPageContactTest
{
    public function theEmailIsHiddenUnlessTheSettingIsSavedAsZero(): void
    {
        Assert::true(FrontPageContact::emailHidden(''));
        Assert::true(FrontPageContact::emailHidden('1'));
        Assert::false(FrontPageContact::emailHidden('0'));
    }

    public function theVisibleEmailIsEmptyUnlessTheSettingShowsIt(): void
    {
        $email = 'info@example.test';

        Assert::same(FrontPageContact::visibleEmail('0', $email), $email);
        Assert::same(FrontPageContact::visibleEmail('1', $email), '');
        Assert::same(FrontPageContact::visibleEmail('', $email), '');
        Assert::same(FrontPageContact::visibleEmail('0', null), '');
    }

    public function anAddressWithASchemeIsKept(): void
    {
        Assert::same(FrontPageContact::webUrl('https://example.test'), 'https://example.test');
        Assert::same(FrontPageContact::webUrl('http://example.test/page'), 'http://example.test/page');
    }

    public function aBareAddressGetsHttps(): void
    {
        Assert::same(FrontPageContact::webUrl('example.test'), 'https://example.test');
        Assert::same(FrontPageContact::webUrl(' www.example.test '), 'https://www.example.test');
    }

    public function onlyHttpAndHttpsAreLinked(): void
    {
        foreach (['javascript:alert(1)', 'ftp://example.test', 'data:text/html,x', ''] as $web) {
            Assert::same(FrontPageContact::webUrl($web), '');
        }
    }

    public function anEmailAddressBecomesAMailtoLink(): void
    {
        Assert::same(FrontPageContact::mailtoUrl('info@example.test'), 'mailto:info@example.test');
    }

    public function somethingThatIsNotAnEmailAddressIsNotLinked(): void
    {
        Assert::same(FrontPageContact::mailtoUrl('not an address'), '');
        Assert::same(FrontPageContact::mailtoUrl(''), '');
    }
}
