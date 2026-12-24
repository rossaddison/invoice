<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Trait;

use App\Auth\Permissions;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\InvAmount\InvAmount;
use App\Invoice\{
    InvAllowanceCharge\InvAllowanceChargeForm, InvItem\InvItemForm,
    Client\ClientRepository as CR,
    CustomValue\CustomValueRepository as CVR,
    CustomField\CustomFieldRepository as CFR,
    Inv\InvAttachmentsForm,
    Inv\InvForm,
    Inv\InvViewComputedDeps,
    Inv\InvViewService,
    InvCustom\InvCustomForm,
    InvItem\InvItemRepository as IIR,
    InvTaxRate\InvTaxRateRepository as ITRR,
    Group\GroupRepository as GR,
    Inv\InvRepository as IR,
    Upload\UploadRepository as UPR
};
use App\Invoice\Helpers\CalcInvDeps;
use App\Invoice\Helpers\CustomValuesHelper as CVH;
use App\Widget\{Bootstrap5ModalTranslatorMessageWithoutAction
};
use Yiisoft\{Data\Paginator\OffsetPaginator,
    Router\HydratorAttribute\RouteArgument,
    Yii\View\Renderer\WebViewRenderer
};
use Psr\Http\Message\ResponseInterface as Response;

trait View
{
    // The accesschecker in config/routes ensures that only users with viewInv
    // permission can reach this

    public function view(
        WebViewRenderer $head,
        #[RouteArgument('id')]
        int $id,
        #[RouteArgument('_language')]
        string $_language,
        InvViewService $service,
    ): Response {
        $inv = $this->inv($id, $service->core->iR, false);
        $enabled_gateways = $this->sR->paymentGatewaysEnabledDriverList();
        $this->flashNoEnabledGateways(
            $enabled_gateways,
            $this->translator->translate('payment.gateway.no')
        );
        if ($inv) {
            $sales_order_number = '';
            if (null !== $inv->getSoId()) {
                $so = $service->relation->soR->repoSalesOrderUnloadedquery((int) $inv->getSoId());
                $sales_order_number = $so?->getNumber() ?? '';
            }
            $invAllowanceChargeForm = new InvAllowanceChargeForm();
            $read_only = $inv->getIsReadOnly();
            $this->session->set('inv_id', $inv->reqId());
            $this->numberHelper->calculateInv(
                (int) $this->session->get('inv_id'),
                new CalcInvDeps($service->allowance->aciR, $service->items->iiR, $service->items->iiaR, $service->allowance->itrR, $service->core->iaR, $service->core->iR, $service->core->pymR)
            );
            $inv_amount = (($service->core->iaR->repoInvAmountCount($inv->reqId()) > 0) ?
                    $service->core->iaR->repoInvquery((int) $this->session->get('inv_id')) :
                null);
            if ($inv_amount) {
                $inv_custom_values = $this->invCustomValues(
                    (int) $this->session->get('inv_id'),
                    $service->core->icR
                );
                $computed = new InvViewComputedDeps(
                    enabled_gateways: $enabled_gateways,
                    sales_order_number: $sales_order_number,
                    invAllowanceChargeForm: $invAllowanceChargeForm,
                    read_only: $read_only,
                    inv_custom_values: $inv_custom_values,
                    is_recurring: $service->core->irR->repoCount((int) $this->session->get('inv_id')) > 0,
                    show_buttons: $this->displayEditDeleteButtons($read_only),
                    url_key: $inv->getUrlKey(),
                    client_id: $inv->reqClientId(),
                    delivery_location_id: $inv->getDeliveryLocationId(),
                    bootstrap5ModalTranslatorMessageWithoutAction:
                        new Bootstrap5ModalTranslatorMessageWithoutAction($this->webViewRenderer),
                    inv_amount: $inv_amount,
                );
                $parameters = $this->buildViewParameters($id, $_language, $head, $inv, $service, $computed);
                if ($this->rbacObserver($inv, $service->relation->ucR, $service->relation->uiR)
                    || $this->rbacAdmin()
                    || $this->rbacAccountant()) {
                    return $this->webViewRenderer->render('view', $parameters);
                }
            }
            return $this->webService->getNotFoundResponse();
        }
        return $this->webService->getNotFoundResponse();
    }

    /**
     * The view-data array for view() — extracted alongside
     * InvViewComputedDeps so view() itself stays under SonarQube's
     * php:S138 150-line ceiling; see that class's own docblock for why
     * $computed exists at all.
     * @return array<string, mixed>
     */
    private function buildViewParameters(
        int $id,
        string $_language,
        WebViewRenderer $head,
        Inv $inv,
        InvViewService $service,
        InvViewComputedDeps $computed,
    ): array {
        return [
            'aciR' => $service->allowance->aciR,
            'alert' => $this->alert(),
            'custom_fields' => $service->meta->cfR->repoTablequery('inv_custom'),
            'custom_values' =>
            $service->meta->cvR->fixCfValueToCf(
                $service->meta->cfR->repoTablequery('inv_custom')
            ),
            'cvH' => new CVH($this->sR, $service->meta->cvR),
            'enabled_gateways' => $computed->enabled_gateways,
            'fields' => $service->core->icR->repoFields(
                (int) $this->session->get('inv_id')
            ),
            'form' => InvForm::show($inv),
            'iaR' => $service->core->iaR,
            'inv' => $inv,
            'invEdit' => $this->userService->hasPermission(
                Permissions::EDIT_INV
            ),
            'inv_custom_values' => $computed->inv_custom_values,
            'isRecurring' => $computed->is_recurring,
            'inv_statuses' => $service->core->iR->getStatuses($this->translator),
            'paymentCfExist' =>
                $service->meta->cfR->repoTableCountquery('payment_custom') > 0,
            'paymentEdit' => $this->userService->hasPermission(
                Permissions::EDIT_PAYMENT
            ),
            'paymentView' => $this->userService->hasPermission(
                Permissions::VIEW_PAYMENT
            ),
            'email_templates_invoice' => $service->meta->etR->findAllPreloaded(),
            'invoice_groups' => $service->core->gR->findAllPreloaded(),
            'payment_methods' => $service->meta->pmR->findAllWithActive(1),
            'payments' => $service->core->pymR->repoCount(
                (int) $this->session->get('inv_id')
            ) > 0 ?
                    $service->core->pymR->repoInvquery(
                        (int) $this->session->get('inv_id')
                    ) : null,
            'peppol_doc_currency_toggle' =>
                $this->sR->getSetting('peppol_doc_currency_toggle'),
            'peppol_stream_toggle' =>
                $this->sR->getSetting('peppol_xml_stream'),
            'readOnly' => $computed->read_only,
            'sales_order_number' => $computed->sales_order_number,
            'showButtons' => $computed->show_buttons,
            'title' => $this->translator->translate('view'),
            'add_inv_item_product' =>
                $this->viewBuildAddItemProductPartial($_language, $service),
            'add_inv_item_task' =>
                $this->viewBuildAddItemTaskPartial($_language, $service, $computed->is_recurring),
            'modal_choose_items' => $this->viewBuildModalChooseItemsPartial($service),
            'modal_choose_tasks' => $this->viewBuildModalChooseTasksPartial($head, $service),
            'modal_add_inv_tax' => $this->viewBuildModalAddInvTaxPartial($service),
            'modal_add_allowance_charge' =>
                $this->viewBuildModalAddAllowanceChargePartial($service, $computed->invAllowanceChargeForm),
            'modal_copy_inv' => $this->viewBuildModalCopyInvPartial($service),
            'partial_item_table' => $this->viewPartialItemTable(
                $computed->show_buttons,
                $id,
                $service,
                $computed->inv_amount,
            ),
            'modal_delete_inv' =>
                $this->viewModalDeleteInv($_language),
            'modal_delete_items' => $this->viewModalDeleteItems($service->items->iiR),
            'modal_change_client' =>
                $this->viewModalChangeClient($id, $service->relation->cR, $service->core->iR),
            'modal_inv_to_pdf' => $this->viewModalInvToPdf($id, $service->core->iR),
            'modal_inv_to_modal_pdf' =>
                $this->viewModalInvToModalPdf($id, $service->core->iR),
            'modal_pdf' => $this->viewModalPdf(),
            'modal_inv_to_html' =>
                $this->viewModalInvToHtml($id, $service->core->iR),
            'modal_create_credit' =>
                $this->viewModalCreateCredit($id, $service->core->gR, $service->core->iR),
            'view_custom_fields' =>
                $this->viewCustomFields($service->meta->cfR, $service->meta->cvR, $computed->inv_custom_values),
            'partial_inv_attachments' =>
                $this->viewPartialInvAttachments(
                    $_language,
                    $computed->url_key,
                    $computed->client_id,
                    $service->relation->upR
                ),
            'partial_inv_delivery_location' =>
                    $this->viewPartialDeliveryLocation(
                        $_language,
                        $service->relation->dlR,
                        (int) $computed->delivery_location_id
                    ),
            'modal_message_no_payment_method' =>
                $computed->bootstrap5ModalTranslatorMessageWithoutAction
                ->renderPartialLayoutWithTranslatorMessageAsString(
                    $this->translator->translate('payment.method'),
                    $this->translator->translate(
                        'payment.information.payment.method.required'
                    ),
                    'inv',
                ),
            'buttonsToolbarFull' => $this->buttonsToolbarFull->render(
                $inv,
                $service->core->iaR,
                $this->userService->hasPermission(Permissions::EDIT_INV),
                $computed->read_only,
                $this->sR->getSetting('enable_vat_registration'),
                $service->meta->cfR->repoTableCountquery('payment_custom') > 0,
                $this->rbacAdmin()
                    || $this->rbacObserver($inv, $service->relation->ucR, $service->relation->uiR),
            ),
        ];
    }

    private function viewBuildAddItemProductPartial(
        string $_language,
        InvViewService $service,
    ): string {
        $invoice = (int) $this->session->get('inv_id');
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/invitem/_item_form_product',
            [
            'actionName' => 'invitemhtmx/addProduct',
            'actionArguments' => ['_language' => $_language],
            'errors' => [],
            'form' => new InvItemForm(),
            'inv' => $service->core->iR->repoInvLoadedquery($invoice),
            'isRecurring' => $service->core->irR->repoCount($invoice) > 0,
            'inv_id' => $invoice,
            'invItemAllowancesCharges' => $service->allowance->aciiR->repoACIquery($invoice),
            'invItemAllowancesChargesCount' => $service->allowance->aciiR->repoInvcount($invoice),
            'taxRates' => $service->meta->trR->findAllPreloaded(),
            'products' => $service->items->pR->findAllPreloaded(),
            'units' => $service->meta->unR->findAllPreloaded(),
        ]
        );
    }

    private function viewBuildAddItemTaskPartial(
        string $_language,
        InvViewService $service,
        bool $is_recurring,
    ): string {
        $invoice = (int) $this->session->get('inv_id');
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/invitem/_item_form_task',
            [
            'actionName' => 'invitemhtmx/addTask',
            'actionArguments' => ['_language' => $_language],
            'errors' => [],
            'form' => new InvItemForm(),
            'inv' => $service->core->iR->repoInvLoadedquery($invoice),
            'isRecurring' => $is_recurring,
            'inv_id' => $invoice,
            'taxRates' => $service->meta->trR->findAllPreloaded(),
            'tasks' => $service->items->taskR->repoTaskStatusquery(3),
            'units' => $service->meta->unR->findAllPreloaded(),
        ]
        );
    }

    private function viewBuildModalChooseItemsPartial(
        InvViewService $service,
    ): string {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/product/modal_product_lookups_inv',
            [
                'families' => $service->allowance->fR->findAllPreloaded(),
                'default_item_tax_rate' =>
                    $this->sR->getSetting('default_item_tax_rate') !== '' ?: 0,
                'filter_product' => '',
                'filter_family' => '',
                'reset_table' => '',
                'products' => $service->items->pR->findAllPreloadedWithPrice(),
                'partial_product_table_modal' =>
                    $this->webViewRenderer->renderPartialAsString(
                        '//invoice/product/_partial_product_table_modal',
                        ['products' => $service->items->pR->findAllPreloadedWithPrice()],
                    ),
            ],
        );
    }

    private function viewBuildModalChooseTasksPartial(
        WebViewRenderer $head,
        InvViewService $service,
    ): string {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/task/modal_task_lookups_inv',
            [
                'partial_task_table_modal' =>
                    $this->webViewRenderer->renderPartialAsString(
                        '//invoice/task/partial_task_table_modal',
                        [
                        'tasks' => $service->items->taskR->repoTaskStatusquery(3),
                        'projectR' => $service->items->prjctR,
                        'dateHelper' => $this->dateHelper,
                        'numberHelper' => $this->numberHelper,
                    ]
                    ),
                'default_item_tax_rate' =>
                    $this->sR->getSetting('default_item_tax_rate') !== '' ?: 0,
                'tasks' => $service->items->taskR->findAllPreloaded(),
                'head' => $head,
            ],
        );
    }

    private function viewBuildModalAddInvTaxPartial(
        InvViewService $service,
    ): string {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/inv/modal_add_inv_tax',
            [
                'taxRates' => $service->meta->trR->findAllPreloaded(),
            ]
        );
    }

    private function viewBuildModalAddAllowanceChargePartial(
        InvViewService $service,
        InvAllowanceChargeForm $invAllowanceChargeForm,
    ): string {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/inv/modal_add_allowance_charge',
            [
                'modal_add_allowance_charge_form' =>
                    $this->webViewRenderer->renderPartialAsString(
                        '//invoice/inv/modal_add_allowance_charge_form',
                        [
                            'optionsDataAllowanceCharges' =>
                                $service->allowance->acR->optionsDataAllowanceCharges(),
                            'acTemplateData' =>
                                $service->allowance->acR->acTemplateDataForJs(),
                            'actionName' => 'invallowancecharge/add',
                            'actionArguments' => ['inv_id' => (int) $this->session->get('inv_id')],
                            'errors' => [],
                            'title' => $this->translator->translate('allowance.or.charge.add'),
                            'form' => $invAllowanceChargeForm,
                        ],
                    ),
            ]
        );
    }

    private function viewBuildModalCopyInvPartial(
        InvViewService $service,
    ): string {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/inv/modal_copy_inv',
            [
            'inv' => $service->core->iR->repoInvLoadedquery(
                (int) $this->session->get('inv_id')
            ),
            'clients' => $service->relation->cR->repoUserClient(
                $service->relation->ucR->getClientsWithUserAccounts()
            ),
            'groups' => $service->core->gR->findAllPreloaded(),
        ]
        );
    }

    // resources/views/invoice/inv/partial_item_table has this route
    public function deleteInvTaxRate(
        #[RouteArgument('id')] int $id,
        ITRR $invtaxrateRepository
    ): Response {
        try {
            $inv_tax_rate = $this->invtaxrate($id, $invtaxrateRepository);
            if (null === $inv_tax_rate) {
                // already gone (a stale page): nothing to delete, and a null must never reach the repository
                $this->flashMessage('warning', $this->translator->translate('no.records'));
            } else {
                $this->inv_tax_rate_service->deleteInvTaxRate($inv_tax_rate);
                $this->flashMessage('info', $this->translator->translate('record.successfully.deleted'));
            }
        } catch (\Exception $e) {
            $this->flashMessage('danger', $e->getMessage());
            unset($e);
        }
        $inv_id = (string) $this->session->get('inv_id');
        return $this->webService->getRedirectResponse('inv/view', ['id' => $inv_id]);
    }

    private function viewCustomFields(
        CFR $cfR,
        CVR $cvR,
        array $inv_custom_values
    ): string {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/inv/view_custom_fields',
            [
            'custom_fields' => $cfR->repoTablequery('inv_custom'),
            'custom_values' =>
                $cvR->fixCfValueToCf(
                    $cfR->repoTablequery('inv_custom')
                ),
            'inv_custom_values' => $inv_custom_values,
            'cvH' => new CVH($this->sR, $cvR),
            'invCustomForm' => new InvCustomForm(),
        ]
        );
    }

    private function viewModalChangeClient(int $id, CR $cR, IR $iR): string
    {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/inv/modal_change_client',
            [
            'inv' => $this->inv($id, $iR, true),
            'clients' => $cR->findAllPreloaded(),
        ]
        );
    }

    private function viewModalCreateCredit(int $id, GR $gR, IR $iR): string
    {
        $creditNoteGroup = $gR->repoGroupByName('Credit Note Group');
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/inv/modal_create_credit',
            [
            'invoice_groups' => $gR->repoCountAll() > 0 ? $gR->findAllPreloaded() : null,
            'creditNoteGroupId' => $creditNoteGroup !== null ? $creditNoteGroup->reqId() : 0,
            'inv' => $this->inv($id, $iR, false),
        ]
        );
    }

    private function viewModalDeleteInv(string $_language): string
    {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/inv/modal_delete_inv',
            [
            'actionName' => 'inv/delete',
            'actionArguments' => ['id' =>
                $this->session->get('inv_id'), '_language' => $_language],
        ]
        );
    }

    private function viewModalDeleteItems(IIR $iiR): string
    {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/inv/modal_delete_item',
            [
            'partial_item_table_modal' =>
                $this->webViewRenderer->renderPartialAsString(
                    '//invoice/invitem/_partial_item_table_modal',
                    [
                'invItems' => $iiR->repoInvquery(
                    (int) $this->session->get('inv_id')
                ),
            ]
                ),
        ]
        );
    }

    private function viewModalInvToPdf(int $id, IR $iR): string
    {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/inv/modal_inv_to_pdf',
            [
            'inv' => $this->inv($id, $iR, true),
        ]
        );
    }

    private function viewModalInvToModalPdf(int $id, IR $iR): string
    {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/inv/modal_inv_to_modal_pdf',
            [
            'inv' => $this->inv($id, $iR, true),
        ]
        );
    }

    private function viewModalInvToHtml(int $id, IR $iR): string
    {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/inv/modal_inv_to_html',
            [
            'inv' => $this->inv($id, $iR, true),
        ]
        );
    }

    private function viewPartialInvAttachments(
        string $_language,
        string $url_key,
        int $client_id,
        UPR $upR
    ): string {
        $uploads = $upR->repoUploadUrlClientquery($url_key, $client_id);
        $paginator = new OffsetPaginator($uploads);
        $invEdit = $this->userService->hasPermission(Permissions::EDIT_PAYMENT);
        $invView = $this->userService->hasPermission(Permissions::VIEW_PAYMENT);
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/inv/partial_inv_attachments',
            [
            'form' => new InvAttachmentsForm(),
            'invEdit' => $invEdit,
            'invView' => $invView,
            'partial_inv_attachments_list' =>
                $this->webViewRenderer->renderPartialAsString(
                    '//invoice/inv/partial_inv_attachments_list',
                    [
                    'paginator' => $paginator,
                    'invEdit' => $invEdit,
                ]
                ),
            'actionName' => 'inv/attachment',
            'actionArguments' => ['id' => $this->session->get('inv_id'),
                '_language' => $_language],
        ]
        );
    }

    private function viewPartialItemTable(
        bool $show_buttons,
        int $id,
        InvViewService $service,
        ?InvAmount $invAmount,
    ): string {
        $inv = $this->inv($id, $service->core->iR, false);
        if ($inv) {
            $draft = $inv->reqStatusId() === 1; // LooseEqualityComparison
            $inv_tax_rates = (($service->allowance->itrR->repoCount(
                (int) $this->session->get('inv_id')
            ) > 0) ?
                    $service->allowance->itrR->repoInvquery((int) $this->session->get('inv_id'))
                    : null);
            $packHandleShipTotal = $service->allowance->aciR->getPackHandleShipTotal($inv->reqId());
            return $this->webViewRenderer->renderPartialAsString(
                '//invoice/inv/partial_item_table',
                [
                'packHandleShipTotal' => $packHandleShipTotal,
                'aciiR' => $service->allowance->aciiR,
                'draft' => $draft,
                'piR' => $service->items->piR,
                'showButtons' => $show_buttons,
                'included' => $this->translator->translate('item.tax.included'),
                'excluded' => $this->translator->translate('item.tax.excluded'),
                // Every product, not only those priced above zero: the table's
                // item dropdown must find a zero-priced item's product too.
                'products' => $service->items->pR->findAllPreloaded(),
                'tasks' => $service->items->taskR->repoTaskStatusquery(3),
                'userCanEdit' => $this->userService->hasPermission(
                    Permissions::EDIT_INV
                ),
                'invItems' => $service->items->iiR->repoInvquery((int) $this->session->get('inv_id')),
                'invItemAmountR' => $service->items->iiaR,
                'invTaxRates' => $inv_tax_rates,
                'invAmount' => $invAmount,
                'inv' => $service->core->iR->repoInvLoadedquery(
                    (int) $this->session->get('inv_id')
                ),
                'taxRates' => $service->meta->trR->findAllPreloaded(),
                'units' => $service->meta->unR->findAllPreloaded(),
                'stockWarning' => null,
            ]
            );
        }
        return '';
    }
}
