<?php

declare(strict_types=1);

namespace App\Invoice\Family;

use App\Infrastructure\Persistence\Family\Family;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository as cpR;
use App\Invoice\CategorySecondary\CategorySecondaryRepository as csR;
use App\Invoice\Dwelling\DwellingRepository as DwR;
use App\Invoice\Family\FamilyRepository as fR;
use App\Invoice\Helpers\RunRouteLegs;
use App\Invoice\Setting\SettingRepository as sR;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * What the street order page and its run sheet PDF both show, and the run
 * sheet's HTML. Kept apart from the controller so the console can build the
 * same sheet (the controller needs web-only services).
 */
final class StreetOrderRunSheet
{
    public function __construct(
        private readonly WebViewRenderer $webViewRenderer,
        private readonly TranslatorInterface $translator,
        private readonly sR $sR,
    ) {
    }

    /**
     * The streets of the chosen category (primary, a run) and/or secondary
     * category (an area), the choices for the two dropdowns and the route
     * legs of the whole category. 0 means "every".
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
    public function filtered(
        int $secondaryId,
        int $categoryId,
        fR $familyRepository,
        csR $categorySecondaryRepository,
        cpR $categoryPrimaryRepository,
    ): array {
        $secondaries = $categoryId > 0
            ? $categorySecondaryRepository
                ->optionsDataCategorySecondariesWithCategoryPrimaryId($categoryId)
            : $categorySecondaryRepository
                ->optionsDataCategorySecondaries();
        $areaIds = array_map('intval', array_keys($secondaries));
        // the route is of the whole category (a run), in street order,
        // whatever area is chosen to reorder
        $routeLegs = [];
        if ($categoryId > 0) {
            $stops = [];
            $all = $familyRepository->findAllByStreetOrder(0, $categoryId, $areaIds);
            /** @var Family $street */
            foreach ($all as $street) {
                $stops[] = RunRouteLegs::stop(
                    $street->getFamilyName(),
                    $street->getPostcode(),
                );
            }
            $routeLegs = RunRouteLegs::legs($stops);
        }
        return [
            'routeLegs'   => $routeLegs,
            'streets'     => $familyRepository->findAllByStreetOrder(
                $secondaryId,
                $categoryId,
                $categoryId > 0 ? $areaIds : [],
            ),
            'secondaries' => $secondaries,
            'secondaryId' => $secondaryId,
            'categories'  => $categoryPrimaryRepository
                ->optionsDataCategoryPrimaries(),
            'categoryId'  => $categoryId,
        ];
    }

    /** The run sheet's HTML, which mPDF turns into the PDF. */
    public function html(
        int $secondaryId,
        int $categoryId,
        fR $familyRepository,
        csR $categorySecondaryRepository,
        cpR $categoryPrimaryRepository,
        DwR $dwellingRepository,
    ): string {
        $filtered = $this->filtered(
            $secondaryId,
            $categoryId,
            $familyRepository,
            $categorySecondaryRepository,
            $categoryPrimaryRepository,
        );
        // the streets are read once, so their active dwellings can be fetched
        // in one query and listed under each street
        /** @var list<Family> $streets */
        $streets = iterator_to_array($filtered['streets'], false);
        $dwellingsByStreet = [];
        foreach ($dwellingRepository->repoActiveByFamilyIdsQuery(
            array_map(static fn (Family $f): int => $f->reqId(), $streets),
        ) as $dwelling) {
            $dwellingsByStreet[$dwelling->getFamilyId() ?? 0][] = $dwelling;
        }
        $title = $this->translator->translate('street.order.run.sheet');
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/family/street_order_pdf',
            [
                'streets'           => $streets,
                'dwellingsByStreet' => $dwellingsByStreet,
                's'                 => $this->sR,
                'title'             => $title,
                'allAreas'          => $categorySecondaryRepository
                    ->optionsDataCategorySecondaries(),
            ] + $filtered,
        );
    }
}
