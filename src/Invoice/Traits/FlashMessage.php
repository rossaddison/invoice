<?php

declare(strict_types=1);

namespace App\Invoice\Traits;

use App\Invoice\Enum\FlashScope;
use Yiisoft\Session\Flash\Flash;

trait FlashMessage
{
    /**
     * @param string $level
     * @param string $message
     * @param FlashScope|null $scope Which layout's reader this message is
     *     for — see FlashScope's own docblock. Omit for the staff/guest-
     *     portal default (resources/views/invoice/layout/alert.php); pass
     *     FlashScope::Shop for anything reachable from `/shop` (the
     *     storefront layout is the only other reader today).
     * @return Flash|null
     */
    protected function flashMessage(string $level, string $message, ?FlashScope $scope = null): ?Flash
    {
        $key = null === $scope ? $level : $scope->prefix($level);
        if ((strlen($message) > 0) && !$this->flashAlreadyQueued($key, $message)) {
            $this->flash->add($key, $message, true);
            return $this->flash;
        }
        return null;
    }

    /**
     * Whether this exact message is already waiting under this level. The check used to be
     * `$this->flash->has($message)`, which asks for a flash KEY called by the message text, so it never matched
     * and the same message was queued again every time (a pager click that shows no alerts left four
     * more waiting for the next full page).
     *
     * Flash has no way to look without reading, and reading (`get()`) marks the key to be deleted after this
     * request. So when the message is already there the key is put back exactly as it was, still unread, and a
     * message that is not there is left for add() to queue (add() makes the key unread again too). Every message
     * in this application is queued to be read once, so "unread" is the only state a key can be in here.
     */
    private function flashAlreadyQueued(string $key, string $message): bool
    {
        if (!$this->flash->has($key)) {
            return false;
        }
        /** @var array<array-key, mixed>|string|null $queued */
        $queued = $this->flash->get($key);
        $already = is_array($queued) ? in_array($message, $queued, true) : $queued === $message;
        if ($already) {
            $this->flash->set($key, $queued, true);
        }
        return $already;
    }
}
