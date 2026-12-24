<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Invoice\BaseController;
use App\Invoice\Inv\Trait\HomeCareAllocation;

/**
 * Test-only harness mixing the real HomeCareAllocation trait into a minimal
 * BaseController subclass (see GuestOfflineTestHarness for why not
 * InvController itself).
 */
final class HomeCareAllocationTestHarness extends BaseController
{
    use HomeCareAllocation;

    public function __construct(
        \App\Service\WebControllerService $webService,
        \App\User\UserService $userService,
        \Yiisoft\Translator\TranslatorInterface $translator,
        \Yiisoft\Yii\View\Renderer\WebViewRenderer $webViewRenderer,
        \Yiisoft\Session\SessionInterface $session,
        \App\Invoice\Setting\SettingRepository $sR,
        \Yiisoft\Session\Flash\Flash $flash,
        public \App\Invoice\Inv\AllocationCellResponder $allocationCells,
    ) {
        parent::__construct(
            $webService,
            $userService,
            $translator,
            $webViewRenderer,
            $session,
            $sR,
            $flash,
        );
    }
}
