<?php

declare(strict_types=1);

namespace App\Invoice\CompanyPrivate;

use App\Auth\Permissions;
use App\Invoice\BaseController;
use App\Invoice\Company\CompanyRepository;
use App\Infrastructure\Persistence\CompanyPrivate\CompanyPrivate;
use App\Invoice\Setting\SettingRepository as sR;
use App\Service\WebControllerService;
use App\User\UserService;
use App\Widget\CompanyPrivateFormFields;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Input\Http\Attribute\Parameter\Query;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Http\Method;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Security\Random;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Validator\ValidatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final class CompanyPrivateController extends BaseController
{
    protected string $controllerName = 'invoice/companyprivate';

    public function __construct(
        private CompanyPrivateService $companyPrivateService,
        private CompanyPrivateFormFields $formFields,
        private ValidatorInterface $validator,
        SessionInterface $session,
        sR $sR,
        TranslatorInterface $translator,
        UserService $userService,
        WebViewRenderer $webViewRenderer,
        WebControllerService $webService,
        Flash $flash,
    ) {
        parent::__construct($webService, $userService, $translator, $webViewRenderer, $session, $sR, $flash);
        $this->companyPrivateService = $companyPrivateService;
    }

    /**
     * @param CompanyPrivateRepository $companyprivateRepository
     */
    public function index(
        CompanyPrivateRepository $companyprivateRepository,
        #[Query('page')]
        ?string $queryPage = null,
    ): \Psr\Http\Message\ResponseInterface {
        $canEdit = $this->rbac();
        $paginator = (new OffsetPaginator(
            $this->companyprivates($companyprivateRepository),
        ))
            ->withPageSize($this->sR->positiveListLimit())
            ->withCurrentPage(max(1, (int) $queryPage));
        $parameters = [
            'canEdit' => $canEdit,
            'paginator' => $paginator,
            'alert' => $this->alert(),
        ];

        return $this->webViewRenderer->render('index', $parameters);
    }

    /**
     * @param Request $request
     * @param FormHydrator $formHydrator
     * @param CompanyRepository $companyRepository
     * @return Response
     */
    public function add(
        Request $request,
        FormHydrator $formHydrator,
        CompanyRepository $companyRepository,
    ): Response {
        $company_private = new CompanyPrivate();
        $form = new CompanyPrivateForm();
        $parameters = [
            'title' => $this->translator->translate('add'),
            'actionName' => 'companyprivate/add',
            'actionArguments' => [],
            'errors' => [],
            'form' => $form,
            'formFields' => $this->formFields,
            'companies' => $companyRepository->findAllPreloaded(),
            'company_public' => $this->translator->translate('company.public'),
        ];
        $aliases = $this->sR->getCompanyPrivateLogosFolderAliases();
        $targetPath = $aliases->get('@company_private_logos');
        $targetPublicPath = $aliases->get('@public_logo');
        if (!is_writable($targetPath)) {
            $this->flashMessage('warning', $this->translator->translate('is.not.writable'));
            return $this->webService->getRedirectResponse('companyprivate/index');
        }
        if ($request->getMethod() === Method::POST) {
            return $this->submitAdd(
                $request,
                $formHydrator,
                $company_private,
                $form,
                $parameters,
                $targetPath,
                $targetPublicPath,
            );
        }
        $parameters['alert'] = $this->alert();
        return $this->webViewRenderer->render('_form', $parameters);
    }

    /**
     * The submitted add form: a refused logo puts the form back with the
     * reason, a valid one is stored and the record saved.
     *
     * @param array<string, array|object|string> $parameters
     */
    private function submitAdd(
        Request $request,
        FormHydrator $formHydrator,
        CompanyPrivate $company_private,
        CompanyPrivateForm $form,
        array $parameters,
        string $targetPath,
        string $targetPublicPath,
    ): Response {
        $body = $request->getParsedBody() ?? [];
        /** @var UploadedFileInterface|null $file */
        $file = $request->getUploadedFiles()['logo_filename'] ?? null;
        $problem = $this->logoUploadProblem($file);
        if (null !== $problem || !$file instanceof UploadedFileInterface) {
            $this->flashMessage('warning', (string) $problem);
            // keep what was typed: only the file needs replacing
            $formHydrator->populate($form, $body);
            $parameters['form'] = $form;
            $parameters['alert'] = $this->alert();
            return $this->webViewRenderer->render('_form', $parameters);
        }

        $originalFileName = basename((string) $file->getClientFilename());
        $spaceToUnderscore = preg_replace('/\s+/', '_', $originalFileName);

        if ($spaceToUnderscore !== null && is_array($body)) {
            $body['logo_filename'] = $this->processLogoFileUpload(
                $file,
                $targetPath,
                $targetPublicPath,
                $spaceToUnderscore
            );
            if ($formHydrator->populateAndValidate($form, $body)) {
                $this->companyPrivateService->saveCompanyPrivate(
                    $company_private,
                    $body,
                );
                $created = $this->translator->translate(
                    'record.successfully.created',
                );
                $this->flashMessage('info', $created);
                return $this->webService->getRedirectResponse(
                    'companyprivate/index',
                );
            }
            $result = $form->getValidationResult();
            $parameters['form'] = $form;
            $parameters['errors'] = $result->getErrorMessagesIndexedByProperty();
        }
        $parameters['alert'] = $this->alert();
        return $this->webViewRenderer->render('_form', $parameters);
    }

    private function processLogoFileUpload(
        UploadedFileInterface $file,
        string $targetPath,
        string $targetPublicPath,
        string $spaceToUnderscore,
    ): string {
        $fileInfo = pathinfo($spaceToUnderscore);
        $extension = isset($fileInfo['extension']) ? '.' . $fileInfo['extension'] : '';
        $modified_original_file_name = Random::string(4) . '_' . $fileInfo['filename'] . $extension;
        $target_file_name = $targetPath . '/' . $modified_original_file_name;
        $target_public_logo = $targetPublicPath . '/' . $modified_original_file_name;
        try {
            $file->moveTo($target_file_name);
        } catch (RuntimeException $e) {
            throw new CompanyPrivateException('Failed to move uploaded file.', 0, $e);
        }
        if (!copy($target_file_name, $target_public_logo)) {
            throw new CompanyPrivateException('Failed to copy file to public folder.');
        }
        return $modified_original_file_name;
    }

    /**
     * Whitelists extension, MIME type (sniffed from the real upload contents), and size.
     */
    private function logoCheck(): LogoUploadCheck
    {
        return new LogoUploadCheck($this->validator);
    }

    /**
     * The reason an uploaded logo cannot be used, in words the user can act
     * on, or null when it is fine.
     */
    private function logoUploadProblem(?UploadedFileInterface $file): ?string
    {
        if (!$file instanceof UploadedFileInterface
            || UPLOAD_ERR_NO_FILE === $file->getError()) {
            return $this->translator->translate('company.private.logo.no.file');
        }
        if (UPLOAD_ERR_OK !== $file->getError()) {
            $key = 'company.private.logo.upload.error';
            return $this->translator->translate($key, ['code' => $file->getError()]);
        }
        return $this->logoRefusedReason($file);
    }

    /**
     * Why the checks refuse a logo that did upload, or null when it passes.
     */
    private function logoRefusedReason(UploadedFileInterface $file): ?string
    {
        $reasons = $this->logoCheck()->problems($file);
        $key = 'company.private.logo.refused';
        $args = ['reasons' => implode(' ', $reasons)];
        return [] === $reasons
            ? null
            : $this->translator->translate($key, $args);
    }

    /**
     * Moves a freshly uploaded logo into place, refusing to overwrite an existing target.
     *
     * @return bool True if there was an error and no move took place.
     */
    public function fileUploadingErrors(
        UploadedFileInterface $file,
        string $target_file_name,
        string $target_public_logo,
    ): bool {
        if (file_exists($target_file_name) || file_exists($target_public_logo)) {
            return true;
        }
        try {
            $file->moveTo($target_file_name);
        } catch (RuntimeException) {
            return true;
        }
        return !copy($target_file_name, $target_public_logo);
    }

    /**
     * A new upload, already checked by edit(), replaces the previous logo, or
     * the existing one is kept (and the user told) if it cannot be stored.
     */
    private function resolveLogoFilename(
        bool $hasNewFile,
        ?UploadedFileInterface $file,
        string $targetFileName,
        string $targetPublicLogo,
        string $modifiedOriginalFileName,
        string $existingLogoFilename,
    ): string {
        if (!$hasNewFile || !$file instanceof UploadedFileInterface) {
            return $existingLogoFilename;
        }
        $notSaved = $this->fileUploadingErrors(
            $file,
            $targetFileName,
            $targetPublicLogo,
        );
        if ($notSaved) {
            $key = 'company.private.logo.not.saved';
            $this->flashMessage('warning', $this->translator->translate($key));
            return $existingLogoFilename;
        }
        return $modifiedOriginalFileName;
    }

    /**
     * @param Request $request
     * @param CurrentRoute $currentRoute
     * @param FormHydrator $formHydrator
     * @param CompanyPrivateRepository $companyprivateRepository
     * @param CompanyRepository $companyRepository
     * @return Response
     */
    public function edit(
        Request $request,
        CurrentRoute $currentRoute,
        FormHydrator $formHydrator,
        CompanyPrivateRepository $companyprivateRepository,
        CompanyRepository $companyRepository,
    ): Response {
        $company_private = $this->companyprivate(
            $currentRoute,
            $companyprivateRepository,
        );
        $aliases = $this->sR->getCompanyPrivateLogosFolderAliases();
        $targetPath = $aliases->get('@company_private_logos');
        $targetPublicPath = $aliases->get('@public_logo');
        if (!$company_private || !is_writable($targetPath)) {
            return $this->editRefused($company_private);
        }
        $form = CompanyPrivateForm::show($company_private);
        $parameters = [
            'title' => $this->translator->translate('edit'),
            'actionName' => 'companyprivate/edit',
            'actionArguments' => ['id' => $company_private->reqId()],
            'errors' => [],
            'form' => $form,
            'formFields' => $this->formFields,
            'companies' => $companyRepository->findAllPreloaded(),
            'company_public' => $this->translator->translate('setting.company'),
        ];
        if ($request->getMethod() === Method::POST) {
            return $this->submitEdit(
                $request,
                $formHydrator,
                $companyprivateRepository,
                $company_private,
                $form,
                $parameters,
                $targetPath,
                $targetPublicPath,
            );
        }
        $parameters['alert'] = $this->alert();
        return $this->webViewRenderer->render('_form', $parameters);
    }

    /**
     * Edit goes back to the list: with no record there is nothing to say, and
     * with a record the logo folder cannot be written to.
     */
    private function editRefused(?CompanyPrivate $company_private): Response
    {
        if ($company_private) {
            $this->flashMessage(
                'warning',
                $this->translator->translate('is.not.writable'),
            );
        }
        return $this->webService->getRedirectResponse('companyprivate/index');
    }

    /**
     * The submitted edit form: a refused logo puts the form back with the
     * reason and nothing is saved; otherwise the record is saved and a new
     * upload replaces the previous logo.
     *
     * @param array<string, array|object|string> $parameters
     */
    private function submitEdit(
        Request $request,
        FormHydrator $formHydrator,
        CompanyPrivateRepository $companyprivateRepository,
        CompanyPrivate $company_private,
        CompanyPrivateForm $form,
        array $parameters,
        string $targetPath,
        string $targetPublicPath,
    ): Response {
        /** @var array $body */
        $body = $request->getParsedBody() ?? [];
        // the filename before it was changed
        $existing_logo_filename = (string) (
            $body['existing_logo_filename']
            ?? ($company_private->getLogoFilename() ?? '')
        );
        // the file that has just been selected, if any
        /** @var UploadedFileInterface|null $file */
        $file = $request->getUploadedFiles()['logo_filename'] ?? null;
        $hasNewFile = $file instanceof UploadedFileInterface
            && $file->getError() !== UPLOAD_ERR_NO_FILE;
        $problem = $hasNewFile ? $this->logoUploadProblem($file) : null;
        if (null !== $problem) {
            // nothing is saved: say why and keep what was typed
            $this->flashMessage('warning', $problem);
            $body['logo_filename'] = $existing_logo_filename;
            $formHydrator->populate($form, $body);
            $parameters['form'] = $form;
            $parameters['alert'] = $this->alert();
            return $this->webViewRenderer->render('_form', $parameters);
        }
        $body['logo_filename'] = $hasNewFile
        ? (string) $file->getClientFilename()
        : $existing_logo_filename;
        if ($formHydrator->populateAndValidate($form, $body)) {
            // Replace the filename's spaces with underscores and add a random
            // string, preventing overwrites
            $modified_original_file_name = Random::string(4) . '_'
                . (string) preg_replace('/\s+/', '_', $body['logo_filename']);
            // Build a unique target file name
            $target_file_name = $targetPath . '/' . $modified_original_file_name;
            $target_public_logo = $targetPublicPath . '/'
                . $modified_original_file_name;
            // Save the body including the logo_filename field
            $this->companyPrivateService->saveCompanyPrivate(
                $company_private,
                $body,
            );

            // Prepare the after save for the logo_filename field
            $after_save = $companyprivateRepository->repoCompanyPrivatequery(
                $company_private->reqId()
            );
            if ($after_save) {
                // a new upload (already checked above) replaces the previous
                // logo, or the existing one is kept if it cannot be stored
                $after_save->setLogoFilename(
                    $this->resolveLogoFilename(
                        $hasNewFile,
                        $file,
                        $target_file_name,
                        $target_public_logo,
                        $modified_original_file_name,
                        $existing_logo_filename,
                    ),
                );
                $companyprivateRepository->save($after_save);

                $updated = $this->translator->translate(
                    'record.successfully.updated',
                );
                $this->flashMessage('info', $updated);
                return $this->webService->getRedirectResponse(
                    'companyprivate/index',
                );
            }
        }
        $result = $form->getValidationResult();
        $parameters['errors'] = $result->getErrorMessagesIndexedByProperty();
        $parameters['alert'] = $this->alert();
        return $this->webViewRenderer->render('_form', $parameters);
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param CompanyPrivateRepository $companyprivateRepository
     * @return Response
     */
    public function delete(
        CurrentRoute $currentRoute,
        CompanyPrivateRepository $companyprivateRepository,
    ): Response {
        $company_private = $this->companyprivate($currentRoute, $companyprivateRepository);
        if ($company_private) {
            $logo = $company_private->getLogoFilename();
            if (isset($logo) && !empty($logo)) {
                $aliases = $this->sR->getCompanyPrivateLogosFolderAliases();
                $targetPath = $aliases->get('@company_private_logos');
                $targetPublicPath = $aliases->get('@public_logo');
                $target_file_name = $targetPath . DIRECTORY_SEPARATOR . $logo;
                unlink($target_file_name);
                $target_public_logo = $targetPublicPath . DIRECTORY_SEPARATOR . $logo;
                unlink($target_public_logo);
                $this->companyPrivateService->deleteCompanyPrivate($company_private);
                $this->flashMessage('info', $this->translator->translate('record.successfully.deleted'));
                return $this->webService->getRedirectResponse('companyprivate/index');
            }
        }
        return $this->webService->getRedirectResponse('companyprivate/index');
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param CompanyPrivateRepository $companyprivateRepository
     * @param CompanyRepository $companyRepository
     */
    public function view(
        CurrentRoute $currentRoute,
        CompanyPrivateRepository $companyprivateRepository,
        CompanyRepository $companyRepository,
    ): Response {
        $company_private = $this->companyprivate($currentRoute, $companyprivateRepository);
        if ($company_private) {
            $form = CompanyPrivateForm::show($company_private);
            $parameters = [
                'title' => $this->translator->translate('view'),
                'actionName' => 'companyprivate/view',
                'actionArguments' => ['id' => $company_private->reqId()],
                'form' => $form,
                'formFields' => $this->formFields,
                'companies' => $companyRepository->findAllPreloaded(),
                'companyprivate' => $company_private,
                'company_public' => $this->translator->translate('company.public'),
            ];
            return $this->webViewRenderer->render('_view', $parameters);
        }
        return $this->webService->getRedirectResponse('companyprivate/index');
    }

    /**
     * @return Response|true
     */
    private function rbac(): bool|Response
    {
        $canEdit = $this->userService->hasPermission(Permissions::EDIT_INV);
        if (!$canEdit) {
            $this->flashMessage('warning', $this->translator->translate('permission'));
            return $this->webService->getRedirectResponse('companyprivate/index');
        }
        return $canEdit;
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param CompanyPrivateRepository $companyprivateRepository
     * @return CompanyPrivate|null
     */
    private function companyprivate(
        CurrentRoute $currentRoute,
        CompanyPrivateRepository $companyprivateRepository
    ): ?CompanyPrivate {
        $id = (int) $currentRoute->getArgument('id');
        return $companyprivateRepository->repoCompanyPrivatequery($id);
    }

    /**
     * @return \Yiisoft\Data\Cycle\Reader\EntityReader
     *
     * @psalm-return \Yiisoft\Data\Cycle\Reader\EntityReader<array-key, array|object>
     */
    private function companyprivates(CompanyPrivateRepository $companyprivateRepository): \Yiisoft\Data\Cycle\Reader\EntityReader
    {
        return $companyprivateRepository->findAllPreloaded();
    }
}
