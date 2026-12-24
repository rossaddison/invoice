<?php

declare(strict_types=1);

namespace App\Invoice\Unit;

use App\Invoice\BaseController;
use App\Infrastructure\Persistence\Unit\Unit;
use App\Invoice\Setting\SettingRepository as sR;
use App\Invoice\UnitPeppol\UnitPeppolRepository;
use App\Service\WebControllerService;
use App\User\UserService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Http\Method;
use Yiisoft\Input\Http\Attribute\Parameter\Query;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\HydratorAttribute\RouteArgument;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final class UnitController extends BaseController
{
    protected string $controllerName = 'invoice/unit';

    public function __construct(
        private UnitService $unitService,
        SessionInterface $session,
        sR $sR,
        TranslatorInterface $translator,
        UserService $userService,
        WebViewRenderer $webViewRenderer,
        WebControllerService $webService,
        Flash $flash,
    ) {
        parent::__construct($webService, $userService, $translator, $webViewRenderer, $session, $sR, $flash);
        $this->unitService = $unitService;
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param UnitRepository $unitRepository
     * @param UnitPeppolRepository $upR
     */
    public function index(
        CurrentRoute $currentRoute,
        UnitRepository $unitRepository,
        UnitPeppolRepository $upR,
        #[Query('page')]
        ?string $queryPage = null,
    ): \Psr\Http\Message\ResponseInterface {
        $units = $this->units($unitRepository);
        $pageNum = (int) ($queryPage ?? $currentRoute->getArgument('page', '1'));
        $currentPageNeverZero = $pageNum > 0 ? $pageNum : 1;
        $paginator = (new OffsetPaginator($units))
            ->withPageSize($this->sR->positiveListLimit())
            ->withCurrentPage($currentPageNeverZero);
        $parameters = [
            'alert' => $this->alert(),
            'paginator' => $paginator,
            'upR' => $upR,
            'units' => $units,
        ];
        return $this->webViewRenderer->render('index', $parameters);
    }

    /**
     * @param Request $request
     * @param FormHydrator $formHydrator
     * @return Response
     */
    public function add(Request $request, FormHydrator $formHydrator): Response
    {
        $unit = new Unit();
        $form = new UnitForm();
        $parameters = [
            'title' => $this->translator->translate('add'),
            'actionName' => 'unit/add',
            'actionArguments' => [],
            'form' => $form,
            'errors' => [],
        ];
        if ($request->getMethod() === Method::POST) {
            if ($formHydrator->populateFromPostAndValidate($form, $request)) {
                $body = $request->getParsedBody() ?? [];
                if (is_array($body)) {
                    $this->unitService->saveUnit($unit, $body);
                    $this->flashMessage('info', $this->translator->translate('record.successfully.created'));
                    return $this->webService->getRedirectResponse('unit/index');
                }
            }
            $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
            $parameters['form'] = $form;
        }
        return $this->webViewRenderer->render('__form', $parameters);
    }

    /**
     * @param Request $request
     * @param string $unit_id
     * @param UnitRepository $unitRepository
     * @param FormHydrator $formHydrator
     * @return Response
     */
    public function edit(
        Request $request,
        #[RouteArgument('unit_id')]
        string $unit_id,
        UnitRepository $unitRepository,
        FormHydrator $formHydrator,
    ): Response {
        $unit = $this->unit((int) $unit_id, $unitRepository);
        if ($unit) {
            $form = UnitForm::show($unit);
            $parameters = [
                'title' => $this->translator->translate('unit.edit'),
                'actionName' => 'unit/edit',
                'actionArguments' => ['unit_id' => $unit_id],
                'form' => $form,
                'errors' => [],
            ];
            if ($request->getMethod() === Method::POST) {
                if ($formHydrator->populateFromPostAndValidate($form, $request)) {
                    $body = $request->getParsedBody() ?? [];
                    if (is_array($body)) {
                        $this->unitService->saveUnit($unit, $body);
                        $this->flashMessage('info', $this->translator->translate('record.successfully.updated'));
                        return $this->webService->getRedirectResponse('unit/index');
                    }
                }
                $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
                $parameters['form'] = $form;
            }
            return $this->webViewRenderer->render('__form', $parameters);
        }
        return $this->webService->getRedirectResponse('unit/index');
    }

    /**
     * @param string $unit_id
     * @param UnitRepository $unitRepository
     * @return Response
     */
    public function delete(#[RouteArgument('unit_id')] string $unit_id, UnitRepository $unitRepository): Response
    {
        try {
            /** @var Unit $unit */
            $unit = $this->unit((int) $unit_id, $unitRepository);
            $this->unitService->deleteUnit($unit);
            $this->flashMessage('success', $this->translator->translate('record.successfully.deleted'));
            return $this->webService->getRedirectResponse('unit/index');
        } catch (\Exception $e) {
            unset($e);
            $this->flashMessage('danger', $this->translator->translate('unit.history'));
            return $this->webService->getRedirectResponse('unit/index');
        }
    }

    /**
     * @param string $unit_id
     * @param UnitRepository $unitRepository
     */
    public function view(#[RouteArgument('unit_id')] string $unit_id, UnitRepository $unitRepository): \Psr\Http\Message\ResponseInterface
    {
        $unit = $this->unit((int) $unit_id, $unitRepository);
        if (null !== $unit) {
            $form = UnitForm::show($unit);
            $parameters = [
                'title' => $this->translator->translate('view'),
                'actionName' => 'unit/view',
                'actionArguments' => ['unit_id' => $unit_id],
                'form' => $form,
            ];
            return $this->webViewRenderer->render('__view', $parameters);
        }
        return $this->webService->getRedirectResponse('unit/index');
    }

    /**
     * @param int $unit_id
     * @param UnitRepository $unitRepository
     * @return Unit|null
     */
    private function unit(int $unit_id, UnitRepository $unitRepository): ?Unit
    {
        return $unitRepository->repoUnitquery($unit_id);
    }

    /**
     * @return \Yiisoft\Data\Cycle\Reader\EntityReader
     *
     * @psalm-return \Yiisoft\Data\Cycle\Reader\EntityReader<array-key, array|object>
     */
    private function units(UnitRepository $unitRepository): \Yiisoft\Data\Cycle\Reader\EntityReader
    {
        return $unitRepository->findAllPreloaded();
    }
}
