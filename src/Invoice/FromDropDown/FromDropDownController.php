<?php

declare(strict_types=1);

namespace App\Invoice\FromDropDown;

use App\Invoice\BaseController;
use App\Infrastructure\Persistence\FromDropDown\FromDropDown;
use App\Invoice\Setting\SettingRepository as sR;
use App\User\UserService;
use App\Service\WebControllerService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\Data\Paginator\PageToken;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Http\Method;
use Yiisoft\Input\Http\Attribute\Parameter\Query;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;
use Exception;

final class FromDropDownController extends BaseController
{
    protected string $controllerName = 'invoice/from';

    public function __construct(
        private FromDropDownService $fromService,
        SessionInterface $session,
        sR $sR,
        TranslatorInterface $translator,
        UserService $userService,
        WebViewRenderer $webViewRenderer,
        WebControllerService $webService,
        Flash $flash,
    ) {
        parent::__construct($webService, $userService, $translator, $webViewRenderer, $session, $sR, $flash);
        $this->fromService = $fromService;
    }

    /**
     * @param Request $request
     * @param FormHydrator $formHydrator
     * @return Response
     */
    public function add(Request $request, FormHydrator $formHydrator): Response
    {
        $queryParams = $request->getQueryParams();
        $returnUrl   = isset($queryParams['returnUrl']) ? (string) $queryParams['returnUrl'] : null;
        $entity = new FromDropDown();
        $form = new FromDropDownForm();
        $parameters = [
            'title' => $this->translator->translate('add'),
            'actionName' => 'from/add',
            'actionArguments' => $returnUrl !== null ? ['returnUrl' => $returnUrl] : [],
            'errors' => [],
            'form' => $form,
        ];
        if ($request->getMethod() === Method::POST) {
            $body = $request->getParsedBody() ?? [];
            if ($formHydrator->populateFromPostAndValidate($form, $request) && is_array($body)) {
                $this->fromService->saveFromDropDown($entity, $body);
                if ($returnUrl === 'batchEmail') {
                    $language = (string) ($this->session->get('_language') ?? 'en');
                    return $this->webService->getRedirectResponse(
                        'inv/index',
                        ['_language' => $language],
                        ['openModal' => 'batchEmail'],
                    );
                }
                return $this->webService->getRedirectResponse('from/index');
            }
            $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
            $parameters['form'] = $form;
        }
        return $this->webViewRenderer->render('_form', $parameters);
    }

    public function index(
        CurrentRoute $currentRoute,
        FromDropDownRepository $fromRepository,
        #[Query('page')]
        ?string $queryPage = null,
    ): Response {
        $page = (int) ($queryPage ?? $currentRoute->getArgument('page', '1'));
        $currentPageNeverZero = $page > 0 ? $page : 1;
        $from = $fromRepository->findAllPreloaded();
        $paginator = (new OffsetPaginator($from))
        ->withPageSize($this->sR->positiveListLimit())
        ->withCurrentPage($currentPageNeverZero)
        ->withToken(PageToken::next((string) $page));
        $parameters = [
            'froms' => $this->froms($fromRepository),
            'paginator' => $paginator,
            'alert' => $this->alert(),
            'max' => (int) $this->sR->getSetting('default_list_limit'),
        ];
        return $this->webViewRenderer->render('index', $parameters);
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param FromDropDownRepository $fromRepository
     * @return Response
     */
    public function delete(
        CurrentRoute $currentRoute,
        FromDropDownRepository $fromRepository,
    ): Response {
        try {
            $from = $this->from($currentRoute, $fromRepository);
            if ($from) {
                $this->fromService->deleteFromDropDown($from);
                $this->flashMessage('info', $this->translator->translate('record.successfully.deleted'));
                return $this->webService->getRedirectResponse('from/index');
            }
            return $this->webService->getRedirectResponse('from/index');
        } catch (Exception $e) {
            $this->flashMessage('danger', $e->getMessage());
            return $this->webService->getRedirectResponse('from/index');
        }
    }

    /**
     * @param Request $request
     * @param CurrentRoute $currentRoute
     * @param FormHydrator $formHydrator
     * @param FromDropDownRepository $fromRepository
     * @return Response
     */
    public function edit(
        Request $request,
        CurrentRoute $currentRoute,
        FormHydrator $formHydrator,
        FromDropDownRepository $fromRepository,
    ): Response {
        $from = $this->from($currentRoute, $fromRepository);
        if ($from) {
            $form = FromDropDownForm::show($from);
            $parameters = [
                'title' => $this->translator->translate('edit'),
                'actionName' => 'from/edit',
                'actionArguments' => ['id' => $from->reqId()],
                'errors' => [],
                'form' => $form,
            ];
            if ($request->getMethod() === Method::POST) {
                $body = $request->getParsedBody() ?? [];
                if ($formHydrator->populateFromPostAndValidate($form, $request) && is_array($body)) {
                    $this->fromService->saveFromDropDown($from, $body);
                    return $this->webService->getRedirectResponse('from/index');
                }
                $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
                $parameters['form'] = $form;
            }
            return $this->webViewRenderer->render('_form', $parameters);
        }
        return $this->webService->getRedirectResponse('from/index');
    }

    //For rbac refer to AccessChecker

    /**
     * @param CurrentRoute $curR
     * @param FromDropDownRepository $fR
     * @return FromDropDown|null
     */
    private function from(CurrentRoute $curR, FromDropDownRepository $fR): ?FromDropDown
    {
        return $fR->repoFromDropDownLoadedquery((int) $curR->getArgument('id'));
    }

    /**
     * @return \Yiisoft\Data\Cycle\Reader\EntityReader
     *
     * @psalm-return \Yiisoft\Data\Cycle\Reader\EntityReader<array-key, array|object>
     */
    private function froms(FromDropDownRepository $fromRepository): \Yiisoft\Data\Cycle\Reader\EntityReader
    {
        return $fromRepository->findAllPreloaded();
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param FromDropDownRepository $fromRepository
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function view(CurrentRoute $currentRoute, FromDropDownRepository $fromRepository): \Psr\Http\Message\ResponseInterface
    {
        $from = $this->from($currentRoute, $fromRepository);
        if ($from) {
            $form = FromDropDownForm::show($from);
            $parameters = [
                'title' => $this->translator->translate('view'),
                'actionName' => 'from/view',
                'actionArguments' => ['id' => $from->reqId()],
                'errors' => [],
                'form' => $form,
                'from' => $from,
            ];
            return $this->webViewRenderer->render('_view', $parameters);
        }
        return $this->webService->getRedirectResponse('from/index');
    }
}
