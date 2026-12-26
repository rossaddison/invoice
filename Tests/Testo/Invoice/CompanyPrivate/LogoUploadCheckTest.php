<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\CompanyPrivate;

use App\Invoice\CompanyPrivate\LogoUploadCheck;
use GuzzleHttp\Psr7\UploadedFile;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Validator\Validator;

/**
 * A company logo is whitelisted by extension, by the MIME type sniffed from
 * its real contents, and by size, and a refusal says why. Real files in the
 * temp folder, virtual content.
 */
#[Test]
final class LogoUploadCheckTest
{
    private const string PNG_BASE64 =
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAA'
        . 'DUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    /** @var list<string> */
    private array $files = [];

    private function upload(string $contents, string $clientName): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'logo');
        Assert::true(false !== $path);
        $this->files[] = $path;
        file_put_contents($path, $contents);

        return new UploadedFile(
            $path,
            strlen($contents),
            UPLOAD_ERR_OK,
            $clientName,
            'application/octet-stream',
        );
    }

    private function check(): LogoUploadCheck
    {
        return new LogoUploadCheck(new Validator());
    }

    private function png(): string
    {
        return (string) base64_decode(self::PNG_BASE64, true);
    }

    public function aRealPngIsAccepted(): void
    {
        $file = $this->upload($this->png(), 'logo.png');

        Assert::same($this->check()->problems($file), []);
        $this->cleanUp();
    }

    public function aRealWebpIsAccepted(): void
    {
        $image = imagecreatetruecolor(2, 2);
        Assert::true(false !== $image);
        ob_start();
        imagewebp($image);
        $webp = (string) ob_get_clean();
        $file = $this->upload($webp, 'logo.webp');

        Assert::same($this->check()->problems($file), []);
        $this->cleanUp();
    }

    public function aTextFileCalledPngIsRefusedByItsContents(): void
    {
        $file = $this->upload('just some text', 'logo.png');

        Assert::true([] !== $this->check()->problems($file));
        $this->cleanUp();
    }

    public function aRealImageWithAnExtensionNotOnTheListIsRefused(): void
    {
        $file = $this->upload($this->png(), 'logo.svg');

        Assert::true([] !== $this->check()->problems($file));
        $this->cleanUp();
    }

    public function aFileOverTheSizeLimitIsRefused(): void
    {
        $big = $this->png() . str_repeat("\0", LogoUploadCheck::MAX_BYTES);
        $file = $this->upload($big, 'logo.png');

        Assert::true([] !== $this->check()->problems($file));
        $this->cleanUp();
    }

    public function eachProblemIsAReadableMessage(): void
    {
        $file = $this->upload('just some text', 'logo.svg');

        foreach ($this->check()->problems($file) as $message) {
            Assert::true('' !== trim($message));
        }
        $this->cleanUp();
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
}
