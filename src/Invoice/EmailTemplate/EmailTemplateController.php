<?php

declare(strict_types=1);

namespace App\Invoice\EmailTemplate;

use App\Auth\Permissions;
use App\Invoice\BaseController;
use App\Infrastructure\Persistence\EmailTemplate\EmailTemplate;
use App\Invoice\FromDropDown\FromDropDownRepository;
use App\Invoice\CustomField\CustomFieldRepository;
use App\Invoice\Helpers\{ParseTemplateDeps, TemplateHelper};
use App\Invoice\Setting\SettingRepository as sR;
use App\Service\WebControllerService;
use App\User\UserService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\Aliases\Aliases;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface as Factory;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Http\Method;
use Yiisoft\Json\Json;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final class EmailTemplateController extends BaseController
{
    protected string $controllerName = 'invoice/emailtemplate';

    public function __construct(
        private EmailTemplateService $emailTemplateService,
        private Factory $factory,
        SessionInterface $session,
        sR $sR,
        TranslatorInterface $translator,
        UserService $userService,
        WebViewRenderer $webViewRenderer,
        WebControllerService $webService,
        Flash $flash,
    ) {
        parent::__construct($webService, $userService, $translator, $webViewRenderer, $session, $sR, $flash);
        $this->emailTemplateService = $emailTemplateService;
        $this->factory = $factory;
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param EmailTemplateRepository $emailtemplateRepository
     */
    public function index(Request $request, CurrentRoute $currentRoute, EmailTemplateRepository $emailtemplateRepository): \Psr\Http\Message\ResponseInterface
    {
        $page = (int) $currentRoute->getArgument('page', '1');
        $currentPageNeverZero = $page > 0 ? $page : 1;
        $this->rbac();
        $query_params = $request->getQueryParams();
        $parameters = [
            'alert' => $this->alert(),
            'email_templates' => $this->emailtemplates($emailtemplateRepository),
            'page' => $currentPageNeverZero,
            'sortString' => $query_params['sort'] ?? '-id',
        ];
        return $this->webViewRenderer->render('index', $parameters);
    }

    /**
     * @param Request $request
     * @param FormHydrator $formHydrator
     * @param CustomFieldRepository $customfieldRepository
     * @param FromDropDownRepository $fromR
     * @return Response
     */
    public function addInvoice(
        Request $request,
        FormHydrator $formHydrator,
        CustomFieldRepository $customfieldRepository,
        FromDropDownRepository $fromR,
    ): Response {
        $emailTemplate = new EmailTemplate();
        $form = new EmailTemplateForm();
        $parameters = [
            'actionName' => 'emailtemplate/addInvoice',
            'actionArguments' => [],
            'errors' => [],
            'form' => $form,
            'email_template_tags' => $this->webViewRenderer->renderPartialAsString('//invoice/emailtemplate/template-tags-with-inv', [
                'template_tags_inv' => $this->webViewRenderer->renderPartialAsString('//invoice/emailtemplate/template-tags-inv', [
                    'custom_fields_inv_custom' => $customfieldRepository->repoTablequery('inv_custom'),
                ]),
                'custom_fields' => [
                    'client_custom' => $customfieldRepository->repoTablequery('client_custom'),
                ],
            ]),
            //Email templates can be built for either a quote or an invoice.
            'invoiceTemplates' => $this->sR->getInvoiceTemplates('pdf'),
            // see src\Invoice\Asset\rebuild-1.13\js\mailer_ajax_email_addresses
            'admin_email' => $this->sR->getConfigAdminEmail(),
            'sender_email' => $this->sR->getConfigSenderEmail(),
            'from_email' => $fromR->getDefault()?->getEmail() ??
                $this->translator->translate('email.default.none.set'),
        ];

        if ($request->getMethod() === Method::POST) {
            $body = $request->getParsedBody() ?? [];
            if (null !== $this->userService->getUser() && $formHydrator->populateAndValidate($form, $body) && is_array($body)) {
                $this->emailTemplateService->saveEmailTemplate($emailTemplate, $body);
                $this->flashMessage(
                    'info',
                    $this->translator->translate('email.template.successfully.added')
                );
                return $this->webService->getRedirectResponse('emailtemplate/index');
            }
            $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
            $parameters['form'] = $form;
        }
        return $this->webViewRenderer->render('_form_invoice', $parameters, );
    }

    /**
     * @param Request $request
     * @param FormHydrator $formHydrator
     * @param CustomFieldRepository $customfieldRepository
     * @param FromDropDownRepository $fromR
     * @return Response
     */
    public function addQuote(
        Request $request,
        FormHydrator $formHydrator,
        CustomFieldRepository $customfieldRepository,
        FromDropDownRepository $fromR,
    ): Response {
        $emailTemplate = new EmailTemplate();
        $form = new EmailTemplateForm();
        $parameters = [
            'actionName' => 'emailtemplate/addQuote',
            'actionArguments' => [],
            'errors' => [],
            'form' => $form,
            'email_template_tags' => $this->webViewRenderer->renderPartialAsString('//invoice/emailtemplate/template-tags-with-quote', [
                'template_tags_quote' => $this->webViewRenderer->renderPartialAsString('//invoice/emailtemplate/template-tags-quote', [
                    'custom_fields_quote_custom' => $customfieldRepository->repoTablequery('quote_custom'),
                ]),
                'custom_fields' => [
                    'client_custom' => $customfieldRepository->repoTablequery('client_custom'),
                ],
            ]),
            'quoteTemplates' => $this->sR->getQuoteTemplates('pdf'),
            // see src\Invoice\Asset\rebuild-1.13\js\mailer_ajax_email_addresses
            'admin_email' => $this->sR->getConfigAdminEmail(),
            'sender_email' => $this->sR->getConfigSenderEmail(),
            'from_email' => $fromR->getDefault()?->getEmail() ?? $this->translator->translate('email.default.none.set'),
        ];

        if ($request->getMethod() === Method::POST) {
            $body = $request->getParsedBody() ?? [];
            if (null !== $this->userService->getUser() && $formHydrator->populateAndValidate($form, $body) && is_array($body)) {
                $this->emailTemplateService->saveEmailTemplate($emailTemplate, $body);
                $this->flashMessage('info', $this->translator->translate('email.template.successfully.added'));
                return $this->webService->getRedirectResponse('emailtemplate/index');
            }
            $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
            $parameters['form'] = $form;
        }
        return $this->webViewRenderer->render('_form_quote', $parameters, );
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param Request $request
     * @param EmailTemplateRepository $emailtemplateRepository
     * @param CustomFieldRepository $customfieldRepository
     * @param FromDropDownRepository $fromR
     * @param FormHydrator $formHydrator
     * @return Response
     */
    public function editInvoice(
        CurrentRoute $currentRoute,
        Request $request,
        EmailTemplateRepository $emailtemplateRepository,
        CustomFieldRepository $customfieldRepository,
        FromDropDownRepository $fromR,
        FormHydrator $formHydrator,
    ): Response {
        $emailTemplate = $this->emailtemplate($currentRoute, $emailtemplateRepository);
        if ($emailTemplate) {
            $form = EmailTemplateForm::show($emailTemplate);
            $parameters = [
                'title' => $this->translator->translate('edit'),
                'actionName' => 'emailtemplate/editInvoice',
                'actionArguments' => ['email_template_id' => $emailTemplate->reqEmailTemplateId()],
                'errors' => [],
                'email_template' => $emailTemplate,
                'form' => $form,
                'aliases' => new Aliases(['@invoice' => dirname(__DIR__),
                    '@language' => dirname(__DIR__)
                    . DIRECTORY_SEPARATOR
                    . 'Language']),
                'email_template_tags' =>
                    $this->webViewRenderer->renderPartialAsString(
                        '//invoice/emailtemplate/template-tags-with-inv',
                        [
                    'template_tags_inv' =>
                                $this->webViewRenderer->renderPartialAsString(
                                    '//invoice/emailtemplate/template-tags-inv',
                                    [
                        'custom_fields_inv_custom' =>
                            $customfieldRepository->repoTablequery('inv_custom'),
                    ]
                                ),
                    'custom_fields' => [
                        'client_custom' => $customfieldRepository->repoTablequery('client_custom'),
                    ],
                ]
                    ),
                'invoiceTemplates' => $this->sR->getInvoiceTemplates('pdf'),
                'selected_pdf_template' => $emailTemplate->getEmailTemplatePdfTemplate(),
                // see src\Invoice\Asset\rebuild-1.13\js\mailer_ajax_email_addresses
                'admin_email' => $this->sR->getConfigAdminEmail(),
                'sender_email' => $this->sR->getConfigSenderEmail(),
                'from_email' => ($fromR->getDefault()?->getEmail() ?? $this->translator->translate('email.default.none.set')),
            ];
            if ($request->getMethod() === Method::POST) {
                $body = $request->getParsedBody() ?? [];
                if ($formHydrator->populateFromPostAndValidate($form, $request) && is_array($body)) {
                    $this->emailTemplateService->saveEmailTemplate($emailTemplate, $body);
                    $this->flashMessage('info', $this->translator->translate('email.template.successfully.edited'));
                    return $this->webService->getRedirectResponse('emailtemplate/index');
                }
                $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
                $parameters['form'] = $form;
            }
            return $this->webViewRenderer->render('_form_invoice', $parameters);
        }
        return $this->webService->getRedirectResponse('emailtemplate/index');
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param Request $request
     * @param EmailTemplateRepository $emailtemplateRepository
     * @param CustomFieldRepository $customfieldRepository
     * @param FromDropDownRepository $fromR
     * @param FormHydrator $formHydrator
     * @return Response
     */
    public function editQuote(
        CurrentRoute $currentRoute,
        Request $request,
        EmailTemplateRepository $emailtemplateRepository,
        CustomFieldRepository $customfieldRepository,
        FromDropDownRepository $fromR,
        FormHydrator $formHydrator,
    ): Response {
        $emailTemplate = $this->emailtemplate($currentRoute, $emailtemplateRepository);
        if ($emailTemplate) {
            $form = EmailTemplateForm::show($emailTemplate);
            $parameters = [
                'title' => $this->translator->translate('edit'),
                'actionName' => 'emailtemplate/editQuote',
                'actionArguments' => ['email_template_id' => $emailTemplate->reqEmailTemplateId()],
                'errors' => [],
                'email_template' => $emailTemplate,
                'form' => $form,
                'aliases' => new Aliases(['@invoice' => dirname(__DIR__), '@language' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Language']),
                'email_template_tags' => $this->webViewRenderer->renderPartialAsString('//invoice/emailtemplate/template-tags-with-quote', [
                    'template_tags_quote' => $this->webViewRenderer->renderPartialAsString('//invoice/emailtemplate/template-tags-quote', [
                        'custom_fields_quote_custom' => $customfieldRepository->repoTablequery('quote_custom'),
                    ]),
                    'custom_fields' => [
                        'client_custom' => $customfieldRepository->repoTablequery('client_custom'),
                    ],
                ]),
                'quoteTemplates' => $this->sR->getQuoteTemplates('pdf'),
                'selected_pdf_template' => $emailTemplate->getEmailTemplatePdfTemplate(),
                // see src\Invoice\Asset\rebuild-1.13\js\mailer_ajax_email_addresses
                'admin_email' => $this->sR->getConfigAdminEmail(),
                'sender_email' => $this->sR->getConfigSenderEmail(),
                'from_email' => ($fromR->getDefault()?->getEmail() ?? $this->translator->translate('email.default.none.set')),
            ];
            if ($request->getMethod() === Method::POST) {
                $body = $request->getParsedBody() ?? [];
                if ($formHydrator->populateFromPostAndValidate($form, $request) && is_array($body)) {
                    $this->emailTemplateService->saveEmailTemplate($emailTemplate, $body);
                    $this->flashMessage('info', $this->translator->translate('email.template.successfully.edited'));
                    return $this->webService->getRedirectResponse('emailtemplate/index');
                }
                $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
                $parameters['form'] = $form;
            }
            return $this->webViewRenderer->render('_form_quote', $parameters);
        }
        return $this->webService->getRedirectResponse('emailtemplate/index');
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param EmailTemplateRepository $emailtemplateRepository
     * @return Response
     */
    public function delete(
        CurrentRoute $currentRoute,
        EmailTemplateRepository $emailtemplateRepository,
    ): Response {
        $emailTemplate = $this->emailtemplate($currentRoute, $emailtemplateRepository);
        if ($emailTemplate) {
            $this->emailTemplateService->deleteEmailTemplate($emailTemplate);
            $this->flashMessage('info', $this->translator->translate('email.template.successfully.deleted'));
            return $this->webService->getRedirectResponse('emailtemplate/index');
        }
        return $this->webService->getRedirectResponse('emailtemplate/index');
    }

    /**
     * @param Request $request
     * @param EmailTemplateRepository $etR
     */
    public function getContent(Request $request, EmailTemplateRepository $etR): \Psr\Http\Message\ResponseInterface
    {
        //views/invoice/inv/mailer_invoice'
        /** @var array{email_template_id: int} $get_content */
        $get_content = $request->getQueryParams();
        $email_template_id = $get_content['email_template_id'];
        $email_template = $etR->repoEmailTemplateCount($email_template_id) > 0 ? $etR->repoEmailTemplatequery($email_template_id) : null;
        return $this->factory->createResponse(Json::htmlEncode($email_template
            ? ['email_template' => [
                'email_template_body' => $email_template->getEmailTemplateBody(),
                'email_template_subject' => $email_template->getEmailTemplateSubject(),
                'email_template_from_name' => $email_template->getEmailTemplateFromName(),
                'email_template_from_email' => $email_template->getEmailTemplateFromEmail(),
                'email_template_cc' => $email_template->getEmailTemplateCc() ?? '',
                'email_template_bcc' => $email_template->getEmailTemplateBcc() ?? '',
                'email_template_pdf_template' => $email_template->getEmailTemplatePdfTemplate() ?? '',
            ],
                'success' => 1]
            : ['success' => 0]));
    }

    public function bodyPreview(Request $request, BodyPreviewDeps $d): Response
    {
        $params = $request->getQueryParams();
        $body = (string) ($params['body'] ?? '');
        $id = (int) ($params['id'] ?? 0);
        $type = (string) ($params['type'] ?? 'invoice');
        if ($id <= 0 || $body === '') {
            return $this->factory->createResponse(['success' => 0]);
        }
        $templateHelper = new TemplateHelper(
            $d->sR,
            $d->ccR,
            $d->qcR,
            $d->icR,
            $d->pcR,
            $d->socR,
            $d->cfR,
            $d->cvR
        );
        $parseDeps = new ParseTemplateDeps($d->cvR, $d->iR, $d->iaR, $d->qR, $d->qaR, $d->soR, $d->uiR);
        $parsed = $templateHelper->parseTemplate($id, $type !== 'quote', $body, $parseDeps);
        return $this->factory->createResponse(['success' => 1, 'body' => $parsed]);
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param EmailTemplateRepository $emailtemplateRepository
     */
    public function preview(CurrentRoute $currentRoute, EmailTemplateRepository $emailtemplateRepository): Response
    {
        $email_template = $this->emailtemplate($currentRoute, $emailtemplateRepository);
        if ($email_template) {
            $form = EmailTemplateForm::show($email_template);
            $parameters = [
                'title' => $this->translator->translate('preview'),
                'actionName' => 'emailtemplate/preview',
                'actionArguments' => ['email_template_id' => $email_template->reqEmailTemplateId()],
                'errors' => [],
                'emailtemplate' => $email_template,
                'form' => $form,
            ];
            return $this->webViewRenderer->render('_pre_view', $parameters);
        }
        return $this->webService->getRedirectResponse('emailtemplate/index');
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param EmailTemplateRepository $emailtemplateRepository
     */
    public function view(CurrentRoute $currentRoute, EmailTemplateRepository $emailtemplateRepository): Response
    {
        $email_template = $this->emailtemplate($currentRoute, $emailtemplateRepository);
        if ($email_template) {
            $form = EmailTemplateForm::show($email_template);
            $parameters = [
                'title' => $this->translator->translate('view'),
                'actionName' => 'emailtemplate/view',
                'actionArguments' => ['email_template_id' => $email_template->reqEmailTemplateId()],
                'errors' => [],
                'emailtemplate' => $email_template,
                'form' => $form,
            ];
            return $this->webViewRenderer->render('_view', $parameters);
        }
        return $this->webService->getRedirectResponse('emailtemplate/index');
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
            return $this->webService->getRedirectResponse('emailtemplate/index');
        }
        return $canEdit;
    }

    private function emailtemplate(
        CurrentRoute $curR,
        EmailTemplateRepository $etR
    ): ?EmailTemplate {
        return $etR->repoEmailTemplatequery(
            (int) $curR->getArgument('email_template_id')
        );
    }

    /**
     * @return \Yiisoft\Data\Cycle\Reader\EntityReader
     *
     * @psalm-return \Yiisoft\Data\Cycle\Reader\EntityReader<array-key, array|object>
     */
    private function emailtemplates(EmailTemplateRepository $emailtemplateRepository): \Yiisoft\Data\Cycle\Reader\EntityReader
    {
        return $emailtemplateRepository->findAllPreloaded();
    }
}
