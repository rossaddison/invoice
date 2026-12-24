<?php

declare(strict_types=1);

namespace App\Invoice\GeneratorRelation;

use App\Auth\Permissions;
use App\Invoice\BaseController;
use App\Infrastructure\Persistence\GentorRelation\GentorRelation;
use App\Invoice\Generator\GeneratorRepository;
use App\Invoice\Setting\SettingRepository as sR;
use App\Service\WebControllerService;
use App\User\UserService;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Input\Http\Attribute\Parameter\Query;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Http\Method;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class GeneratorRelationController extends BaseController
{
    protected string $controllerName = 'invoice/generatorrelation';

    public function __construct(
        private GeneratorRelationService $generatorrelationService,
        SessionInterface $session,
        sR $sR,
        TranslatorInterface $translator,
        UserService $userService,
        WebViewRenderer $webViewRenderer,
        WebControllerService $webService,
        Flash $flash,
    ) {
        parent::__construct($webService, $userService, $translator, $webViewRenderer, $session, $sR, $flash);
        $this->generatorrelationService = $generatorrelationService;
    }

    /**
     * @param GeneratorRelationRepository $generatorrelationRepository
     */
    public function index(
        GeneratorRelationRepository $generatorrelationRepository,
        #[Query('page')]
        ?string $queryPage = null,
    ): \Psr\Http\Message\ResponseInterface {
        $this->rbac();
        $generatorrelations = $this->generatorrelations($generatorrelationRepository);
        $paginator = (new OffsetPaginator($generatorrelations))
            ->withPageSize($this->sR->positiveListLimit())
            ->withCurrentPage(max(1, (int) $queryPage));
        $parameters = [
            'alert' => $this->alert(),
            'paginator' => $paginator,
        ];
        return $this->webViewRenderer->render('index', $parameters);
    }

    /**
     * @param Request $request
     * @param GeneratorRepository $generatorRepository
     * @param FormHydrator $formHydrator
     * @return Response
     */
    public function add(Request $request, GeneratorRepository $generatorRepository, FormHydrator $formHydrator): Response
    {
        $generatorrelation = new GentorRelation();
        $form = new GeneratorRelationForm();
        $parameters = [
            'title' => $this->translator->translate('generator.relation.form'),
            'actionName' => 'generatorrelation/add',
            'actionArguments' => [],
            'form' => $form,
            'errors' => [],
            'generators' => $generatorRepository->findAllPreloaded(),
        ];

        if ($request->getMethod() === Method::POST) {
            $body = $request->getParsedBody() ?? [];
            if ($formHydrator->populateFromPostAndValidate($form, $request) && is_array($body)) {
                $this->generatorrelationService->saveGeneratorRelation($generatorrelation, $body);
                return $this->webService->getRedirectResponse('generatorrelation/index');
            }
            $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
            $parameters['form'] = $form;
        }
        return $this->webViewRenderer->render('_form', $parameters);
    }

    /**
     * @param Request $request
     * @param CurrentRoute $currentRoute
     * @param GeneratorRelationRepository $generatorrelationRepository
     * @param GeneratorRepository $generatorRepository
     * @param FormHydrator $formHydrator
     * @return Response
     */
    public function edit(
        Request $request,
        CurrentRoute $currentRoute,
        GeneratorRelationRepository $generatorrelationRepository,
        GeneratorRepository $generatorRepository,
        FormHydrator $formHydrator,
    ): Response {
        $generatorrelation = $this->generatorrelation($currentRoute, $generatorrelationRepository);
        if ($generatorrelation) {
            $form = GeneratorRelationForm::show($generatorrelation);
            $parameters = [
                'title' => $this->translator->translate('edit'),
                'actionName' => 'generatorrelation/edit',
                'actionArguments' => ['id' => $generatorrelation->reqRelationId()],
                'errors' => [],
                'form' => $form,
                //relation generator
                'generators' => $generatorRepository->findAllPreloaded(),
            ];
            if ($request->getMethod() === Method::POST) {
                $body = $request->getParsedBody() ?? [];
                if ($formHydrator->populateFromPostAndValidate($form, $request) && is_array($body)) {
                    $this->generatorrelationService->saveGeneratorRelation($generatorrelation, $body);
                    return $this->webService->getRedirectResponse('generatorrelation/index');
                }
                $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
                $parameters['form'] = $form;
            }
            return $this->webViewRenderer->render('_form', $parameters);
        }
        return $this->webService->getRedirectResponse('generatorrelation/index');
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param GeneratorRelationRepository $generatorrelationRepository
     * @return Response
     */
    public function delete(CurrentRoute $currentRoute, GeneratorRelationRepository $generatorrelationRepository): Response
    {
        $generatorrelation = $this->generatorrelation($currentRoute, $generatorrelationRepository);
        if ($generatorrelation) {
            $this->generatorrelationService->deleteGeneratorRelation($generatorrelation);
            return $this->webService->getRedirectResponse('generatorrelation/index');
        }
        return $this->webService->getRedirectResponse('generatorrelation/index');
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param GeneratorRelationRepository $generatorrelationRepository
     * @param GeneratorRepository $generatorRepository
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function view(
        CurrentRoute $currentRoute,
        GeneratorRelationRepository $generatorrelationRepository,
        GeneratorRepository $generatorRepository,
    ): \Psr\Http\Message\ResponseInterface {
        $generatorrelation = $this->generatorrelation($currentRoute, $generatorrelationRepository);
        if ($generatorrelation) {
            $form = GeneratorRelationForm::show($generatorrelation);
            $parameters = [
                'title' => $this->translator->translate('view'),
                'actionName' => 'generatorrelation/view',
                'actionArguments' => ['id' => $generatorrelation->reqRelationId()],
                'errors' => [],
                'form' => $form,
                'generatorrelation' => $generatorrelation,
                'generators' => $generatorRepository->findAllPreloaded(),
                'egrs' => $generatorrelationRepository->repoGeneratorRelationquery($generatorrelation->reqRelationId()),
            ];
            return $this->webViewRenderer->render('_view', $parameters);
        }
        return $this->webService->getRedirectResponse('generatorrelation/index');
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
            return $this->webService->getRedirectResponse('generatorrelation/index');
        }
        return $canEdit;
    }

    /**
     * @param CurrentRoute $curR
     * @param GeneratorRelationRepository $grR
     * @return GentorRelation|null
     */
    private function generatorrelation(
        CurrentRoute $curR,
        GeneratorRelationRepository $grR
    ): ?GentorRelation {
        return $grR->repoGeneratorRelationquery((int) $curR->getArgument('id'));
    }

    /**
     * @return \Yiisoft\Data\Cycle\Reader\EntityReader
     *
     * @psalm-return \Yiisoft\Data\Cycle\Reader\EntityReader<array-key, array|object>
     */
    private function generatorrelations(GeneratorRelationRepository $generatorrelationRepository): \Yiisoft\Data\Cycle\Reader\EntityReader
    {
        return $generatorrelationRepository->findAllPreloaded();
    }
}
