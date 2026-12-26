<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Invoice\EmailTemplate\EmailTemplateRepository;
use App\Invoice\FromDropDown\FromDropDownRepository;
use App\Invoice\Inv\InvBatchEmailService;
use App\Invoice\Inv\Trait\BatchEmail;
use Closure;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use GuzzleHttp\Psr7\ServerRequest;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The batch email action warns when invoices are skipped because their client
 * has no email address, and says nothing when none are. The real BatchEmail
 * trait is run; the service, repositories and translator are mocks.
 */
#[Test]
final class BatchEmailControllerTest
{
    /** @var list<array{string, string}> */
    private array $flashes = [];

    /** @var list<array{string, array<string, int>}> */
    private array $translated = [];

    private function harness(): BatchEmailHarness
    {
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(
            /** @param array<string, int> $params */
            function (string $id, array $params = []): string {
                $this->translated[] = [$id, $params];
                return $id;
            },
        );
        $onFlash = function (string $level, string $message): void {
            $this->flashes[] = [$level, $message];
        };

        return new BatchEmailHarness(
            $translator,
            new FakeResponseFactory(),
            $onFlash(...),
        );
    }

    private function run(int $skipped): void
    {
        $this->flashes = [];
        $this->translated = [];
        $service = TypedMock::of(InvBatchEmailService::class);
        $service->shouldReceive('countWithoutEmail')->andReturn($skipped);
        $service->shouldReceive('sendBatch')->andReturn(true);
        $fromDropDown = TypedMock::of(FromDropDownRepository::class);
        $request = (new ServerRequest('GET', '/invoice/inv/batchEmail'))
            ->withQueryParams([
                'keylist' => ['1', '2'],
                'email_template_id' => '3',
            ]);

        $this->harness()->batchEmail(
            $request,
            $service,
            TypedMock::of(EmailTemplateRepository::class),
            $fromDropDown,
        );
    }

    public function warnsWithTheCountWhenInvoicesAreSkipped(): void
    {
        $this->run(2);

        Assert::same(
            $this->flashes,
            [['warning', 'batch.email.skipped.no.email']],
        );
        Assert::same(
            $this->translated,
            [['batch.email.skipped.no.email', ['count' => 2]]],
        );
    }

    public function saysNothingWhenNoInvoiceIsSkipped(): void
    {
        $this->run(0);

        Assert::same($this->flashes, []);
    }
}

/** Stands in for the controller's response factory. */
final class FakeResponseFactory
{
    public function createResponse(string $data): ResponseInterface
    {
        return new Response(200, [], $data);
    }
}

/** Hosts the real BatchEmail trait with just what it needs from a controller. */
final class BatchEmailHarness
{
    use BatchEmail;

    public function __construct(
        public TranslatorInterface $translator,
        public FakeResponseFactory $factory,
        private Closure $onFlash,
    ) {
    }

    public function flashMessage(string $level, string $message): void
    {
        ($this->onFlash)($level, $message);
    }
}
