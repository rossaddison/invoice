<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\StoreCove;

use App\Invoice\Setting\SettingRepository;
use App\Invoice\Trait\InvoiceStoreCoveTrait;
use CurlHandle;
use Psr\Http\Message\ResponseInterface;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The result page of a Storecove call: a cURL error is a warning showing the
 * error, an answer is a success with the page's own message. Nothing here
 * leaves the machine: one handle points at a closed local port, the other at
 * a local file. An HTTP refusal (status 400 or more) needs a server to answer,
 * so only its decision is tested, in StoreCoveCallOutcomeTest.
 */
#[Test]
final class StoreCoveCallParametersTest
{
    private const SUCCESS_KEY = 'curl.store.cove.api.setup.successful';

    /** @var list<string> */
    private array $files = [];

    private function harness(?WebViewRenderer $views = null): StoreCoveTraitHarness
    {
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(
            static fn (string $id): string => $id,
        );

        return new StoreCoveTraitHarness(
            TypedMock::of(SettingRepository::class),
            $translator,
            $views ?? TypedMock::of(WebViewRenderer::class),
        );
    }

    private function closedPort(): CurlHandle
    {
        $handle = curl_init('http://127.0.0.1:1/');
        Assert::true($handle instanceof CurlHandle);
        curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 2);
        curl_setopt($handle, CURLOPT_TIMEOUT, 3);

        return $handle;
    }

    private function localFile(string $contents): CurlHandle
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'sc');
        $this->files[] = $path;
        file_put_contents($path, $contents);
        $url = 'file:///' . ltrim(str_replace('\\', '/', $path), '/');
        $handle = curl_init($url);
        Assert::true($handle instanceof CurlHandle);
        curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);

        return $handle;
    }

    private function cleanUp(): void
    {
        foreach ($this->files as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        $this->files = [];
    }

    public function aCurlErrorIsAWarningShowingTheError(): void
    {
        $parameters = $this->harness()
            ->callParameters($this->closedPort(), self::SUCCESS_KEY);

        Assert::same($parameters['status'], 'warning');
        Assert::same($parameters['result'], false);
        Assert::true('' !== $parameters['message']);
        Assert::true(self::SUCCESS_KEY !== $parameters['message']);
    }

    public function anAnswerIsASuccessWithThePagesOwnMessage(): void
    {
        $parameters = $this->harness()->callParameters(
            $this->localFile('{"ok":true}'),
            self::SUCCESS_KEY,
        );

        Assert::same($parameters['status'], 'success');
        Assert::same($parameters['message'], self::SUCCESS_KEY);
        Assert::same($parameters['result'], '{"ok":true}');
        $this->cleanUp();
    }

    public function theOnboardingPageIsRenderedWithoutCallingStorecove(): void
    {
        $response = TypedMock::of(ResponseInterface::class);
        $views = TypedMock::of(WebViewRenderer::class);
        $views->shouldReceive('render')
            ->once()
            ->with('curl/store_cove_onboarding', [])
            ->andReturn($response);

        Assert::same($this->harness($views)->storeCoveOnboarding(), $response);
    }
}

/**
 * Hosts InvoiceStoreCoveTrait the way InvoiceController does, with only the
 * three collaborators the trait uses.
 */
final class StoreCoveTraitHarness
{
    use InvoiceStoreCoveTrait;

    public function __construct(
        private SettingRepository $sR,
        private TranslatorInterface $translator,
        private WebViewRenderer $webViewRenderer,
    ) {
    }

    /**
     * @return array{result: bool|string, message: string, status: string}
     */
    public function callParameters(CurlHandle $site, string $key): array
    {
        return $this->storeCoveCallParameters($site, $key);
    }
}
