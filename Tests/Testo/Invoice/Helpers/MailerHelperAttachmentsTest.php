<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Helpers;

use App\Invoice\Helpers\MailerHelper;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\UploadedFileInterface;
use ReflectionClass;
use ReflectionMethod;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Mailer\Message;

/**
 * Uploads attached to an invoice email: one that arrived whole is attached, one that did not is left out.
 * Virtual data only.
 *
 * @see MailerHelper::attachUploadedFiles()
 */
#[Test]
final class MailerHelperAttachmentsTest
{
    private function upload(int $error): UploadedFileInterface
    {
        $factory = new Psr17Factory();

        return $factory->createUploadedFile($factory->createStream('virtual content'), 15, $error, 'virtual.txt', 'text/plain');
    }

    /** @param list<list<array{0: UploadedFileInterface|null}>> $attachFiles */
    private function attached(array $attachFiles): int
    {
        $helper = (new ReflectionClass(MailerHelper::class))->newInstanceWithoutConstructor(); // NOSONAR: php:S3011
        $method = new ReflectionMethod(MailerHelper::class, 'attachUploadedFiles');
        /** @var Message $message */
        $message = $method->invoke($helper, new Message(), $attachFiles);

        return count($message->getAttachments() ?? []);
    }

    public function anUploadThatArrivedWholeIsAttached(): void
    {
        Assert::same($this->attached([[[$this->upload(UPLOAD_ERR_OK)]]]), 1);
    }

    public function anUploadThatFailedIsLeftOut(): void
    {
        Assert::same($this->attached([[[$this->upload(UPLOAD_ERR_NO_FILE)]]]), 0);
    }

    public function anEntryThatIsNotAnUploadIsLeftOut(): void
    {
        Assert::same($this->attached([[[null]]]), 0);
    }
}
