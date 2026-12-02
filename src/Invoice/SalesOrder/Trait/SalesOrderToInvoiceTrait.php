<?php

declare(strict_types=1);

namespace App\Invoice\SalesOrder\Trait;

use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\SalesOrder\SalesOrder;
use App\Infrastructure\Persistence\User\User;
use App\Invoice\SalesOrder\SoToInvoiceDependencies;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Json\Json;

/**
 * The two ends of SalesOrderController::soToInvoiceConfirm(): the answer when the invoice could not be made, and the
 * save of the invoice with its items, tax rates, custom fields, amount and allowances, then the answer. Split out of
 * the controller purely to stay under SonarQube's php:S1448 method-count ceiling (max 20), the same technique as
 * SalesOrderOrderResponseTrait. Relies on $this->factory, $this->webService, $this->translator, $this->invService,
 * $this->soToInvConverter and $this->flashMessage() being the composing controller's own, since trait methods run in
 * its scope.
 */
trait SalesOrderToInvoiceTrait
{
    private function buildSoToInvFailResponse(Request $request, int $soId): Response
    {
        if ($request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
            return $this->factory->createResponse(Json::encode([
                'success'       => 0,
                'flash_message' => $this->translator->translate('salesorder.copied.to.invoice.not'),
            ]));
        }
        $this->flashMessage('danger', $this->translator->translate('salesorder.copied.to.invoice.not'));
        return $this->webService->getRedirectResponse('salesorder/view', ['id' => $soId]);
    }

    /** @param array<array-key, mixed> $inv_body */
    private function performSoToInvSave(
        User $user,
        Inv $inv,
        array $inv_body,
        SalesOrder $so,
        SoToInvoiceDependencies $d,
        FormHydrator $formHydrator,
        Request $request,
    ): Response {
        $this->invService->saveInv($user, $inv, $inv_body, $d->sR, $d->gR);
        $inv_id = $inv->reqId();
        $so_id = $so->reqId();
        $this->soToInvConverter->soToInvoiceSoItems($so_id, $inv_id, $formHydrator, $d);
        $this->soToInvConverter->soToInvoiceSoTaxRates($so_id, $inv_id, $d, $formHydrator);
        $this->soToInvConverter->soToInvoiceSoCustom($so_id, $inv_id, $d, $formHydrator);
        $this->soToInvConverter->soToInvoiceSoAmount($so, $inv, $d);
        $this->soToInvConverter->soToInvoiceSoAllowanceCharges($so_id, $inv_id, $d, $formHydrator);
        $so->setInvId($inv_id);
        $so->setStatusId(8);
        $this->flashMessage('info', $this->translator->translate('salesorder.invoice.generated'));
        $d->soR->save($so);
        $isAjax = $request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        return $isAjax
            ? $this->factory->createResponse(Json::encode([
                'success' => 1,
                'flash_message' => $this->translator->translate('salesorder.copied.to.invoice'),
                'inv_id' => $inv_id,
            ]))
            : $this->webService->getRedirectResponse('inv/view', ['id' => $inv_id]);
    }
}
