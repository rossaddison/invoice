<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareInvitation;

use App\Invoice\HomeCareInvitation\ConfirmOutcome;
use App\Invoice\HomeCareInvitation\HouseState;
use App\Invoice\HomeCareInvitation\InvitationRefusal;
use Testo\Assert;
use Testo\Test;

/** The words a worker or customer sees come from message keys built from these values, so the keys must stay in step. */
#[Test]
final class HomeCareInvitationEnumsTest
{
    public function onlyAFreeHouseOrOneOnTheRunListCanBeInvited(): void
    {
        Assert::true(HouseState::Free->canInvite());
        Assert::true(HouseState::Known->canInvite());
        Assert::false(HouseState::Invited->canInvite());
        Assert::false(HouseState::Customer->canInvite());
        Assert::false(HouseState::Several->canInvite());
    }

    public function everyStateOutcomeAndRefusalHasAnEnglishMessage(): void
    {
        /** @var array<string, string> $messages */
        $messages = require dirname(__DIR__, 4) . '/resources/messages/en/app.php';
        $keys = [];
        foreach (HouseState::cases() as $state) {
            $keys[] = $state->translationKey();
        }
        foreach (ConfirmOutcome::cases() as $outcome) {
            $keys[] = $outcome->translationKey();
        }
        foreach (InvitationRefusal::cases() as $refusal) {
            $keys[] = $refusal->translationKey();
        }

        Assert::same(HouseState::Free->translationKey(), 'homecare.invite.house.free');
        Assert::same(ConfirmOutcome::AlreadyConfirmed->translationKey(), 'homecare.invite.result.already.confirmed');
        Assert::same(InvitationRefusal::NameMissing->translationKey(), 'homecare.invite.refused.name.missing');
        $missing = array_values(array_filter($keys, static fn (string $key): bool => !array_key_exists($key, $messages)));
        Assert::same($missing, []);
    }
}
