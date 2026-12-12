<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareInvitation;

use App\Invoice\HomeCareInvitation\MobileNumber;
use Testo\Assert;
use Testo\Test;

#[Test]
final class MobileNumberTest
{
    public function aNationalNumberGetsTheUkCountryCode(): void
    {
        Assert::same(MobileNumber::toInternational('01632 960123'), '+441632960123');
        Assert::same(MobileNumber::toInternational(' (01632) 960-123 '), '+441632960123');
    }

    public function anInternationalNumberIsKept(): void
    {
        Assert::same(MobileNumber::toInternational('+44 1632 960123'), '+441632960123');
        Assert::same(MobileNumber::toInternational('0044 1632 960123'), '+441632960123');
    }

    public function theZeroInBracketsOfAnInternationalNumberIsDropped(): void
    {
        Assert::same(MobileNumber::toInternational('+44 (0)1632 960123'), '+441632960123'); // sensitive-data-check: ignore
    }

    public function anotherCountryCodeIsKeptWhenWrittenInternationally(): void
    {
        Assert::same(MobileNumber::toInternational('+353 1 555 0123'), '+35315550123');
    }

    public function aDefaultCountryCodeCanBeGiven(): void
    {
        Assert::same(MobileNumber::toInternational('01 555 0123', '353'), '+35315550123');
    }

    public function textThatIsNotANumberIsRefused(): void
    {
        Assert::null(MobileNumber::toInternational(''));
        Assert::null(MobileNumber::toInternational('   '));
        Assert::null(MobileNumber::toInternational('call me'));
        Assert::null(MobileNumber::toInternational('01632 96O123'));
    }

    public function aNumberWithoutALeadingZeroOrPlusIsRefusedBecauseItsCountryIsUnknown(): void
    {
        Assert::null(MobileNumber::toInternational('1632960123'));
    }

    public function aNumberThatIsTooShortOrTooLongIsRefused(): void
    {
        Assert::null(MobileNumber::toInternational('0163 2960'));
        Assert::null(MobileNumber::toInternational('+44 1632 9601234567890'));
    }

    public function lastFourKeepsOnlyTheFinalFourDigits(): void
    {
        Assert::same(MobileNumber::lastFour('+441632960123'), '0123');
        Assert::same(MobileNumber::lastFour('123'), '123');
    }
}
