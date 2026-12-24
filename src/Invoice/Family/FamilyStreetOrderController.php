<?php

declare(strict_types=1);

namespace App\Invoice\Family;

use App\Infrastructure\Persistence\Family\Family;
use App\Invoice\BaseController;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository as cpR;
use App\Invoice\CategorySecondary\CategorySecondaryRepository as csR;
use App\Invoice\Dwelling\DwellingRepository as DwR;
use App\Invoice\Family\FamilyRepository as fR;
use App\Invoice\Helpers\MpdfHelper;
use App\Invoice\Helpers\PdfCreateContext;
use App\Invoice\Helpers\RunRouteLegs;
use App\Invoice\Setting\SettingRepository as sR;
use App\Service\WebControllerService;
use App\User\UserService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The cleaning run's street order: the drag-and-drop page, the run sheet PDF of the same filters, and the save of a new
 * order. Split from FamilyController, which holds the family list and its forms.
 */
final class FamilyStreetOrderController extends BaseController
{
    protected string $controllerName = 'invoice/family';

    public function __construct(
        private FamilyService $familyService,
        private DataResponseFactoryInterface $factory,
        private UrlGeneratorInterface $urlGenerator,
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
    }

    /**
     * Renders the drag-and-drop street order page for the cleaning run.
     */
    public function streetOrder(
        Request $request,
        fR $familyRepository,
        csR $categorySecondaryRepository,
        cpR $categoryPrimaryRepository,
    ): Response {
        // ?category_primary_id=N shows only the streets of that category (a run) and ?category_secondary_id=N only those of
        // that secondary category (an area of the run); both together show the streets in both. None (or anything that is
        // not a number) shows every street. Once a category is chosen the secondary dropdown lists only its areas.
        $filtered = $this->streetOrderFiltered(
            $request->getQueryParams(),
            $familyRepository,
            $categorySecondaryRepository,
            $categoryPrimaryRepository,
        );
        return $this->webViewRenderer->render('street_order', $filtered + [
            'alert'      => $this->alert(),
            'reorderUrl' => $this->urlGenerator->generate('family/reorder'),
        ]);
    }

    /**
     * The street order as a run sheet PDF: the streets the page is showing, with the same ?category_primary_id=N and
     * ?category_secondary_id=N filters, and the Google Maps route legs of the chosen category.
     *
     * @return Response|string
     */
    public function streetOrderPdf(
        Request $request,
        fR $familyRepository,
        csR $categorySecondaryRepository,
        cpR $categoryPrimaryRepository,
        DwR $dwellingRepository,
    ): Response|string {
        $title = $this->translator->translate('street.order.run.sheet');
        $html = $this->streetOrderPdfHtml(
            $request,
            $familyRepository,
            $categorySecondaryRepository,
            $categoryPrimaryRepository,
            $dwellingRepository,
        );
        $mpdfHelper = new MpdfHelper($this->translator);
        $mpdfHelper->orientation = MpdfHelper::ORIENT_LANDSCAPE;
        /** @psalm-suppress MixedReturnStatement */
        return $mpdfHelper->pdfCreate(
            $html,
            $title,
            true,
            $this->sR,
            new PdfCreateContext('', null, null, false, false, [], null),
        );
    }

    /** The run sheet's HTML, which mPDF turns into the PDF. */
    public function streetOrderPdfHtml(
        Request $request,
        fR $familyRepository,
        csR $categorySecondaryRepository,
        cpR $categoryPrimaryRepository,
        DwR $dwellingRepository,
    ): string {
        $filtered = $this->streetOrderFiltered(
            $request->getQueryParams(),
            $familyRepository,
            $categorySecondaryRepository,
            $categoryPrimaryRepository,
        );
        // the streets are read once, so their active dwellings can be fetched in one query and listed under each street
        /** @var list<Family> $streets */
        $streets = iterator_to_array($filtered['streets'], false);
        $dwellingsByStreet = [];
        foreach ($dwellingRepository->repoActiveByFamilyIdsQuery(
            array_map(static fn (Family $street): int => $street->reqId(), $streets),
        ) as $dwelling) {
            $dwellingsByStreet[$dwelling->getFamilyId() ?? 0][] = $dwelling;
        }
        return $this->webViewRenderer->renderPartialAsString('//invoice/family/street_order_pdf', [
            'streets'           => $streets,
            'dwellingsByStreet' => $dwellingsByStreet,
            's'                 => $this->sR,
            'title'    => $this->translator->translate('street.order.run.sheet'),
            'allAreas' => $categorySecondaryRepository->optionsDataCategorySecondaries(),
        ] + $filtered);
    }

    /**
     * What the street order page and its PDF both show: the streets of the chosen category (primary, a run) and/or
     * secondary category (an area), the choices for the two dropdowns and the route legs of the whole category.
     *
     * @param array<array-key, mixed> $queryParams
     *
     * @return array{
     *     streets: \Yiisoft\Data\Cycle\Reader\EntityReader<array-key, array|object>,
     *     secondaries: array<array-key, string>,
     *     secondaryId: int,
     *     categories: array<array-key, string>,
     *     categoryId: int,
     *     routeLegs: list<array{url: string, first: int, last: int}>
     * }
     */
    private function streetOrderFiltered(
        array $queryParams,
        fR $familyRepository,
        csR $categorySecondaryRepository,
        cpR $categoryPrimaryRepository,
    ): array {
        $secondaryId = self::idFromQuery($queryParams['category_secondary_id'] ?? null);
        $categoryId = self::idFromQuery($queryParams['category_primary_id'] ?? null);
        $secondaries = $categoryId > 0
            ? $categorySecondaryRepository->optionsDataCategorySecondariesWithCategoryPrimaryId($categoryId)
            : $categorySecondaryRepository->optionsDataCategorySecondaries();
        // the route is of the whole category (a run), in street order, whatever area is chosen to reorder
        $routeLegs = [];
        if ($categoryId > 0) {
            $stops = [];
            /** @var Family $street */
            foreach ($familyRepository->findAllByStreetOrder(0, $categoryId, array_map('intval', array_keys($secondaries))) as $street) {
                $stops[] = RunRouteLegs::stop($street->getFamilyName(), $street->getPostcode());
            }
            $routeLegs = RunRouteLegs::legs($stops);
        }
        return [
            'routeLegs'   => $routeLegs,
            'streets'     => $familyRepository->findAllByStreetOrder(
                $secondaryId,
                $categoryId,
                $categoryId > 0 ? array_map('intval', array_keys($secondaries)) : [],
            ),
            'secondaries' => $secondaries,
            'secondaryId' => $secondaryId,
            'categories'  => $categoryPrimaryRepository->optionsDataCategoryPrimaries(),
            'categoryId'  => $categoryId,
        ];
    }

    public static function idFromQuery(mixed $value): int
    {
        return is_string($value) && ctype_digit($value) ? (int) $value : 0;
    }

    /**
     * Accepts a POST with form field order[] (family IDs in new sequence) and
     * bulk-updates street_sort_order. Returns JSON {success: true|false}.
     */
    public function reorder(Request $request): Response
    {
        $body = $request->getParsedBody() ?? [];
        if (!is_array($body) || !isset($body['order']) || !is_array($body['order'])) {
            return $this->factory->createResponse(['success' => false, 'message' => 'Invalid payload']);
        }
        $orderedIds = array_values(array_map('intval', $body['order']));
        try {
            $this->familyService->saveStreetOrders($orderedIds);
            return $this->factory->createResponse(['success' => true]);
        } catch (\Throwable $e) {
            return $this->factory->createResponse(['success' => false, 'message' => $e->getMessage()]);
        }
    }

}
