<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Setting;

use App\Invoice\Setting\Trait\SettingTooltipTrait;
use Testo\Assert;
use Testo\Test;

/** The tooltip table is built from five parts; the invitation's WhatsApp and SMS settings must be in it with both texts. */
#[Test]
final class SettingTooltipTraitTest
{
    private const array INVITATION_SETTINGS = [
        'whatsapp_invite_template_name', 'enable_sms', 'sms_twilio_account_sid', 'sms_twilio_auth_token', 'sms_from',
    ];

    public function everyInvitationSettingHasAWhyAndAWhere(): void
    {
        $tooltips = new class {
            use SettingTooltipTrait;
        };
        /** @var array<string, array{why: string, where: string}> $table */
        $table = $tooltips->tooltipArray();

        foreach (self::INVITATION_SETTINGS as $key) {
            Assert::true(array_key_exists($key, $table), $key);
            Assert::true('' !== $table[$key]['why'], $key);
            Assert::true('' !== $table[$key]['where'], $key);
        }
    }

    public function theSignupSettingNowPointsAtTheInvitationRoute(): void
    {
        $tooltips = new class {
            use SettingTooltipTrait;
        };
        /** @var array<string, array{why: string, where: string}> $table */
        $table = $tooltips->tooltipArray();

        Assert::true(str_contains($table['stop_homecare_signing_up']['why'], '/homecare-invite'));
    }

    public function aSettingWithoutAnEntryHasNoInfoIcon(): void
    {
        $tooltips = new class {
            use SettingTooltipTrait;
        };
        Assert::same($tooltips->infoIcon('no_such_setting', true), '');
    }
}
