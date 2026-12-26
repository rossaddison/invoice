<?php

declare(strict_types=1);

namespace Tests\Testo\Auth;

use App\Auth\DisplayLogin;
use Testo\Assert;
use Testo\Test;

final class DisplayLoginTest
{
    #[Test]
    public function chosenLoginHasNoProviderIcon(): void
    {
        foreach ([
            'virtual_admin_1',
            'github_admin_1',
            'google',
            'twitter_fan',
            'govuk-user',
            'ms12',
        ] as $login) {
            Assert::same(DisplayLogin::providerIcon($login), null);
        }
    }

    #[Test]
    public function fontIconProvidersGetTheirIcon(): void
    {
        $expected = [
            'facebook64738329name' => 'bi bi-facebook',
            'github123g' => 'bi bi-github',
            'google9876' => 'bi bi-google',
            'twitter55virtualname' => 'bi bi-twitter',
            'linkedInVirtual Person' => 'bi bi-linkedin',
            'ms1234' => 'bi bi-microsoft',
        ];
        foreach ($expected as $login => $class) {
            $icon = (string) DisplayLogin::providerIcon($login);
            Assert::true(str_contains($icon, $class));
        }
    }

    #[Test]
    public function imageProvidersGetTheirImage(): void
    {
        $expected = [
            'govuk4455' => '/img/govuk-opengraph-image.png',
            'hmrc9988' => '/img/govuk-opengraph-image.png',
            'yxvirtual.user1234' => '/img/yandex-24.jpg',
            'Virtual Person1234' => '/img/vkontakte-24.jpg',
            'fullname unknown5678' => '/img/vkontakte-24.jpg',
        ];
        foreach ($expected as $login => $src) {
            $icon = (string) DisplayLogin::providerIcon($login);
            Assert::true(str_contains($icon, $src));
        }
    }
}
