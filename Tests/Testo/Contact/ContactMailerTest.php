<?php

declare(strict_types=1);

namespace Tests\Testo\Contact;

use App\Contact\ContactForm;
use App\Contact\ContactMailer;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Log\LoggerInterface;
use ReflectionProperty;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Mailer\MailerInterface;
use Yiisoft\Mailer\MessageInterface;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The contact form's attachments: an upload that arrived whole becomes a mail attachment, one that did not is left out.
 * Virtual data only.
 *
 * @see ContactMailer
 */
#[Test]
final class ContactMailerTest
{
    /** @var list<MessageInterface> */
    private array $sent = [];

    private function mailer(): ContactMailer
    {
        $this->sent = [];
        $mailer = TypedMock::of(MailerInterface::class);
        $mailer->shouldReceive('send')->andReturnUsing(function (MessageInterface $message): void {
            $this->sent[] = $message;
        });
        $session = TypedMock::of(SessionInterface::class);
        $session->shouldReceive('get')->andReturn([]);
        $session->shouldIgnoreMissing();
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturn('Thank you');
        $logger = TypedMock::of(LoggerInterface::class);
        $logger->shouldIgnoreMissing();

        return new ContactMailer(
            $session,
            new Flash($session),
            $logger,
            $mailer,
            $translator,
            'sender@example.test',
            'to@example.test',
        );
    }

    /** @param list<array{0: \Psr\Http\Message\UploadedFileInterface}> $files */
    private function form(array $files): ContactForm
    {
        $form = new ContactForm();
        (new ReflectionProperty(ContactForm::class, 'attachFiles'))->setValue($form, [$files]);

        return $form;
    }

    public function anUploadThatArrivedWholeIsAttached(): void
    {
        $factory = new Psr17Factory();
        $upload = $factory->createUploadedFile($factory->createStream('virtual content'), 15, UPLOAD_ERR_OK, 'virtual.txt', 'text/plain');

        $this->mailer()->send($this->form([[$upload]]));

        Assert::same(count($this->sent), 1);
        Assert::same(count($this->sent[0]->getAttachments() ?? []), 1);
    }

    public function anUploadThatFailedIsLeftOut(): void
    {
        $factory = new Psr17Factory();
        $upload = $factory->createUploadedFile($factory->createStream('virtual content'), 15, UPLOAD_ERR_NO_FILE, 'virtual.txt', 'text/plain');

        $this->mailer()->send($this->form([[$upload]]));

        Assert::same(count($this->sent), 1);
        Assert::same(count($this->sent[0]->getAttachments() ?? []), 0);
    }
}
