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
        Assert::same(DisplayLogin::providerIconClass('virtual_admin_1'), null);
        Assert::same(DisplayLogin::providerIconClass('github_admin_1'), null);
        Assert::same(DisplayLogin::providerIconClass('google'), null);
    }

    #[Test]
    public function socialLoginsGetTheirProviderIcon(): void
    {
        Assert::same(
            DisplayLogin::providerIconClass('facebook64738329name'),
            'bi bi-facebook',
        );
        Assert::same(
            DisplayLogin::providerIconClass('github123g'),
            'bi bi-github',
        );
        Assert::same(
            DisplayLogin::providerIconClass('google9876'),
            'bi bi-google',
        );
    }
}
