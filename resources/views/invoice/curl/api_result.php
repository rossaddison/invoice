<?php

declare(strict_types=1);

use Yiisoft\Html\Html as H;

/**
 * Both values are escaped: $result is the raw response from Storecove and
 * $message may be a cURL error, and neither is markup.
 *
 * @var bool|string $result
 * @var string      $status
 * @var string      $message
 */

echo '<pre>' . H::encode((string) $result) . '</pre>';
echo '<span class="badge text-bg-' . H::encode($status) . '">'
    . H::encode($message) . '</span>';
