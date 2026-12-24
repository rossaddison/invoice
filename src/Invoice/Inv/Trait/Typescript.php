<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Trait;

use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\InvTaxRate\InvTaxRate;
use App\Invoice\{
    InvTaxRate\InvTaxRateForm, Group\GroupRepository as GR,
    Inv\InvRepository as IR};
use Psr\{
    Http\Message\ResponseInterface as Response,
    Http\Message\ServerRequestInterface as Request,
};
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Json\Json;

trait Typescript
{
    // Invoice\Asset\InvoiceCdnAsset.php OR InvoiceNodeModulesAsset.php
    // Invoice\Asset\rebuild\js\invoice-typescript-iife.min.js
    // src\typescript\invoice.ts handleMarkAsSent
    public function markAsSent(Request $request, IR $iR, GR $gR): Response
    {
        $data = $request->getQueryParams();
        $parameters = ['success' => 0];
        /**
         * @var array $data['keylist']
         */
        $keyList = $data['keylist'] ?? [];
        if (empty($keyList)) {
            return $this->factory->createResponse(Json::encode($parameters));
        }
        $skippedDoNotSend = 0;
        /**
         * @var string $value
         */
        foreach ($keyList as $value) {
            /**
             * @var Inv $inv
             */
            $inv = $iR->repoInvUnLoadedquery((int) $value);
            if ($inv->blocksSending()) {
                $skippedDoNotSend++;
                continue;
            }
            if ($this->markSingleInvAsSent($inv, $iR, $gR)) {
                $parameters['success'] = 1;
            }
        }
        $this->flashMessage(
            'info',
            $this->translator->translate('record.successfully.updated')
        );
        if ($skippedDoNotSend > 0) {
            $this->flashMessage('warning', $skippedDoNotSend
                . ' ' . $this->translator->translate('do.not.send.blocksBulkSent'));
        }
        return $this->factory->createResponse(Json::encode($parameters));
    }

    /**
     * If the invoice has been sent either by 1. checkbox and the 'sent' button in
     * the index or by 2. 'email' then it must be made readonly so that it cannot be
     * edited depending on what the 'read_only_toggle' status is and whether read
     * only effects i.e. disable_read_only, are being used. 'disable_read_only' is
     * false by default in InvoiceController on setting up.
     *
     * Related logic: see 'read_only_toggle' Settings ....
     * Invoices ... Other Settings ... Disable the read only button on ... {status}
     *
     * @return bool whether the invoice was updated
     */
    private function markSingleInvAsSent(Inv $inv, IR $iR, GR $gR): bool
    {
        if (null === $inv->getInvAmount()->getTotal() || $inv->getInvAmount()->getTotal() <= 0) {
            return false;
        }
        $inv->setStatusId(2);
        if (strlen($inv->getNumber() ?? '') === 0) { // LooseEqualityComparison
            $inv->setNumber((string) $gR->generateNumber($inv->reqGroupId(), true));
        }
        if ($this->shouldMarkReadOnly('0')) {
            $inv->setIsReadOnly(true);
        }
        $iR->save($inv);
        return true;
    }

    public function markSentAsDraft(Request $request, IR $iR): Response
    {
        $data = $request->getQueryParams();
        $parameters = ['success' => 0];
        /**
         * @var array $data['keylist']
         */
        $keyList = $data['keylist'] ?? [];
        if (!empty($keyList)) {
            /**
             * @var string $value
             */
            foreach ($keyList as $value) {
                /**
                 * @var \App\Infrastructure\Persistence\Inv\Inv $inv
                 */
                $inv = $iR->repoInvUnLoadedquery((int) $value);
                if ($inv->getInvAmount()->getTotal() >= 0) {
                    /**
                     * Only invoices with a 'sent' status are targeted to be
                     * set to draft
                     */
                    if ($inv->reqStatusId() === 2) { // LooseEqualityComparison
                        $inv->setStatusId(1);
                    }
                    /**
                     * Invoices are set to 'read only' if the status is 'sent'
                     * and the ability to mark invoices as 'read only' has now
                     * been disabled
                     */
                    if ($this->shouldMarkReadOnly('1')) {
                        /**
                         * The invoice is now a draft and so now must be
                         * editable i.e. not 'read-only'
                         */
                        $inv->setIsReadOnly(false);
                    }
                    $iR->save($inv);
                    $parameters['success'] = 1;
                }
            }
            $this->flashMessage(
                'info',
                $this->translator->translate('record.successfully.updated')
            );
            $this->flashMessage(
                'success',
                $this->translator->translate('security.disable.read.only.success')
            );
        }
        return $this->factory->createResponse(Json::encode($parameters));
    }

    private function shouldMarkReadOnly(string $disableReadOnlyValue): bool
    {
        // LooseEqualityComparison
        return $this->sR->getSetting('read_only_toggle') === '2'
            // LooseEqualityComparison
            && $this->sR->getSetting('disable_read_only') === $disableReadOnlyValue;
    }

    // invoice\src\typescript\invoice.ts handleAddInvoiceTax
    public function saveInvTaxRate(
        Request $request,
        FormHydrator $formHydrator
    ): Response {
        $body = $request->getQueryParams();
        $ajax_body = [
            'inv_id' => $body['inv_id'],
            'tax_rate_id' => $body['inv_tax_rate_id'],
            'include_item_tax' => $body['include_inv_item_tax'],
            'inv_tax_rate_amount' => 0.00,
        ];
        $invTaxRate = new InvTaxRate();
        $form = new InvTaxRateForm();
        if ($formHydrator->populateAndValidate($form, $ajax_body)) {
            $this->inv_tax_rate_service->saveInvTaxRate($invTaxRate, $ajax_body);
            $parameters = [
                'success' => 1,
            ];
            //return response to inv.js to reload page at location
            return $this->factory->createResponse(Json::encode($parameters));
        }
        $parameters = [
            'success' => 0,
        ];
        //return response to inv.js to reload page at location
        return $this->factory->createResponse(Json::encode($parameters));
    }
}
