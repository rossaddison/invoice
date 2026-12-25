<?php

declare(strict_types=1);

namespace Tests\Testo\Auth;

use App\Auth\MailDelivery;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Mailer\FileMailer;
use Yiisoft\Mailer\MailerInterface;

/**
 * Under YII_ENV=dev email is saved to runtime/mail by FileMailer and never
 * sent. The mailer configuration and the sign-up warning share this rule.
 */
#[Test]
final class MailDeliveryTest
{
    public function devSavesMailToAFileByDefault(): void
    {
        Assert::true(MailDelivery::savesToFile(['YII_ENV' => 'dev']));
        Assert::true(
            MailDelivery::savesToFile(['YII_ENV' => 'dev', 'MAIL_TO_FILE' => '']),
        );
    }

    public function prodAndTestSendForReal(): void
    {
        Assert::false(MailDelivery::savesToFile(['YII_ENV' => 'prod']));
        Assert::false(MailDelivery::savesToFile(['YII_ENV' => 'test']));
        Assert::false(MailDelivery::savesToFile([]));
    }

    public function mailToFileZeroSendsForRealEvenOnDev(): void
    {
        foreach (['0', 'false', 'no', 'off', ' OFF '] as $value) {
            Assert::false(
                MailDelivery::savesToFile(
                    ['YII_ENV' => 'dev', 'MAIL_TO_FILE' => $value],
                ),
            );
        }
    }

    public function anyOtherMailToFileValueKeepsSavingToAFile(): void
    {
        Assert::true(
            MailDelivery::savesToFile(['YII_ENV' => 'dev', 'MAIL_TO_FILE' => '1']),
        );
    }

    public function theMailerConfigurationUsesTheFileMailerOnlyWhenItSaves(): void
    {
        $file = dirname(__DIR__, 3) . '/config/web/di/mailer.php';
        $saved = $_ENV;
        try {
            $_ENV['YII_ENV'] = 'dev';
            unset($_ENV['MAIL_TO_FILE']);
            /** @var array<string, string> $dev */
            $dev = require $file;
            $_ENV['YII_ENV'] = 'prod';
            /** @var array<string, string> $prod */
            $prod = require $file;
        } finally {
            $_ENV = $saved;
        }

        Assert::same($dev, [MailerInterface::class => FileMailer::class]);
        Assert::same($prod, []);
    }
}
