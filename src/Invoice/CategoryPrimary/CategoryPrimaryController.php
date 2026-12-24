<?php

declare(strict_types=1);

namespace App\Invoice\CategoryPrimary;

use App\Invoice\BaseController;
use App\Infrastructure\Persistence\CategoryPrimary\CategoryPrimary;
use App\Invoice\Setting\SettingRepository as sR;
use App\User\UserService;
use App\Service\WebControllerService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\Data\Paginator\PageToken;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Http\Method;
use Yiisoft\Router\HydratorAttribute\RouteArgument;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;
use Cycle\Database\Exception\StatementException\ConstrainException;
use Exception;

final class CategoryPrimaryController extends BaseController
{
    protected string $controllerName = 'invoice/categoryprimary';

    public function __construct(
        private CategoryPrimaryService $categoryPrimaryService,
        private DataResponseFactoryInterface $factory,
        SessionInterface $session,
        sR $sR,
        TranslatorInterface $translator,
        UserService $userService,
        WebViewRenderer $webViewRenderer,
        WebControllerService $webService,
        Flash $flash,
    ) {
        parent::__construct($webService, $userService, $translator, $webViewRenderer, $session, $sR, $flash);
        $this->categoryPrimaryService = $categoryPrimaryService;
        $this->factory = $factory;
    }

    /**
     * @param Request $request
     * @param FormHydrator $formHydrator
     * @return Response
     */
    public function add(
        Request $request,
        FormHydrator $formHydrator,
        CategoryPrimaryRepository $categoryPrimaryRepository,
    ): Response {
        $categoryPrimary = new CategoryPrimary();
        $form = new CategoryPrimaryForm($this->translator);
        $parameters = [
            'title' => $this->translator->translate('add'),
            'actionName' => 'categoryprimary/add',
            'actionArguments' => [],
            'errors' => [],
            'form' => $form,
        ];

        if ($request->getMethod() === Method::POST) {
            $body = $request->getParsedBody() ?? [];
            if (is_array($body)) {
                if ($formHydrator->populateFromPostAndValidate($form, $request)) {
                    $codeError = $this->codeInUseError($categoryPrimaryRepository, $body, null)
                        ?? $this->saveUnlessCodeTaken($categoryPrimary, $body);
                    if (null === $codeError) {
                        return $this->webService->getRedirectResponse('categoryprimary/index');
                    }
                    $parameters['codeError'] = $codeError;
                } else {
                    $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
                }
                $parameters['form'] = $form;
            } // is_array($body)
        }
        return $this->webViewRenderer->render('_form', $parameters);
    }

    public function index(
        Request $request,
        CategoryPrimaryRepository $categoryPrimaryRepository,
        sR $settingRepository,
        #[RouteArgument('page')]
        int $page = 1,
    ): Response {
        $categoryPrimary = $categoryPrimaryRepository->findAllPreloaded();
        // Page links are ?page=N: the query wins over the route.
        $query = $request->getQueryParams();
        $page = isset($query['page']) ? (int) $query['page'] : $page;
        $currentPageNeverZero = $page > 0 ? $page : 1;
        $paginator = (new OffsetPaginator($categoryPrimary))
        ->withPageSize($settingRepository->positiveListLimit())
        ->withCurrentPage($currentPageNeverZero)
        ->withToken(PageToken::next((string) $page));
        $parameters = [
            'categoryprimarys' => $this->categoryprimaries($categoryPrimaryRepository),
            'paginator' => $paginator,
            'alert' => $this->alert(),
            'defaultPageSizeOffsetPaginator' => $settingRepository->getSetting('default_list_limit')
                                                          ? (int) $settingRepository->getSetting('default_list_limit') : 1,
        ];
        return $this->webViewRenderer->render('index', $parameters);
    }

    /**
     * @param CategoryPrimaryRepository $categoryPrimaryRepository
     * @param int $id
     * @return Response
     */
    public function delete(
        CategoryPrimaryRepository $categoryPrimaryRepository,
        #[RouteArgument('id')]
        int $id,
    ): Response {
        try {
            if ($id) {
                $categoryPrimary = $this->categoryprimary($categoryPrimaryRepository, $id);
                if ($categoryPrimary) {
                    $this->categoryPrimaryService->deleteCategoryPrimary($categoryPrimary);
                    $this->flashMessage(
                        'info',
                        $this->translator->translate('record.successfully.deleted')
                    );
                }
            }
            return $this->webService->getRedirectResponse('categoryprimary/index');
            // catch the foreign key constraint
        } catch (Exception $e) {
            unset($e);
            $this->flashMessage('danger', $this->translator->translate('cannot.delete'));
            return $this->webService->getRedirectResponse('categoryprimary/index');
        }
    }

    public function edit(
        Request $request,
        FormHydrator $formHydrator,
        CategoryPrimaryRepository $categoryPrimaryRepository,
        #[RouteArgument('id')]
        int $id,
    ): Response {
        $categoryprimary = $id
            ? $this->categoryprimary($categoryPrimaryRepository, $id)
            : null;
        if (!$categoryprimary) {
            return $this->webService->getRedirectResponse('categoryprimary/index');
        }
        $form = CategoryPrimaryForm::show($categoryprimary, $this->translator);
        $parameters = [
            'title' => $this->translator->translate('edit'),
            'actionName' => 'categoryprimary/edit',
            'actionArguments' => ['id' => $id],
            'errors' => [],
            'form' => $form,
            'category_primaries' => $categoryPrimaryRepository->findAllPreloaded(),
        ];
        if ($request->getMethod() === Method::POST) {
            return $this->editPosted(
                $request,
                $formHydrator,
                $categoryPrimaryRepository,
                $categoryprimary,
                $form,
                $parameters,
                $id,
            );
        }
        return $this->webViewRenderer->render('_form', $parameters);
    }

    /**
     * The edit form posted: save it and go to the list, or show the form again
     * with what is wrong (validation errors, or a calendar code in use).
     *
     * @param array<string, mixed> $parameters the form's view parameters
     */
    private function editPosted(
        Request $request,
        FormHydrator $formHydrator,
        CategoryPrimaryRepository $categoryPrimaryRepository,
        CategoryPrimary $categoryprimary,
        CategoryPrimaryForm $form,
        array $parameters,
        int $id,
    ): Response {
        $body = $request->getParsedBody() ?? [];
        if (is_array($body)) {
            if ($formHydrator->populateFromPostAndValidate($form, $request)) {
                $codeError = $this->codeInUseError(
                    $categoryPrimaryRepository,
                    $body,
                    $id
                ) ?? $this->saveUnlessCodeTaken($categoryprimary, $body);
                if (null === $codeError) {
                    return $this->webService->getRedirectResponse(
                        'categoryprimary/index'
                    );
                }
                $parameters['codeError'] = $codeError;
            } else {
                $parameters['errors'] = $form->getValidationResult()
                    ->getErrorMessagesIndexedByProperty();
            }
            $parameters['form'] = $form;
        }
        return $this->webViewRenderer->render('_form', $parameters);
    }

    /**
     * Saves the area. A unique-index violation, which is what two simultaneous saves of the same calendar code
     * produce once the pre-check has passed for both, is returned as the message to show, not thrown.
     *
     * @param array<array-key, mixed> $body
     */
    private function saveUnlessCodeTaken(CategoryPrimary $categoryPrimary, array $body): ?string
    {
        try {
            $this->categoryPrimaryService->saveCategoryPrimary($categoryPrimary, $body);
        } catch (ConstrainException) {
            return $this->translator->translate('category.primary.code.in.use');
        }
        return null;
    }

    /**
     * The message to show when the posted calendar code belongs to another category primary, else null.
     *
     * @param array<array-key, mixed> $body
     */
    private function codeInUseError(CategoryPrimaryRepository $categoryPrimaryRepository, array $body, ?int $exceptId): ?string
    {
        $code = CategoryPrimaryService::normaliseCode((string) ($body['abbreviated_name_code'] ?? ''));
        if (null !== $code && $categoryPrimaryRepository->repoCodeInUse($code, $exceptId)) {
            return $this->translator->translate('category.primary.code.in.use');
        }
        return null;
    }

    /**
     * @param CategoryPrimaryRepository $categoryPrimaryRepository
     * @param int $id
     * @return CategoryPrimary|null
     */
    private function categoryprimary(CategoryPrimaryRepository $categoryPrimaryRepository, int $id): ?CategoryPrimary
    {
        return $categoryPrimaryRepository->repoCategoryPrimaryQuery($id);
    }

    /**
     * @return \Yiisoft\Data\Cycle\Reader\EntityReader
     *
     * @psalm-return \Yiisoft\Data\Cycle\Reader\EntityReader<array-key, array|object>
     */
    private function categoryprimaries(CategoryPrimaryRepository $categoryPrimaryRepository): \Yiisoft\Data\Cycle\Reader\EntityReader
    {
        return $categoryPrimaryRepository->findAllPreloaded();
    }

    /**
     * @param CategoryPrimaryRepository $categoryPrimaryRepository
     * @param int $id
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function view(CategoryPrimaryRepository $categoryPrimaryRepository, #[RouteArgument('id')] int $id): \Psr\Http\Message\ResponseInterface
    {
        if ($id) {
            $category_primary = $this->categoryprimary($categoryPrimaryRepository, $id);
            if ($category_primary) {
                $form = CategoryPrimaryForm::show($category_primary, $this->translator);
                $parameters = [
                    'title' => $this->translator->translate('view'),
                    'actionName' => 'categoryprimary/view',
                    'actionArguments' => ['id' => $id],
                    'form' => $form,
                    'category_primary' => $category_primary,
                ];
                return $this->webViewRenderer->render('_view', $parameters);
            }
        }
        return $this->webService->getRedirectResponse('categoryprimary/index');
    }
}
