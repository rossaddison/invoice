<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

use App\Invoice\BaseController;
use App\Invoice\Client\ClientDwellingRepository;
use App\Invoice\Client\ClientOptionLabels;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository as cpR;
use App\Invoice\CategorySecondary\CategorySecondaryRepository as csR;
use App\Invoice\Family\FamilyFilterLabels;
use App\Invoice\Dwelling\DwellingStatusFilter;
use App\Invoice\Family\FamilyRepository;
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
use Exception;

final class DwellingController extends BaseController
{
    protected string $controllerName = 'invoice/dwelling';

    public function __construct(
        private DwellingService $dwellingService,
        private DataResponseFactoryInterface $factory,
        SessionInterface $session,
        UserService $userService,
        WebViewRenderer $webViewRenderer,
        WebControllerService $webService,
        sR $sR,
        TranslatorInterface $translator,
        Flash $flash,
    ) {
        parent::__construct($webService, $userService, $translator, $webViewRenderer, $session, $sR, $flash);
        $this->dwellingService = $dwellingService;
        $this->factory = $factory;
    }

    /**
     * The street choices of the filter and of the add, edit and view forms: each
     * street with its category primary and secondary, so one street on the
     * monthly and on the bi-monthly run (each on its own day) is two choices.
     *
     * @return array<int, string>
     */
    private static function streetChoices(
        FamilyRepository $familyRepository,
        cpR $cpR,
        csR $csR,
    ): array {
        return FamilyFilterLabels::build(
            $familyRepository->findAllPreloaded(),
            $cpR->optionsDataCategoryPrimaries(),
            $csR->optionsDataCategorySecondaries(),
        );
    }

    public function add(
        Request $request,
        FormHydrator $formHydrator,
        FamilyRepository $familyRepository,
        cpR $cpR,
        csR $csR,
    ): Response {
        $dwelling = new Dwelling();
        $form = new DwellingForm();
        $parameters = [
            'title' => $this->translator->translate('add'),
            'actionName' => 'dwelling/add',
            'actionArguments' => [],
            'actionQuery' => [],
            'errors' => [],
            'form' => $form,
            'families' => self::streetChoices($familyRepository, $cpR, $csR),
        ];

        if ($request->getMethod() === Method::POST) {
            $body = $request->getParsedBody() ?? [];
            if (is_array($body)) {
                if ($formHydrator->populateFromPostAndValidate($form, $request)) {
                    $this->dwellingService->saveDwelling($dwelling, $body);
                    return $this->webService->getRedirectResponse('dwelling/index');
                }
                $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
                $parameters['form'] = $form;
            }
        }
        return $this->webViewRenderer->render('_form', $parameters);
    }

    public function index(
        DwellingRepository $dwellingRepository,
        FamilyRepository $familyRepository,
        cpR $cpR,
        csR $csR,
        sR $settingRepository,
        Request $request,
        #[RouteArgument('page')]
        int $page = 1,
    ): Response {
        $queryParams = $request->getQueryParams();
        /** @var mixed $familyQuery */
        $familyQuery = $queryParams['family_id'] ?? '';
        $filterFamilyId = is_string($familyQuery) && ctype_digit($familyQuery) ? (int) $familyQuery : 0;
        // active unless the list is asked for the inactive ones (?active=0) or every one (?active=all)
        $status = DwellingStatusFilter::fromQuery($queryParams['active'] ?? null);
        // ?pull_point=1 lists only the pull points, so their GPS can be set in turn
        $pullPointsOnly = '1' === ($queryParams['pull_point'] ?? null);
        $flag = $status->activeFlag();
        $dwellings = $dwellingRepository->repoListQuery(
            $flag,
            $filterFamilyId,
            $pullPointsOnly,
        );
        // the grid's page links carry ?page=N, as every other list here; the /page/N route argument is the fallback
        /** @var mixed $pageQuery */
        $pageQuery = $queryParams['page'] ?? '';
        $requestedPage = is_string($pageQuery) && ctype_digit($pageQuery) ? (int) $pageQuery : $page;
        $currentPageNeverZero = $requestedPage > 0 ? $requestedPage : 1;
        $paginator = (new OffsetPaginator($dwellings))
            ->withPageSize($settingRepository->positiveListLimit())
            ->withCurrentPage($currentPageNeverZero)
            ->withToken(PageToken::next((string) $currentPageNeverZero));
        // deleting the last dwelling on the last page returns to a page that is no longer there: show the last page
        $totalPages = $paginator->getTotalPages();
        if ($totalPages >= 1 && $currentPageNeverZero > $totalPages) {
            $paginator = $paginator
                ->withCurrentPage($totalPages)
                ->withToken(PageToken::next((string) $totalPages));
        }
        $parameters = [
            'dwellings' => $dwellings,
            'paginator' => $paginator,
            'families' => self::streetChoices($familyRepository, $cpR, $csR),
            'filterFamilyId' => $filterFamilyId,
            'status' => $status,
            'pullPointsOnly' => $pullPointsOnly,
            'alert' => $this->alert(),
            'defaultPageSizeOffsetPaginator' => $settingRepository->getSetting('default_list_limit')
                ? (int) $settingRepository->getSetting('default_list_limit') : 1,
        ];
        return $this->webViewRenderer->render('index', $parameters);
    }

    /**
     * The page after the Dwelling Generator (?dwelling_ids=1,2,3): one row per dwelling, with a drop-down of the clients
     * that hold no dwelling yet. A dwelling can have one client and a client one dwelling, so a row whose dwelling is
     * already held shows its client instead of a drop-down. Only the dwellings named in the address can be linked here.
     * Only while Home Care is switched on.
     */
    public function linkClients(
        Request $request,
        DwellingRepository $dwellingRepository,
        FamilyRepository $familyRepository,
        ClientDwellingRepository $held,
        DwellingClientLinker $linker,
    ): Response {
        $ids = $this->dwellingIdsInAddress($request);
        $stop = $this->stopLinking($ids);
        if (null !== $stop) {
            return $stop;
        }
        $query = ['dwelling_ids' => implode(',', $ids)];
        if ($request->getMethod() === Method::POST) {
            $this->saveLinks($request, $ids, $linker);
            return $this->webService->getRedirectResponse('dwelling/linkClients', [], $query);
        }

        return $this->webViewRenderer->render('link_clients', [
            'alert' => $this->alert(),
            'rows' => $this->linkRows($ids, $dwellingRepository, $familyRepository, $held),
            'clients' => ClientOptionLabels::for($held->repoClientsWithoutDwelling()),
            'actionUrl' => $query,
        ]);
    }

    /**
     * The dwelling ids named in the address (?dwelling_ids=1,2,3), each once, no zero or negative.
     *
     * @return list<int>
     */
    private function dwellingIdsInAddress(Request $request): array
    {
        $queryParams = $request->getQueryParams();
        $raw = isset($queryParams['dwelling_ids']) && is_string($queryParams['dwelling_ids']) ? $queryParams['dwelling_ids'] : '';

        return array_values(array_unique(array_filter(
            array_map('intval', explode(',', $raw)),
            static fn (int $id): bool => $id > 0,
        )));
    }

    /**
     * Where to send the visitor instead of showing the page: back to the family list with a warning while Home Care is
     * switched off, back to it silently when the address names no dwelling; null when the page can be shown.
     *
     * @param list<int> $ids
     */
    private function stopLinking(array $ids): ?Response
    {
        if ($this->sR->getSetting('homecare_auto_invoice_enabled') !== '1') {
            $this->flash->add('warning', $this->translator->translate('dwellings.generate.homecare.off'), true);
            return $this->webService->getRedirectResponse('family/index');
        }

        return [] === $ids ? $this->webService->getRedirectResponse('family/index') : null;
    }

    /**
     * One row per dwelling that still exists, in street and house-number order: who holds it, if anybody.
     *
     * @param list<int> $ids
     *
     * @return list<array{id: int, familyId: ?int, street: string, number: string, sort: array, heldBy: ?string}>
     */
    private function linkRows(
        array $ids,
        DwellingRepository $dwellingRepository,
        FamilyRepository $familyRepository,
        ClientDwellingRepository $held,
    ): array {
        $rows = [];
        foreach ($ids as $id) {
            $dwelling = $dwellingRepository->repoDwellingQuery($id);
            if (null === $dwelling) {
                continue;
            }
            $familyId = $dwelling->getFamilyId();
            $family = null !== $familyId ? $familyRepository->repoFamilyquery($familyId) : null;
            $holder = $held->repoClientsByDwelling($id)[0] ?? null;
            $rows[] = [
                'id' => $id,
                'familyId' => $familyId,
                'street' => $family?->getFamilyName() ?? '',
                'number' => $dwelling->getHouseNumberDisplay(),
                'sort' => [$family?->getFamilyName() ?? '', $dwelling->getHouseNumberNumeric(), $dwelling->getHouseNumberSuffix() ?? ''],
                'heldBy' => null !== $holder ? $holder->getClientFullName() : null,
            ];
        }
        usort($rows, static fn (array $a, array $b): int => $a['sort'] <=> $b['sort']);

        return $rows;
    }
    /**
     * @param list<int> $allowed the dwellings named in the address: no other dwelling can be linked from here
     */
    private function saveLinks(Request $request, array $allowed, DwellingClientLinker $linker): void
    {
        $body = $request->getParsedBody();
        $posted = is_array($body) && isset($body['client_for']) && is_array($body['client_for']) ? $body['client_for'] : [];
        /** @var array<int, int> $clientByDwelling */
        $clientByDwelling = [];
        foreach ($allowed as $dwellingId) {
            $clientByDwelling[$dwellingId] = isset($posted[$dwellingId]) && is_scalar($posted[$dwellingId])
                ? (int) $posted[$dwellingId]
                : 0;
        }
        $result = $linker->link($clientByDwelling);
        if ($result->linked !== []) {
            $this->flash->add(
                'success',
                sprintf($this->translator->translate('dwelling.link.saved'), count($result->linked)),
                true,
            );
        }
        $reasons = [
            DwellingLinkResult::CLIENT_HAS_DWELLING => 'dwelling.link.refused.client.has.dwelling',
            DwellingLinkResult::DWELLING_TAKEN => 'dwelling.link.refused.dwelling.taken',
            DwellingLinkResult::CLIENT_TWICE => 'dwelling.link.refused.client.twice',
            DwellingLinkResult::NOT_FOUND => 'dwelling.link.refused.not.found',
        ];
        foreach ($result->refused as $dwellingId => $reason) {
            $this->flash->add(
                'warning',
                sprintf($this->translator->translate($reasons[$reason] ?? $reasons[DwellingLinkResult::NOT_FOUND]), '#' . $dwellingId),
                true,
            );
        }
    }

    public function delete(
        DwellingRepository $dwellingRepository,
        #[RouteArgument('id')]
        int $id,
        Request $request,
    ): Response {
        // back to the street, Active/Inactive choice and page the delete link was clicked on
        $listReturn = DwellingListReturn::fromQueryParams($request->getQueryParams());
        try {
            $dwelling = $this->dwelling($dwellingRepository, $id);
            if ($dwelling) {
                $this->dwellingService->deleteDwelling($dwelling);
                $this->flashMessage('info', $this->translator->translate('record.successfully.deleted'));
            }
            return $this->webService->getRedirectResponse('dwelling/index', [], $listReturn);
        } catch (Exception $e) {
            $this->flashMessage('danger', $e->getMessage());
            return $this->webService->getRedirectResponse('dwelling/index', [], $listReturn);
        }
    }

    /**
     * The list's Active and Inactive buttons: sets the ticked dwellings (dwelling_ids[]) active (set_active=1) or
     * inactive (set_active=0, which also notes them Cancelled), then returns to the street, Active/Inactive/All choice
     * and page the buttons were pressed on.
     */
    public function setActive(Request $request, DwellingRepository $dwellingRepository): Response
    {
        $listReturn = DwellingListReturn::fromQueryParams($request->getQueryParams());
        $posted = $request->getParsedBody();
        $body = is_array($posted) ? $posted : [];
        $active = DwellingBulkActive::flag($body['set_active'] ?? null);
        $ids = DwellingBulkActive::ids($body['dwelling_ids'] ?? null);
        if (null === $active || [] === $ids) {
            $this->flashMessage('warning', $this->translator->translate('dwellings.set.none'));

            return $this->webService->getRedirectResponse('dwelling/index', [], $listReturn);
        }
        $changed = 0;
        foreach ($ids as $id) {
            $dwelling = $this->dwelling($dwellingRepository, $id);
            if (null !== $dwelling) {
                $this->dwellingService->setActive($dwelling, $active);
                ++$changed;
            }
        }
        $done = $active ? 'dwellings.set.active.done' : 'dwellings.set.inactive.done';
        $this->flashMessage('info', sprintf($this->translator->translate($done), $changed));

        return $this->webService->getRedirectResponse('dwelling/index', [], $listReturn);
    }

    public function edit(
        Request $request,
        FormHydrator $formHydrator,
        DwellingRepository $dwellingRepository,
        FamilyRepository $familyRepository,
        cpR $cpR,
        csR $csR,
        #[RouteArgument('id')]
        int $id,
    ): Response {
        $dwelling = $this->dwelling($dwellingRepository, $id);
        if ($dwelling) {
            $form = DwellingForm::show($dwelling);
            // the list's street, Active/Inactive choice and page, carried on the edit address and back to the list
            $listReturn = DwellingListReturn::fromQueryParams($request->getQueryParams());
            $parameters = [
                'title' => $this->translator->translate('edit'),
                'actionName' => 'dwelling/edit',
                'actionArguments' => ['id' => $id],
                'actionQuery' => $listReturn,
                'families' => self::streetChoices($familyRepository, $cpR, $csR),
                'errors' => [],
                'form' => $form,
            ];
            if ($request->getMethod() === Method::POST) {
                $body = $request->getParsedBody() ?? [];
                if (is_array($body)) {
                    if ($formHydrator->populateFromPostAndValidate($form, $request)) {
                        $this->dwellingService->saveDwelling($dwelling, $body);
                        return $this->webService->getRedirectResponse('dwelling/index', [], $listReturn);
                    }
                    $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
                    $parameters['form'] = $form;
                }
            }
            return $this->webViewRenderer->render('_form', $parameters);
        }
        return $this->webService->getRedirectResponse('dwelling/index');
    }

    public function view(
        DwellingRepository $dwellingRepository,
        FamilyRepository $familyRepository,
        cpR $cpR,
        csR $csR,
        #[RouteArgument('id')]
        int $id,
    ): Response {
        $dwelling = $this->dwelling($dwellingRepository, $id);
        if ($dwelling) {
            $form = DwellingForm::show($dwelling);
            $parameters = [
                'title' => $this->translator->translate('view'),
                'actionName' => 'dwelling/view',
                'actionArguments' => ['id' => $id],
                'form' => $form,
                'dwelling' => $dwelling,
                'families' => self::streetChoices($familyRepository, $cpR, $csR),
            ];
            return $this->webViewRenderer->render('_view', $parameters);
        }
        return $this->webService->getRedirectResponse('dwelling/index');
    }

    /**
     * The invoice index card's GPS button: an admin standing at a pull point posts the phone's reading (`id`,
     * `latitude`, `longitude`, `accuracy`) and it replaces the Dwelling's coordinates. Only a pull point
     * accepts a reading, and a reading worse than DwellingGpsFix::MAX_ACCURACY_METRES is refused, because the
     * map link and the run sheet PDF use these coordinates. Answers JSON {success, message[, latitude, longitude]}.
     */
    public function setGps(Request $request, DwellingRepository $dwellingRepository): Response
    {
        $posted = $request->getParsedBody();
        $body = is_array($posted) ? $posted : [];
        $dwelling = $this->dwelling($dwellingRepository, (int) ($body['id'] ?? 0));
        $fix = DwellingGpsFix::parse($body);
        $refusal = $this->gpsRefusalMessage($dwelling, $fix);
        if (null !== $refusal || null === $dwelling || $fix instanceof DwellingGpsRefusal) {
            return $this->factory->createResponse(['success' => false, 'message' => $refusal ?? '']);
        }
        $this->dwellingService->saveGps($dwelling, $fix);
        return $this->factory->createResponse([
            'success' => true,
            'message' => sprintf($this->translator->translate('dwelling.gps.saved'), round($fix->accuracy)),
            'latitude' => $fix->latitude,
            'longitude' => $fix->longitude,
        ]);
    }

    /**
     * Why a reading is not saved, in the user's language, or null when it may be: no such dwelling, a house that is
     * not a pull point, then the reading's own fault, in that order.
     */
    private function gpsRefusalMessage(?Dwelling $dwelling, DwellingGpsFix|DwellingGpsRefusal $fix): ?string
    {
        if (null === $dwelling) {
            return $this->translator->translate(DwellingGpsRefusal::Invalid->value);
        }
        if (!$dwelling->isPullPoint()) {
            return $this->translator->translate('dwelling.gps.not.pull.point');
        }
        return $fix instanceof DwellingGpsRefusal ? $this->gpsRefusalText($fix) : null;
    }

    private function gpsRefusalText(DwellingGpsRefusal $refusal): string
    {
        $message = $this->translator->translate($refusal->value);
        return $refusal === DwellingGpsRefusal::TooInaccurate
            ? sprintf($message, DwellingGpsFix::MAX_ACCURACY_METRES)
            : $message;
    }

    private function dwelling(DwellingRepository $dwellingRepository, int $id): ?Dwelling
    {
        if ($id) {
            return $dwellingRepository->repoDwellingQuery($id);
        }
        return null;
    }
}
