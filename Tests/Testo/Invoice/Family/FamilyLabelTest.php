<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Invoice\Family\FamilyLabel;
use Testo\Assert;
use Testo\Test;

/** While HomeCare is on a Family is shown as a street; otherwise the labels are unchanged. */
#[Test]
final class FamilyLabelTest
{
    public function homeCareOnSaysStreet(): void
    {
        Assert::same('homecare.street', FamilyLabel::key('family', true));
        Assert::same('homecare.streets', FamilyLabel::key('families', true));
        Assert::same('homecare.street.name', FamilyLabel::key('family.name', true));
        Assert::same('homecare.street.order.back', FamilyLabel::key('street.order.back.to.families', true));
    }

    public function homeCareOffKeepsFamily(): void
    {
        Assert::same('family', FamilyLabel::key('family', false));
        Assert::same('families', FamilyLabel::key('families', false));
    }

    public function unmappedKeysAreUnchanged(): void
    {
        Assert::same('family.comma.list', FamilyLabel::key('family.comma.list', true));
    }
}
