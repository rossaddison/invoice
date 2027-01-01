<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use App\Invoice\BaseController;
use App\Invoice\Setting\SettingRepository as sR;
use App\Service\WebControllerService;
use App\User\UserRepository;
use App\User\UserService;
use Psr\Http\Message\ResponseInterface as Response;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Paginator\PageToken;
use Yiisoft\Input\Http\Attribute\Parameter\Query;
use Yiisoft\Router\HydratorAttribute\RouteArgument;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The administrators' read-only trail of who changed what, for administrators
 * only (the observer role shares edit.user.inv). Reversal is
 * deliberately not here yet: see ChangeLog::$reverted_at for the room left.
 */
final class ChangeLogController extends BaseController
{
    protected string $controllerName = 'invoice/changelog';

    public function __construct(
        SessionInterface $session,
        sR $sR,
        TranslatorInterface $translator,
        UserService $userService,
        WebViewRenderer $webViewRenderer,
        WebControllerService $webService,
        Flash $flash,
    ) {
        parent::__construct(
            $webService,
            $userService,
            $translator,
            $webViewRenderer,
            $session,
            $sR,
            $flash
        );
    }

    public function index(
        ChangeLogRepository $repository,
        UserRepository $userRepository,
        #[RouteArgument('page')]
        string $page = '1',
        #[Query('page')]
        ?string $queryPage = null,
        #[Query('table')]
        ?string $queryTable = null,
        #[Query('user')]
        ?int $queryUser = null,
    ): Response {
        if (!$this->userService->isCurrentUserAdmin()) {
            return $this->webService->getNotFoundResponse();
        }
        $finalPage = $queryPage ?? $page;
        /** @psalm-var positive-int $current */
        $current = (int) $finalPage > 0 ? (int) $finalPage : 1;
        $reader = $repository->repoListQuery(
            trim($queryTable ?? ''),
            $queryUser ?? 0,
        );
        $paginator = new OffsetPaginator($reader)
            ->withPageSize($this->sR->positiveListLimit())
            ->withCurrentPage($current)
            ->withToken(PageToken::next($finalPage));
        return $this->webViewRenderer->render('index', [
            'paginator' => $paginator,
            'alert' => $this->alert(),
            'logins' => ChangeLogLogins::for($paginator, $userRepository),
            'filterTable' => trim($queryTable ?? ''),
            'filterUser' => $queryUser ?? 0,
        ]);
    }
}
