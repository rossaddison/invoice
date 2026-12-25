<?php

declare(strict_types=1);

namespace Tests\Testo\Auth;

use App\Auth\DisplayLogin;
use Testo\Assert;
use Testo\Test;

final class DisplayLoginTest
{
    #[Test]
    public function chosenLoginKeepsItsDigits(): void
    {
        Assert::same(DisplayLogin::of('virtual_admin_1'), 'virtual_admin_1');
    }

    #[Test]
    public function socialLoginsHideTheProviderId(): void
    {
        Assert::same(DisplayLogin::of('facebook64738329name'), 'facebookname');
        Assert::same(DisplayLogin::of('github123g'), 'githubg');
        Assert::same(DisplayLogin::of('google9876'), 'google');
    }
}
