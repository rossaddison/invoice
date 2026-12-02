<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Traits;

use App\Invoice\Enum\FlashScope;
use App\Invoice\Traits\FlashMessage;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;

/**
 * FlashMessage::flashMessage() must queue a given message under a given level once. Its check used to ask whether a
 * flash KEY named like the message existed, which never matched, so the same message was queued again on every
 * request. These tests use a real Flash over an in-memory session, and a new Flash over the same session to stand for
 * the next request (which is when Flash deletes what was read).
 */
#[Test]
final class FlashMessageTest
{
    private function session(): FlashMessageTestSession
    {
        return new FlashMessageTestSession();
    }

    private function queue(Flash $flash, string $level, string $message, ?FlashScope $scope = null): ?Flash
    {
        return (new FlashMessageTestHarness($flash))->queue($level, $message, $scope);
    }

    /** @return array<array-key, mixed> what the next request would find waiting, reading it as the alert layout does */
    private function nextRequest(FlashMessageTestSession $session): array
    {
        return (new Flash($session))->getAll();
    }

    public function theSameMessageAtTheSameLevelIsQueuedOnce(): void
    {
        $session = $this->session();
        $flash = new Flash($session);

        $first = $this->queue($flash, 'info', 'Draft numbers are on');
        $second = $this->queue($flash, 'info', 'Draft numbers are on');

        Assert::same($first, $flash);
        Assert::null($second);
        Assert::same($this->nextRequest($session), ['info' => ['Draft numbers are on']]);
    }

    public function differentMessagesAtTheSameLevelAreAllKeptInOrder(): void
    {
        $session = $this->session();
        $flash = new Flash($session);

        $this->queue($flash, 'warning', 'First');
        $this->queue($flash, 'warning', 'Second');
        $this->queue($flash, 'warning', 'First');
        $this->queue($flash, 'warning', 'Third');

        Assert::same($this->nextRequest($session), ['warning' => ['First', 'Second', 'Third']]);
    }

    public function theSameTextAtADifferentLevelIsQueuedForThatLevelToo(): void
    {
        $session = $this->session();
        $flash = new Flash($session);

        $this->queue($flash, 'info', 'Saved');
        $this->queue($flash, 'danger', 'Saved');

        Assert::same($this->nextRequest($session), ['info' => ['Saved'], 'danger' => ['Saved']]);
    }

    public function theShopScopeKeepsItsOwnCopyOfTheSameMessage(): void
    {
        $session = $this->session();
        $flash = new Flash($session);

        $this->queue($flash, 'info', 'Added to cart');
        $this->queue($flash, 'info', 'Added to cart', FlashScope::Shop);
        $this->queue($flash, 'info', 'Added to cart', FlashScope::Shop);

        Assert::same($this->nextRequest($session), [
            'info' => ['Added to cart'],
            FlashScope::Shop->prefix('info') => ['Added to cart'],
        ]);
    }

    public function anEmptyMessageIsNeverQueued(): void
    {
        $session = $this->session();
        $flash = new Flash($session);

        Assert::null($this->queue($flash, 'info', ''));
        Assert::same($this->nextRequest($session), []);
    }

    public function skippingADuplicateDoesNotLoseOrExpireTheMessage(): void
    {
        $session = $this->session();
        $flash = new Flash($session);
        $this->queue($flash, 'info', 'Waiting');
        $this->queue($flash, 'info', 'Waiting');

        // the next request finds it unread, shows it, and only then is it marked to go
        $shown = $this->nextRequest($session);
        $afterwards = $this->nextRequest($session);

        Assert::same($shown, ['info' => ['Waiting']]);
        Assert::same($afterwards, []);
    }

    public function aRequestThatShowsNothingDoesNotPileUpMessagesForTheNextFullPage(): void
    {
        $session = $this->session();
        // five partial requests (pager clicks), each queuing the same two messages and showing neither
        for ($request = 0; $request < 5; ++$request) {
            $flash = new Flash($session);
            $this->queue($flash, 'warning', 'Read-only warning');
            $this->queue($flash, 'info', 'Draft numbers are on');
        }

        Assert::same($this->nextRequest($session), [
            'warning' => ['Read-only warning'],
            'info' => ['Draft numbers are on'],
        ]);
    }

    public function aMessageAlreadyShownAndExpiredCanBeQueuedAgain(): void
    {
        $session = $this->session();
        $this->queue(new Flash($session), 'info', 'Saved');
        $this->nextRequest($session);   // shown
        $this->nextRequest($session);   // gone

        $this->queue(new Flash($session), 'info', 'Saved');

        Assert::same($this->nextRequest($session), ['info' => ['Saved']]);
    }
}

final class FlashMessageTestHarness
{
    use FlashMessage;

    public function __construct(private readonly Flash $flash)
    {
    }

    public function queue(string $level, string $message, ?FlashScope $scope): ?Flash
    {
        return $this->flashMessage($level, $message, $scope);
    }
}

/**
 * Just enough of a session for Flash: values kept in an array.
 */
final class FlashMessageTestSession implements SessionInterface
{
    /** @var array<string, mixed> */
    private array $data = [];

    #[\Override]
    public function get(string $key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }

    #[\Override]
    public function set(string $key, $value): void
    {
        $this->data[$key] = $value;
    }

    #[\Override]
    public function close(): void
    {
    }

    #[\Override]
    public function open(): void
    {
    }

    #[\Override]
    public function isActive(): bool
    {
        return true;
    }

    #[\Override]
    public function getId(): ?string
    {
        return 'test-session';
    }

    #[\Override]
    public function setId(string $sessionId): void
    {
    }

    #[\Override]
    public function regenerateId(): void
    {
    }

    #[\Override]
    public function discard(): void
    {
    }

    #[\Override]
    public function getName(): string
    {
        return 'test';
    }

    #[\Override]
    public function all(): array
    {
        return $this->data;
    }

    #[\Override]
    public function remove(string $key): void
    {
        unset($this->data[$key]);
    }

    #[\Override]
    public function has(string $key): bool
    {
        return isset($this->data[$key]);
    }

    #[\Override]
    public function pull(string $key, $default = null)
    {
        /** @var mixed $value */
        $value = $this->data[$key] ?? $default;
        unset($this->data[$key]);
        return $value;
    }

    #[\Override]
    public function clear(): void
    {
        $this->data = [];
    }

    #[\Override]
    public function destroy(): void
    {
        $this->data = [];
    }

    #[\Override]
    public function getCookieParameters(): array
    {
        return ['domain' => '', 'httponly' => true, 'lifetime' => 0, 'path' => '/', 'samesite' => 'Lax', 'secure' => false];
    }
}
