<?php

declare(strict_types=1);

namespace App\Invoice\ItemLookup;

use App\Auth\Permissions;
use App\Invoice\BaseController;
use App\Infrastructure\Persistence\ItemLookup\ItemLookup;
use App\Invoice\Setting\SettingRepository as sR;
use App\User\UserService;
use App\Service\WebControllerService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Input\Http\Attribute\Parameter\Query;
use Yiisoft\Http\Method;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final class ItemLookupController extends BaseController
{
    protected string $controllerName = 'invoice/itemlookup';

    public function __construct(
        private ItemLookupService $itemlookupService,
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
        $this->itemlookupService = $itemlookupService;
    }

    /**
     * @param ItemLookupRepository $itemlookupRepository
     */
    public function index(
        ItemLookupRepository $itemlookupRepository,
        #[Query('page')]
        ?string $queryPage = null,
    ): \Psr\Http\Message\ResponseInterface {
        $itemLookups = $this->itemlookups($itemlookupRepository);
        $paginator = (new OffsetPaginator($itemLookups))
            ->withPageSize($this->sR->positiveListLimit())
            ->withCurrentPage(max(1, (int) $queryPage));
        $parameters = [
            'paginator' => $paginator,
            'alert' => $this->alert(),
        ];
        return $this->webViewRenderer->render('index', $parameters);
    }

    /**
     * @param Request $request
     * @param FormHydrator $formHydrator
     * @return Response
     */
    public function add(
        Request $request,
        FormHydrator $formHydrator,
    ): Response {
        $itemLookup = new ItemLookup();
        $form = new ItemLookupForm();
        $parameters = [
            'title' => $this->translator->translate('add'),
            'actionName' => 'itemlookup/add',
            'actionArguments' => [],
            'errors' => [],
            'form' => $form,
        ];
        if ($request->getMethod() === Method::POST) {
            $body = $request->getParsedBody() ?? [];
            if ($formHydrator->populateFromPostAndValidate($form, $request) && is_array($body)) {
                $this->itemlookupService->saveItemLookup($itemLookup, $body);
                return $this->webService->getRedirectResponse(
                    'itemlookup/index'
                );
            }
            $parameters['errors'] =
              $form->getValidationResult()->getErrorMessagesIndexedByProperty();
            $parameters['form'] = $form;
        }
        return $this->webViewRenderer->render('_form', $parameters);
    }

    /**
     * @param Request $request
     * @param CurrentRoute $currentRoute
     * @param FormHydrator $formHydrator
     * @param ItemLookupRepository $itemlookupRepository
     * @return Response
     */
    public function edit(
        Request $request,
        CurrentRoute $currentRoute,
        FormHydrator $formHydrator,
        ItemLookupRepository $itemlookupRepository,
    ): Response {
        $lookup = $this->itemlookup($currentRoute, $itemlookupRepository);
        if (null !== $lookup) {
            $form = ItemLookupForm::show($lookup);
            $parameters = [
                'title' => $this->translator->translate('edit'),
                'actionName' => 'itemlookup/edit',
                'actionArguments' => ['id' => $lookup->reqId()],
                'errors' => [],
                'form' => $form,
            ];
            if ($request->getMethod() === Method::POST) {
                $body = $request->getParsedBody() ?? [];
                if ($formHydrator->populateFromPostAndValidate($form, $request) && is_array($body)) {
                    $this->itemlookupService->saveItemLookup($lookup, $body);
                    return $this->webService->getRedirectResponse(
                        'itemlookup/index'
                    );
                }
                $parameters['errors'] =
                $form->getValidationResult()->getErrorMessagesIndexedByProperty();
                $parameters['form'] = $form;
            }
            return $this->webViewRenderer->render('_form', $parameters);
        }
        return $this->webService->getNotFoundResponse();
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param ItemLookupRepository $itemlookupRepository
     * @return Response
     */
    public function delete(
        CurrentRoute $currentRoute,
        ItemLookupRepository $itemlookupRepository,
    ): Response {
        $lookup = $this->itemlookup($currentRoute, $itemlookupRepository);
        if ($lookup) {
            $this->itemlookupService->deleteItemLookup($lookup);
            return $this->webService->getRedirectResponse('itemlookup/index');
        }
        return $this->webService->getNotFoundResponse();
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param ItemLookupRepository $itemlookupRepository
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function view(
        CurrentRoute $currentRoute,
        ItemLookupRepository $itemlookupRepository,
    ): \Psr\Http\Message\ResponseInterface {
        $itemLookup = $this->itemlookup($currentRoute, $itemlookupRepository);
        if (null !== $itemLookup) {
            $form = ItemLookupForm::show($itemLookup);
            $parameters = [
                'title' => $this->translator->translate('view'),
                'actionName' => 'itemlookup/view',
                'actionArguments' => ['id' => $itemLookup->reqId()],
                'form' => $form,
            ];
            return $this->webViewRenderer->render('_view', $parameters);
        }
        return $this->webService->getNotFoundResponse();
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param ItemLookupRepository $itemlookupRepository
     * @return ItemLookup|null
     */
    private function itemlookup(
        CurrentRoute $currentRoute,
        ItemLookupRepository $itemlookupRepository
    ): ?ItemLookup {
        $id = (int) $currentRoute->getArgument('id');
        return $itemlookupRepository->repoItemLookupquery($id);
    }

    /**
     * @return \Yiisoft\Data\Cycle\Reader\EntityReader
     *
     * @psalm-return \Yiisoft\Data\Cycle\Reader\EntityReader<array-key, array|object>
     */
    private function itemlookups(ItemLookupRepository $itemlookupRepository): \Yiisoft\Data\Cycle\Reader\EntityReader
    {
        return $itemlookupRepository->findAllPreloaded();
    }
}
