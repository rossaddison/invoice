<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

use App\Invoice\InvItem\InvItemRepository;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\Setting\VatModeGuard;
use Yiisoft\Translator\TranslatorInterface;

/**
 * A guard for a test of a service that saves documents but is not about the
 * VAT rule: VAT registration is on, so it allows every new document and
 * never reads an item.
 */
final class VatModeGuards
{
    public static function allowing(): VatModeGuard
    {
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')
            ->with('enable_vat_registration')
            ->andReturn('1');
        // Recorded already, so a saved document writes nothing.
        $settings->shouldReceive('getSetting')
            ->with('vat_document_created')
            ->andReturn('1');
        return new VatModeGuard(
            $settings,
            TypedMock::of(InvItemRepository::class),
            TypedMock::of(TranslatorInterface::class),
        );
    }
}
