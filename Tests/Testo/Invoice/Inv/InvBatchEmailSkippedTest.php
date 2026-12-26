<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Invoice\Inv\InvBatchEmailDeps;
use App\Invoice\Inv\InvBatchEmailService;
use App\Invoice\Inv\InvEmailCustomDeps;
use App\Invoice\Inv\InvEmailRelationDeps;
use App\Invoice\Inv\InvPdfService;
use App\Invoice\Inv\InvRepository;
use App\Invoice\InvAmount\InvAmountRepository;
use App\Invoice\InvCustom\InvCustomRepository;
use App\Invoice\InvSentLog\InvSentLogRepository;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\UserClient\UserClientRepository;
use App\Invoice\UserInv\UserInvRepository;
use Psr\Log\LoggerInterface;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Mailer\MailerInterface;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The client email is optional, so an invoice for a client with no email
 * (and no linked user with one) cannot be emailed in a batch. The service
 * counts them so the controller can say so, instead of skipping silently.
 */
#[Test]
final class InvBatchEmailSkippedTest
{
    /** @param array<int, string> $emailByInvoiceId */
    private function service(array $emailByInvoiceId): InvBatchEmailService
    {
        $iR = TypedMock::of(InvRepository::class);
        foreach ($emailByInvoiceId as $id => $email) {
            $client = TypedMock::of(Client::class);
            $client->shouldReceive('getClientEmail')->andReturn($email);
            $client->shouldReceive('getClientFullName')->andReturn('Virtual Test');
            $inv = new Inv();
            $inv->setClientId($id);
            $inv->setClient($client);
            $iR->shouldReceive('repoInvLoadedquery')->with($id)->andReturn($inv);
        }
        $iR->shouldReceive('repoInvLoadedquery')->with(99)->andReturn(null);
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')
            ->andReturnUsing(static fn (string $id): string => $id);
        $ucR = TypedMock::of(UserClientRepository::class);
        $ucR->shouldReceive('repoUserquery')->andReturn(null);
        $deps = new InvBatchEmailDeps(
            $iR,
            TypedMock::of(InvAmountRepository::class),
            TypedMock::of(InvCustomRepository::class),
            TypedMock::of(InvSentLogRepository::class),
            $ucR,
            TypedMock::of(UserInvRepository::class),
            TypedMock::of(InvEmailCustomDeps::class),
            TypedMock::of(InvEmailRelationDeps::class),
        );

        return new InvBatchEmailService(
            TypedMock::of(SettingRepository::class),
            TypedMock::of(SessionInterface::class),
            $translator,
            TypedMock::of(LoggerInterface::class),
            TypedMock::of(MailerInterface::class),
            $deps,
            TypedMock::of(InvPdfService::class),
        );
    }

    public function countsTheInvoicesWhoseClientHasNoEmail(): void
    {
        $service = $this->service([1 => 'virtual@example.test', 2 => '', 3 => '']);

        Assert::same($service->countWithoutEmail([1, 2, 3]), 2);
    }

    public function countsNothingWhenEveryClientHasAnEmail(): void
    {
        $service = $this->service([1 => 'virtual@example.test']);

        Assert::same($service->countWithoutEmail([1]), 0);
    }

    public function ignoresAnInvoiceThatCannotBeFound(): void
    {
        $service = $this->service([2 => '']);

        Assert::same($service->countWithoutEmail([99, 2]), 1);
    }

    public function thePreviewNamesTheSourceOfEachAddress(): void
    {
        $service = $this->service([1 => 'virtual@example.test', 2 => '']);

        $rows = $service->preview([1, 2]);

        Assert::same($rows[0]['email'], 'virtual@example.test');
        Assert::same($rows[0]['source'], 'Client record');
        Assert::same($rows[1]['email'], '');
        Assert::same(
            $rows[1]['source'],
            'batch.email.preview.no.email',
        );
    }
    public function theNewMessageKeyIsInTheEnglishFile(): void
    {
        /** @var array<string, string> $messages */
        $messages = require dirname(__DIR__, 4)
            . '/resources/messages/en/app.php';

        Assert::true(isset($messages['batch.email.preview.no.email']));
        Assert::true(isset($messages['batch.email.skipped.no.email']));
        Assert::true(str_contains(
            $messages['batch.email.skipped.no.email'],
            '{count}',
        ));
    }
}
