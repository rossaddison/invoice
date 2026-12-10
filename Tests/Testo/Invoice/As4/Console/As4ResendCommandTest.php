<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\As4\Console;

use App\Invoice\As4\As4MessageRepositoryInterface;
use App\Invoice\As4\As4ReceiptParserInterface;
use App\Invoice\As4\As4SenderInterface;
use App\Invoice\As4\Console\As4ResendCommand;
use Psr\Log\LoggerInterface;
use ReflectionMethod;
use Symfony\Component\Console\Tester\CommandTester;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Yii\Console\ExitCode;

/**
 * `php yii as4/resend`: it needs a message id, and reads a stored receipt only if it is real XML.
 *
 * @see As4ResendCommand
 */
#[Test]
final class As4ResendCommandTest
{
    private function command(): As4ResendCommand
    {
        putenv('COLUMNS=200');
        $logger = TypedMock::of(LoggerInterface::class);
        $logger->shouldIgnoreMissing();

        return new As4ResendCommand(
            TypedMock::of(As4MessageRepositoryInterface::class),
            TypedMock::of(As4SenderInterface::class),
            TypedMock::of(As4ReceiptParserInterface::class),
            $logger,
        );
    }

    public function withoutAMessageIdItRefusesToResend(): void
    {
        $tester = new CommandTester($this->command());

        Assert::same($tester->execute([]), ExitCode::UNSPECIFIED_ERROR);
        Assert::true(str_contains((string) preg_replace('/\s+/', ' ', $tester->getDisplay()), '--message-id is required'));
    }

    public function emptyOrBrokenXmlIsNotParsed(): void
    {
        $parse = new ReflectionMethod(As4ResendCommand::class, 'parseXml');
        $command = $this->command();

        Assert::null($parse->invoke($command, ''));
        Assert::null($parse->invoke($command, '<broken'));
        Assert::instanceOf($parse->invoke($command, '<receipt/>'), \DOMDocument::class);
    }
}
