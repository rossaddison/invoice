<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\As4\Console;

use App\Invoice\As4\As4MessageDispatcher;
use App\Invoice\As4\Console\As4TestSendCommand;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Yii\Console\ExitCode;

/**
 * `php yii as4/test-send`: it refuses to send without a receiver, and never reaches the dispatcher when it does.
 *
 * @see As4TestSendCommand
 */
#[Test]
final class As4TestSendCommandTest
{
    private function tester(): CommandTester
    {
        // A fixed wide terminal, so wrapped output reads the same on CI as locally.
        putenv('COLUMNS=200');
        $dispatcher = TypedMock::of(As4MessageDispatcher::class);
        $dispatcher->shouldNotReceive('dispatch');
        $logger = TypedMock::of(LoggerInterface::class);
        $logger->shouldIgnoreMissing();

        return new CommandTester(new As4TestSendCommand($dispatcher, $logger));
    }

    public function withoutAReceiverItRefusesToSend(): void
    {
        $tester = $this->tester();

        $exitCode = $tester->execute(['--receiver-id' => '']);

        Assert::same($exitCode, ExitCode::UNSPECIFIED_ERROR);
        Assert::true(str_contains((string) preg_replace('/\s+/', ' ', $tester->getDisplay()), '--receiver-id is required'));
    }

    public function aPayloadFileThatDoesNotExistStopsItBeforeTheDispatcher(): void
    {
        $tester = $this->tester();

        $exitCode = $tester->execute([
            '--receiver-id' => 'bilateral:virtual-peer',
            '--payload' => 'no-such-payload-file.xml',
        ]);

        Assert::same($exitCode, ExitCode::UNSPECIFIED_ERROR);
    }
}
