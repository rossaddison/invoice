<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Trait;

use App\Invoice\Inv\InvIndexFilter;
use App\Invoice\Inv\InvIndexListDeps;
use App\Invoice\Inv\InvIndexNavDeps;
use App\Invoice\Inv\PullPointKml;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * The HomeCare card view's "Download pull point map": the pull points of the invoice index's current filter as a KML
 * file for Google My Maps, from the same filter handling as the run sheet PDF. Route-guarded by EDIT_INV. Expects the
 * consuming class to provide indexHomeCareRunContext() (Trait\Index), $this->sR, $this->translator, $this->webService
 * and flashMessage().
 *
 * @property \App\Invoice\Setting\SettingRepository $sR
 */
trait PullPointMapAction
{
    public function pullPointMap(
        Request $request,
        InvIndexFilter $filter,
        InvIndexListDeps $list,
        InvIndexNavDeps $nav,
        ResponseFactoryInterface $responseFactory,
        StreamFactoryInterface $streamFactory,
    ): Response {
        if ('1' !== $this->sR->getSetting('homecare_auto_invoice_enabled')) {
            return $this->webService->getNotFoundResponse();
        }
        $effectiveStatus = isset($filter->filterStatus) && !empty($filter->filterStatus)
            ? (int) $filter->filterStatus
            : 0;
        $run = $this->indexHomeCareRunContext($request, $filter);
        $invs = $list->invRepo->filterCombined($filter, $run, $effectiveStatus);
        $map = $nav->homeCareCards->pullPointMap($nav->homeCareCards->order($invs->read())->read());

        if (0 === $map->withGps()) {
            $this->flashMessage('warning', $this->translator->translate('homecare.pullpointmap.none'));
            return $this->webService->getRedirectResponse('inv/index', [], ['view' => 'cards']);
        }

        $kml = PullPointKml::build(
            $map,
            $this->translator->translate('homecare.pullpointmap.title'),
            sprintf($this->translator->translate('homecare.pullpointmap.left.out'), $map->withoutGps),
        );
        return $responseFactory->createResponse(200)
            ->withHeader('Content-Type', PullPointKml::MIME_TYPE)
            ->withHeader('Content-Disposition', 'attachment; filename="pull-points-' . date('Ymd') . '.kml"')
            ->withHeader('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->withBody($streamFactory->createStream($kml));
    }
}
