<?php

declare(strict_types=1);

namespace App\Invoice\Company;

use App\Auth\Permissions;
use App\Invoice\BaseController;
use App\Infrastructure\Persistence\Company\Company;
use App\Invoice\Helpers\CountryHelper;
use App\Invoice\Setting\SettingRepository as sR;
use App\Service\WebControllerService;
use App\User\UserService;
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

final class CompanyController extends BaseController
{
    protected string $controllerName = 'invoice/company';

    public function __construct(
        private CompanyService $companyService,
        private \App\Widget\CompanyFormFields $formFields,
        SessionInterface $session,
        sR $sR,
        TranslatorInterface $translator,
        UserService $userService,
        WebViewRenderer $webViewRenderer,
        WebControllerService $webService,
        Flash $flash,
    ) {
        parent::__construct($webService, $userService, $translator, $webViewRenderer, $session, $sR, $flash);
        $this->companyService = $companyService;
    }

    /**
     * @param CompanyRepository $companyRepository
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function index(
        CompanyRepository $companyRepository,
        #[Query('page')]
        ?string $queryPage = null,
    ): \Psr\Http\Message\ResponseInterface {
        $this->rbac();
        $companies = $this->companies($companyRepository);
        $paginator = (new OffsetPaginator($companies))
            ->withPageSize($this->sR->positiveListLimit())
            ->withCurrentPage(max(1, (int) $queryPage));
        $parameters = [
            'paginator' => $paginator,
            'company_public' => $this->translator->translate('company.public'),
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
        $body = $request->getParsedBody() ?? [];
        $form = new CompanyForm();
        $countries = new CountryHelper();
        $parameters = [
            'title' => $this->translator->translate('add'),
            'actionName' => 'company/add',
            'actionArguments' => [],
            'errors' => [],
            'form' => $form,
            'formFields' => $this->formFields,
            'companyPublic' => $this->translator->translate('company.public'),
            'countries' => $countries->getCountryList('en'),
        ];

        if ($request->getMethod() === Method::POST) {
            if ($formHydrator->populateFromPostAndValidate($form, $request) && is_array($body)) {
                $this->companyService->saveCompany(new Company(), $body);
                return $this->webService->getRedirectResponse('company/index');
            }
            $parameters['form'] = $form;
            $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
        }
        return $this->webViewRenderer->render('_form', $parameters);
    }

    /**
     * @param Request $request
     * @param FormHydrator $formHydrator
     * @param CompanyRepository $companyRepository
     * @param CurrentRoute $currentRoute
     * @return Response
     */
    public function edit(
        Request $request,
        FormHydrator $formHydrator,
        CompanyRepository $companyRepository,
        CurrentRoute $currentRoute,
    ): Response {
        $company = $this->company($currentRoute, $companyRepository);
        if ($company) {
            $form = CompanyForm::show($company);
            $countries = new CountryHelper();
            $parameters = [
                'title' => $this->translator->translate('edit'),
                'actionName' => 'company/edit',
                'actionArguments' => ['id' => $company->reqId()],
                'errors' => [],
                'form' => $form,
                'formFields' => $this->formFields,
                'companyPublic' => $this->translator->translate('company.public'),
                'countries' => $countries->getCountryList('en'),
            ];
            if ($request->getMethod() === Method::POST) {
                $body = $request->getParsedBody() ?? [];
                if ($formHydrator->populateFromPostAndValidate($form, $request) && is_array($body)) {
                    $this->companyService->saveCompany($company, $body);
                    return $this->webService->getRedirectResponse('company/index');
                }
                $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
                $parameters['form'] = $form;
            }
            return $this->webViewRenderer->render('_form', $parameters);
        }
        return $this->webService->getRedirectResponse('company/index');
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param CompanyRepository $companyRepository
     * @return Response
     */
    public function delete(
        CurrentRoute $currentRoute,
        CompanyRepository $companyRepository,
    ): Response {
        $company = $this->company($currentRoute, $companyRepository);
        if ($company) {
            $this->companyService->deleteCompany($company);
            $this->flashMessage('info', $this->translator->translate('company.deleted'));
        }
        return $this->webService->getRedirectResponse('company/index');
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param CompanyRepository $companyRepository
     * @return Response
     */
    public function view(
        CurrentRoute $currentRoute,
        CompanyRepository $companyRepository,
    ): Response {
        $company = $this->company($currentRoute, $companyRepository);
        if ($company) {
            $form = CompanyForm::show($company);
            $parameters = [
                'title' => $this->translator->translate('view'),
                'actionName' => 'company/view',
                'actionArguments' => ['id' => $company->reqId()],
                'companyPublic' => $this->translator->translate('company.public'),
                'form' => $form,
            ];
            return $this->webViewRenderer->render('_view', $parameters);
        }
        return $this->webService->getRedirectResponse('company/index');
    }

    /**
     * @return Response|true
     */
    /** @psalm-suppress UnusedReturnValue */
    private function rbac(): bool|Response
    {
        $canEdit = $this->userService->hasPermission(Permissions::EDIT_INV);
        if (!$canEdit) {
            $this->flashMessage('warning', $this->translator->translate('permission'));
            return $this->webService->getRedirectResponse('company/index');
        }
        return $canEdit;
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param CompanyRepository $companyRepository
     * @return Company|null
     */
    private function company(CurrentRoute $currentRoute, CompanyRepository $companyRepository): ?Company
    {
        $id = (int) $currentRoute->getArgument('id');
        return $companyRepository->repoCompanyquery($id);
    }

    /**
     * @return \Yiisoft\Data\Cycle\Reader\EntityReader
     *
     * @psalm-return \Yiisoft\Data\Cycle\Reader\EntityReader<array-key, array|object>
     */
    private function companies(CompanyRepository $companyRepository): \Yiisoft\Data\Cycle\Reader\EntityReader
    {
        return $companyRepository->findAllPreloaded();
    }
}
