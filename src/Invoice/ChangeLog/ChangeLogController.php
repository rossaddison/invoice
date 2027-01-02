<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use App\Invoice\BaseController;
use App\User\UserRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Input\Http\Attribute\Parameter\Query;
use Yiisoft\Router\HydratorAttribute\RouteArgument;

/**
 * The administrators' read-only trail of who changed what, for administrators
 * only (the observer role shares edit.user.inv). An administrator can put a
 * logged update back, after a confirmation page (see ChangeReverter).
 */
final class ChangeLogController extends BaseController
{
    protected string $controllerName = 'invoice/changelog';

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
            ->withCurrentPage($current);
        return $this->webViewRenderer->render('index', [
            'paginator' => $paginator,
            'alert' => $this->alert(),
            'logins' => ChangeLogLogins::for($paginator, $userRepository),
            'filterTable' => trim($queryTable ?? ''),
            'filterUser' => $queryUser ?? 0,
        ]);
    }

    /**
     * The confirmation page: what the record holds now, what it would get
     * back, or why it cannot be put back.
     */
    public function revertForm(
        ChangeReverter $reverter,
        #[RouteArgument('id')]
        int $id,
    ): Response {
        if (!$this->userService->isCurrentUserAdmin()) {
            return $this->webService->getNotFoundResponse();
        }
        return $this->webViewRenderer->render('revert', [
            'id' => $id,
            'plan' => $reverter->plan($id),
        ]);
    }

    public function revert(
        ChangeReverter $reverter,
        #[RouteArgument('id')]
        int $id,
    ): Response {
        if (!$this->userService->isCurrentUserAdmin()) {
            return $this->webService->getNotFoundResponse();
        }
        $plan = $reverter->revert($id);
        $done = $plan->isPossible();
        $refused = $plan->refusal?->messageKey() ?? 'change.log.refuse.unreadable';
        $key = $done ? 'change.log.revert.done' : $refused;
        $text = $this->translator->translate($key);
        $this->flashMessage($done ? 'info' : 'danger', $text);
        return $this->webService->getRedirectResponse('changelog/index');
    }
}
