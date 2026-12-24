<?php

declare(strict_types=1);

namespace App\Invoice\InvAllowanceCharge;

use App\Auth\Permissions;
use App\Invoice\BaseController;
use App\Infrastructure\Persistence\InvAllowanceCharge\InvAllowanceCharge;
use App\Invoice\AllowanceCharge\AllowanceChargeRepository;
use App\Invoice\InvAllowanceCharge\InvAllowanceChargeRepository as aciR;
use App\Invoice\Setting\SettingRepository as sR;
use App\User\UserService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\Http\Method;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\HydratorAttribute\RouteArgument;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;
use Exception;

final class InvAllowanceChargeController extends BaseController
{
    protected string $controllerName = 'invoice/invallowancecharge';
    private const ROUTE_INDEX = 'invallowancecharge/index';
    private InvAllowanceChargeService $invallowancechargeService;
    private const PARAM_OPTIONS_DATA_ALLOWANCE_CHARGES = 'optionsDataAllowanceCharges';

    public function __construct(
        InvAllowanceChargeControllerDeps $d,
        SessionInterface $session,
        sR $sR,
        TranslatorInterface $translator,
        UserService $userService,
        WebViewRenderer $webViewRenderer,
        Flash $flash,
    ) {
        parent::__construct($d->webService, $userService, $translator, $webViewRenderer, $session, $sR, $flash);
        $this->invallowancechargeService = $d->invallowancechargeService;
    }

    /**
     * @param Request $request
     * @param CurrentRoute $currentRoute
     * @param FormHydrator $formHydrator
     * @param AllowanceChargeRepository $allowanceChargeRepository
     * @return Response
     */
    public function add(
        Request $request,
        CurrentRoute $currentRoute,
        FormHydrator $formHydrator,
        AllowanceChargeRepository $allowanceChargeRepository,
    ): Response {
        $invAllowanceCharge = new InvAllowanceCharge();
        $inv_id = $currentRoute->getArgument('inv_id');
        $form = new InvAllowanceChargeForm();
        $parameters = [
            'title' => $this->translator->translate('add'),
            'actionName' => 'invallowancecharge/add',
            'actionArguments' => ['inv_id' => $inv_id],
            'errors' => [],
            'form' => $form,
            self::PARAM_OPTIONS_DATA_ALLOWANCE_CHARGES => $allowanceChargeRepository->optionsDataAllowanceCharges(),
            'acTemplateData' => $allowanceChargeRepository->acTemplateDataForJs(),
        ];

        if ($request->getMethod() === Method::POST) {
            $body = $request->getParsedBody() ?? [];
            if (is_array($body)) {
                $body['inv_id'] = $inv_id;
                if ($formHydrator->populateFromPostAndValidate($form, $request)) {
                    $this->invallowancechargeService->saveInvAllowanceCharge($invAllowanceCharge, $body);
                    // Redirect to the inv / view after adding an overall allowance or charge
                    // The inv view will automatically recalculate the totals using NumberHelper calculate_inv
                    return $this->webService->getRedirectResponse('inv/view', ['id' => $inv_id]);
                }
                $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
                $parameters['form'] = $form;
            } // is_array
        }
        return $this->webViewRenderer->render('modal_add_allowance_charge_form', $parameters);
    }

    /**
     * @return Response
     */
    public function index(
        aciR $aciR,
        Request $request,
        #[RouteArgument('_language')]
        string $_language,
        #[RouteArgument('page')]
        string $page = '1',
    ): Response {
        $q = $request->getQueryParams();
        $queryPage = isset($q['page']) ? (string) $q['page'] : null;
        $querySort = isset($q['sort']) ? (string) $q['sort'] : null;
        $queryFilterInvNumber = isset($q['filterInvNumber']) ? (string) $q['filterInvNumber'] : null;
        $queryFilterReasonCode = isset($q['filterReasonCode']) ? (string) $q['filterReasonCode'] : null;
        $queryFilterReason = isset($q['filterReason']) ? (string) $q['filterReason'] : null;
        // If the language dropdown changes
        $this->session->set('_language', $_language);
        $invAllowanceCharges = $aciR->findAllPreloaded();
        if (isset($queryFilterReasonCode) && !empty($queryFilterReasonCode)) {
            $invAllowanceCharges = $aciR->repoReasonCodeQuery($queryFilterReasonCode);
        }
        if (isset($queryFilterReason) && !empty($queryFilterReason)) {
            $invAllowanceCharges = $aciR->repoReasonQuery($queryFilterReason);
        }
        if (isset($queryFilterInvNumber) && !empty($queryFilterInvNumber)) {
            $invAllowanceCharges = $aciR->repoInvNumberQuery($queryFilterInvNumber);
        }
        $page = $queryPage ?? $page;
        $parameters = [
            'defaultPageSizeOffsetPaginator' => (int) $this->sR->getSetting('default_list_limit') ?: 1,
            'invAllowanceCharges' => $invAllowanceCharges,
            'optionsDataInvNumberDropDownFilter' => $this->optionsDataInvNumberFilter($aciR),
            'page' => (int) $page > 0 ? (int) $page : 1,
            'sortString' => $querySort ?? '-id',
            'alert' => $this->alert(),
        ];
        return $this->webViewRenderer->render('index', $parameters);
    }

    /**
     * @param aciR $aciR
     * @return array
     */
    public function optionsDataInvNumberFilter(aciR $aciR): array
    {
        $optionsDataInvNumbers = [];
        $acis = $aciR->findAllPreloaded();
        /**
         * @var InvAllowanceCharge $invAllowanceCharge
         */
        foreach ($acis as $invAllowanceCharge) {
            $invNumber = $invAllowanceCharge->getInv()?->getNumber();
            if (($invNumber ?? '') !== ''
                && !in_array($invNumber, $optionsDataInvNumbers, true)) {
                $optionsDataInvNumbers[$invNumber] = $invNumber;
            }
        }
        return $optionsDataInvNumbers;
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param InvAllowanceChargeRepository $invAllowanceChargeRepository
     * @return Response
     */
    public function delete(
        CurrentRoute $currentRoute,
        InvAllowanceChargeRepository $invAllowanceChargeRepository,
    ): Response {
        try {
            $invAllowanceCharge = $this->invallowancecharge($currentRoute, $invAllowanceChargeRepository);
            if ($invAllowanceCharge) {
                $invId = $invAllowanceCharge->reqId();
                $this->invallowancechargeService->deleteInvAllowanceCharge($invAllowanceCharge);
                $this->flashMessage('info', $this->translator->translate('record.successfully.deleted'));
                return $this->webService->getRedirectResponse('inv/view', ['id' => $invId]);
            }
            return $this->webService->getRedirectResponse(self::ROUTE_INDEX);
        } catch (Exception $e) {
            $this->flashMessage('danger', $e->getMessage());
            return $this->webService->getRedirectResponse(self::ROUTE_INDEX);
        }
    }

    public function edit(
        Request $request,
        CurrentRoute $currentRoute,
        FormHydrator $formHydrator,
        AllowanceChargeRepository $allowanceChargeRepository,
        InvAllowanceChargeRepository $invAllowanceChargeRepository,
    ): Response {
        $invAllowanceCharge = $this->invallowancecharge($currentRoute, $invAllowanceChargeRepository);
        if ($invAllowanceCharge) {
            $inv_id = $invAllowanceCharge->reqInvId();
            $form = InvAllowanceChargeForm::show($invAllowanceCharge, $inv_id);
            $parameters = [
                'title' => $this->translator->translate('allowance.or.charge'),
                'actionName' => 'invallowancecharge/edit',
                'actionArguments' => ['id' => $invAllowanceCharge->reqId()],
                'errors' => [],
                'form' => $form,
                self::PARAM_OPTIONS_DATA_ALLOWANCE_CHARGES => $allowanceChargeRepository->optionsDataAllowanceCharges(),
            ];
            if ($request->getMethod() === Method::POST) {
                $body = $request->getParsedBody() ?? [];
                if ($formHydrator->populateFromPostAndValidate($form, $request) && is_array($body)) {
                    $this->invallowancechargeService->saveInvAllowanceCharge($invAllowanceCharge, $body);
                    return $this->webService->getRedirectResponse(self::ROUTE_INDEX);
                }
                $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
                $parameters['form'] = $form;
            }
            return $this->webViewRenderer->render('_form', $parameters);
        }
        return $this->webService->getRedirectResponse(self::ROUTE_INDEX);
    }

    //For rbac refer to AccessChecker

    /**
     * @param CurrentRoute $currentRoute
     * @param InvAllowanceChargeRepository $invallowancechargeRepository
     * @return InvAllowanceCharge|null
     */
    private function invallowancecharge(CurrentRoute $currentRoute, InvAllowanceChargeRepository $invallowancechargeRepository): ?InvAllowanceCharge
    {
        $id = $currentRoute->getArgument('id');
        if (null !== $id) {
            return $invallowancechargeRepository->repoInvAllowanceChargeLoadedquery((int) $id);
        }
        return null;
    }

    /**
     * @return \Yiisoft\Data\Cycle\Reader\EntityReader
     *
     * @psalm-return \Yiisoft\Data\Cycle\Reader\EntityReader<array-key, array|object>
     */
    private function invallowancecharges(InvAllowanceChargeRepository $invallowancechargeRepository): \Yiisoft\Data\Cycle\Reader\EntityReader
    {
        return $invallowancechargeRepository->findAllPreloaded();
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param InvAllowanceChargeRepository $invallowancechargeRepository
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function view(
        CurrentRoute $currentRoute,
        InvAllowanceChargeRepository $invallowancechargeRepository,
        AllowanceChargeRepository $allowanceChargeRepository,
    ): \Psr\Http\Message\ResponseInterface {
        $invAllowanceCharge = $this->invallowancecharge($currentRoute, $invallowancechargeRepository);
        if ($invAllowanceCharge) {
            $inv_id = $invAllowanceCharge->reqInvId();
            $form = InvAllowanceChargeForm::show($invAllowanceCharge, $inv_id);
            $parameters = [
                'title' => $this->translator->translate('view'),
                'actionName' => 'invallowancecharge/view',
                'actionArguments' => ['id' => $invAllowanceCharge->reqId()],
                'form' => $form,
                self::PARAM_OPTIONS_DATA_ALLOWANCE_CHARGES => $allowanceChargeRepository->optionsDataAllowanceCharges(),
            ];
            return $this->webViewRenderer->render('_view', $parameters);
        }
        return $this->webService->getRedirectResponse(self::ROUTE_INDEX);
    }
}
