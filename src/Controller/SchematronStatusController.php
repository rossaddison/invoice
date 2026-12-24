<?php

declare(strict_types=1);

namespace App\Controller;

use App\Invoice\AppConstants;
use App\Invoice\Peppol\SchematronLatestRelease;
use App\Invoice\Peppol\SchematronVersion;
use App\Invoice\Setting\SettingRepository as sR;
use App\Service\WebControllerService;
use Psr\Http\Message\ResponseInterface as Response;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * Public page: which Peppol BIS Billing Schematron this install validates
 * against, and whether Peppol has published a newer one. Like the gateway
 * and Peppol status pages it is hidden by its own front page setting,
 * no_front_peppol_schematron_status_page.
 */
final class SchematronStatusController
{
    public function __construct(private WebViewRenderer $webViewRenderer)
    {
        $this->webViewRenderer = $webViewRenderer->withController($this);
    }

    public function index(
        sR $sR,
        WebControllerService $webService,
        SchematronVersion $version,
        SchematronLatestRelease $latest,
    ): Response {
        if ($sR->getSetting(
            AppConstants::SETTING_NO_FRONT_PEPPOL_SCHEMATRON_STATUS_PAGE,
        ) === '1') { // LooseEqualityComparison
            return $webService->getNotFoundResponse();
        }
        $bundled = $version->bundled();
        $newest = $latest->latest();
        if ($bundled['release'] === null || $newest === null) {
            $state = 'unknown';
        } elseif (version_compare($bundled['release'], $newest['release']) >= 0) {
            $state = 'current';
        } else {
            $state = 'behind';
        }
        return $this->webViewRenderer->render('//site/schematron-status', [
            'bundled' => $bundled,
            'latest' => $newest,
            'state' => $state,
        ]);
    }
}
