<?php

declare(strict_types=1);

use App\Invoice\ChangeLog\ChangeLogBuffer;
use App\Invoice\ChangeLog\ChangeLogWriter;
use App\Timer;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\Http\Event\AfterEmit;
use Yiisoft\Yii\Http\Event\ApplicationStartup;
use Yiisoft\Yii\Middleware\Event\SetLocaleEvent;

return [
    ApplicationStartup::class => [
        static fn (Timer $timer) => $timer->start('overall'),
        static fn (ChangeLogBuffer $buffer) => $buffer->enable(),
    ],
    AfterEmit::class => [
        static fn (ChangeLogWriter $writer) => $writer->flush(),
    ],
    SetLocaleEvent::class => [
        static fn (TranslatorInterface $translator, SetLocaleEvent $event) => $translator->setLocale($event->getLocale()),
    ],
];
