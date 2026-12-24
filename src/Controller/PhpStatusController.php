<?php

declare(strict_types=1);

namespace App\Controller;

use App\Invoice\AppConstants;
use App\Invoice\Php\PhpAdminCheck;
use App\Invoice\Php\PhpAdvice;
use App\Invoice\Setting\SettingRepository as sR;
use App\Service\WebControllerService;
use Psr\Http\Message\ResponseInterface as Response;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * Public page: the PHP this install runs on, whether PHP still receives
 * fixes, and the extensions it needs. Like the other status pages it is
 * hidden from visitors by its own front page setting,
 * no_front_php_status_page. An administrator always sees it, because the
 * warning strip links to it.
 *
 * The page shows what was last learned from php.net and never waits on it.
 * An administrator opening it asks php.net when that answer is a day old.
 */
final class PhpStatusController
{
    public function __construct(private WebViewRenderer $webViewRenderer)
    {
        $this->webViewRenderer = $webViewRenderer->withController($this);
    }

    public function index(
        sR $sR,
        WebControllerService $webService,
        PhpAdvice $advice,
        PhpAdminCheck $admin,
    ): Response {
        $isAdmin = $admin->isAdmin();
        if (!$isAdmin && $sR->getSetting(
            AppConstants::SETTING_NO_FRONT_PHP_STATUS_PAGE,
        ) === '1') { // LooseEqualityComparison
            return $webService->getNotFoundResponse();
        }
        if ($isAdmin) {
            $advice->refreshIfStale(time());
        }
        return $this->webViewRenderer->render('//site/php-status', [
            'advice' => $advice->advice(),
        ]);
    }
}
