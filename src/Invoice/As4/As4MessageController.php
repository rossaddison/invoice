<?php

declare(strict_types=1);

namespace App\Invoice\As4;

use App\Infrastructure\Persistence\As4Message\CycleOrmAs4MessageRepository;
use App\Invoice\BaseController;
use App\Invoice\Setting\SettingRepository as sR;
use App\Service\WebControllerService;
use App\User\UserService;
use App\Widget\ListPaging;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final class As4MessageController extends BaseController
{
    protected string $controllerName = 'invoice/as4';

    public function __construct(
        private CycleOrmAs4MessageRepository $as4MessageRepository,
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

    public function index(Request $request): Response
    {
        /** @var array<array-key, array|string> $query */
        $query = $request->getQueryParams();
        // The search filters narrow the rows; the page (?page=) pages them.
        return $this->webViewRenderer->render('index', [
            'paginator' => ListPaging::paginator(
                $this->as4MessageRepository->filterCombined($query),
                $this->sR->positiveListLimit(),
                $query,
            ),
            'queryParams' => $query,
        ]);
    }

    public function view(CurrentRoute $currentRoute): Response
    {
        $id = (int) $currentRoute->getArgument('id');
        $message = $this->as4MessageRepository->repoFind($id);
        if ($message === null) {
            return $this->webService->getNotFoundResponse();
        }
        return $this->webViewRenderer->render('view', [
            'message' => $message,
        ]);
    }
}
