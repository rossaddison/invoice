<?php

declare(strict_types=1);

namespace App\ViewInjection;

use App\Invoice\Php\PhpAdminCheck;
use App\Invoice\Php\PhpAdvice;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\LayoutParametersInjectionInterface;

/**
 * Gives the layouts the warning an administrator sees above every page
 * when PHP needs attention: past its last fixes, too old for the
 * application, a newer release out, or a needed extension not loaded.
 * Everyone else gets null. It reads what php.net last said and never asks
 * it, so a page never waits.
 */
final readonly class PhpBannerViewInjection implements
    LayoutParametersInjectionInterface
{
    public function __construct(
        private PhpAdminCheck $admin,
        private PhpAdvice $advice,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /**
     * @return array{phpWarning: string|null, phpWarningUrl: string}
     */
    #[\Override]
    public function getLayoutParameters(): array
    {
        $key = null;
        if ($this->admin->isAdmin()) {
            $advice = $this->advice->advice();
            $key = PhpAdvice::warningKey(
                $advice['verdict'],
                $advice['missing'],
            );
        }
        return [
            'phpWarning' => $key === null
                ? null
                : $this->translator->translate($key),
            'phpWarningUrl' => $this->urlGenerator->generate('site/php-status'),
        ];
    }
}
