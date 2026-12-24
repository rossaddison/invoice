<?php

declare(strict_types=1);

namespace App\Invoice\Inv;

use App\Auth\Permissions;
use App\Infrastructure\Persistence\{
    TaxRate\TaxRate, Inv\Inv, InvItemAllowanceCharge\InvItemAllowanceCharge,
    InvItem\InvItem, InvTaxRate\InvTaxRate
};
use App\Infrastructure\Persistence\User\User;
use App\Invoice\{
    BaseController, Inv\InvCustomFieldProcessor,
    Delivery\DeliveryRepository as DelRepo,
    InvAllowanceCharge\InvAllowanceChargeService,
    InvAmount\InvAmountService,
    InvCustom\InvCustomService,
    InvItem\InvItemService,
    InvItemAllowanceCharge\InvItemAllowanceChargeService,
    InvTaxRate\InvTaxRateService,
    InvTaxRate\InvTaxRateForm,
    Group\GroupRepository as GR,
    Inv\InvRepository as IR,
    InvCustom\InvCustomRepository as ICR,
    InvItem\InvItemRepository as IIR,
    InvItemAllowanceCharge\InvItemAllowanceChargeRepository as ACIIR,
    InvItemAmount\InvItemAmountRepository as IIAR,
    InvTaxRate\InvTaxRateRepository as ITRR,
    Setting\SettingRepository as SR,
    TaxRate\TaxRateRepository as TRR,
    UserClient\UserClientRepository as UCR,
    UserInv\UserInvRepository as UIR
};
use App\User\UserRepository as UR;
use App\Widget\{ButtonsToolbarFull, FormFields};
use App\Invoice\Helpers\{DateHelper, NumberHelper};
use App\Invoice\Inv\Trait\{Add, Archive, Attachment, BatchEmail, Calendar, Credit, Delete, Edit, Email,
    Flush, Guest, GuestCalendar, HtmlTrait, Index, MultipleCopy, OptionsData, PdfTrait, Peppol,
    PullPointMapAction, RunSheetPdf, Storecove, Trash, Typescript, UrlKey, View, HomeCareScan, HomeCareAllocation};
use Yiisoft\{
    DataResponse\ResponseFactory\DataResponseFactoryInterface,
    DataResponse\ResponseFactory\HtmlResponseFactory,
    FormModel\FormHydrator, Html\Html,
    Mailer\MailerInterface, Router\FastRoute\UrlGenerator,
    Router\HydratorAttribute\RouteArgument,
};
use Psr\{
    Log\LoggerInterface, Http\Message\ResponseInterface as Response
};

final class InvController extends BaseController
{
    use Add;
    use Archive;
    use Attachment;
    use BatchEmail;
    use Calendar;
    use Credit;
    use Delete;
    use Edit;
    use Email;
    use Flush;
    use Guest;
    use GuestCalendar;
    use HtmlTrait;
    use Index;
    use MultipleCopy;
    use OptionsData;
    use PdfTrait;
    use Peppol;
    use PullPointMapAction;
    use RunSheetPdf;
    use Storecove;
    use Trash;
    use Typescript;
    use UrlKey;
    use View;
    use HomeCareScan;
    use HomeCareAllocation;

    protected string $controllerName = 'invoice/inv';

    private readonly DateHelper $dateHelper;
    private readonly NumberHelper $numberHelper;
    private readonly DataResponseFactoryInterface $factory;
    private readonly HtmlResponseFactory $htmlResponseFactory;
    private readonly FormFields $formFields;
    private readonly ButtonsToolbarFull $buttonsToolbarFull;
    private readonly DelRepo $delRepo;
    private readonly InvAllowanceChargeService $inv_allowance_charge_service;
    private readonly InvAmountService $inv_amount_service;
    private readonly InvService $inv_service;
    private readonly InvCustomService $inv_custom_service;
    private readonly InvItemService $inv_item_service;
    private readonly InvItemAllowanceChargeService $aciis;
    private readonly InvTaxRateService $inv_tax_rate_service;
    private readonly AllocationCellResponder $allocationCells;
    private readonly LoggerInterface $logger;
    private readonly MailerInterface $mailer;
    private readonly UrlGenerator $url_generator;
    private readonly InvCustomFieldProcessor $customFieldProcessor;

    public function __construct(
        InvControllerBaseDeps $base,
        InvControllerServiceDeps $services,
        InvControllerInfraDeps $infra,
        InvControllerUIDeps $ui,
    ) {
        parent::__construct(
            $base->webService,
            $base->userService,
            $base->translator,
            $base->webViewRenderer,
            $base->session,
            $base->sR,
            $base->flash
        );
        $this->factory                      = $infra->factory;
        $this->htmlResponseFactory          = $infra->htmlResponseFactory;
        $this->logger                       = $infra->logger;
        $this->mailer                       = $infra->mailer;
        $this->url_generator                = $infra->urlGenerator;
        $this->delRepo                      = $infra->delRepo;
        $this->inv_allowance_charge_service = $services->invAllowanceChargeService;
        $this->inv_amount_service           = $services->invAmountService;
        $this->inv_service                  = $services->invService;
        $this->inv_custom_service           = $services->invCustomService;
        $this->inv_item_service             = $services->invItemService;
        $this->inv_tax_rate_service         = $services->invTaxRateService;
        $this->allocationCells              = $services->allocationCells;
        $this->aciis                        = $ui->aciis;
        $this->formFields                   = $ui->formFields;
        $this->buttonsToolbarFull           = $ui->buttonsToolbarFull;
        $this->customFieldProcessor         = $ui->customFieldProcessor;
        $this->dateHelper                   = new DateHelper($this->sR);
        $this->numberHelper                 = new NumberHelper($this->sR);
    }

    // Add, Credit, MultipleCopy
    protected function activeUser(int $client_id, UR $uR, UCR $ucR, UIR $uiR): ?User
    {
        $user_client = $ucR->repoUserquery($client_id);
        if (null !== $user_client) {
            $user_client_count = $ucR->repoUserquerycount($client_id);
            if ($user_client_count === 1) { // LooseEqualityComparison
                $user_id = $user_client->reqUserId();
                $user = $uR->findById($user_id);
                $user_inv = $uiR->repoUserInvUserIdquery($user_id);
                if (null !== $user_inv && $user_inv->getActive()) {
                    return $user;
                }
            }
        }
        return null;
    }

    // Add, Credit
    public function defaultTaxes(
        Inv $inv,
        TRR $trR,
        FormHydrator $formHydrator
    ): void {
        if ($trR->repoCountAll() > 0) {
            $taxrates = $trR->findAllPreloaded();
            /** @var TaxRate $taxrate */
            foreach ($taxrates as $taxrate) {
                // LooseEqualityComparison
                $taxrate->getTaxRateDefault() === true ? $this->defaultTaxInv(
                    $taxrate,
                    $inv,
                    $formHydrator
                ) : '';
            }
        }
    }

    public function defaultTaxInv(
        TaxRate $taxRate,
        Inv $inv,
        FormHydrator $formHydrator
    ): void {
        $inv_tax_rate = [];
        $inv_tax_rate['inv_id'] = $inv->reqId();
        $inv_tax_rate['tax_rate_id'] = $taxRate->reqId();
        /**
        * Related logic: see Settings ... View ... Taxes ...
        * Default Invoice Tax Rate Placement
        * Related logic: see
        *  ..\resources\views\invoice\setting\views partial_settings_taxes.php
        */
        $inv_tax_rate['include_item_tax'] = (
            // LooseEqualityComparison
            $this->sR->getSetting('default_include_item_tax') === '1' ? 1 : 0
        );

        $inv_tax_rate['inv_tax_rate_amount'] = 0;
        ($formHydrator->populateAndValidate(new InvTaxRateForm(), $inv_tax_rate))
                        ? $this->inv_tax_rate_service->saveInvTaxRate(
                            new InvTaxRate(),
                            $inv_tax_rate
                        ) : '';
    }

    // resources/views/invoice/inv/partial_item_table
    public function deleteInvItem(
        #[RouteArgument('id')] int $id,
        IIR $iiR,
        ACIIR $aciiR,
        IIAR $iiaR
    ): Response {
        try {
            $invItem = $this->invItem($id, $iiR);
            if ($invItem) {
                // Do not allow the item to be deleted if the invoice
                // status is sent ie. 2
                if ($invItem->getInv()?->reqStatusId() !== 2) {
                    $aciis = $aciiR->repoInvItemquery($invItem->reqId());
                    /** @var InvItemAllowanceCharge $acii */
                    foreach ($aciis as $acii) {
                        $this->aciis->deleteInvItemAllowanceCharge(
                            $acii,
                            $iiaR,
                            $aciiR
                        );
                    }
                    $this->inv_item_service->deleteInvItem($invItem);
                    $this->flashMessage('info', $this->translator->translate(
                        'record.successfully.deleted'
                    ));
                    return $this->webService->getRedirectResponse(
                        'inv/view',
                        ['id' => $invItem->reqInvId()]
                    );
                }
                $this->flashMessage(
                    'warning',
                    $this->translator->translate('delete.sent')
                );
                return $this->webService->getRedirectResponse(
                    'inv/view',
                    ['id' => $invItem->reqInvId()]
                );
            }
        } catch (\Exception $e) {
            $this->flashMessage('danger', $e->getMessage());
            unset($e);
        }
        $inv_id = (string) $this->session->get('inv_id');
        return $this->factory->createResponse(
            $this->webViewRenderer->renderPartialAsString(
                '//invoice/setting/inv_message',
                ['heading' => $this->translator->translate('items'),
                'message' =>
                    $this->translator->translate('record.successfully.deleted'),
                'url' => 'inv/view', 'id' => $inv_id],
            )
        );
    }

    // Email, PdfTrait
    public function generateInvNumberIfApplicable(
        int $inv_id,
        IR $iR,
        SR $sR,
        GR $gR
    ): void {
        if ($inv_id > 0) {
            $inv = $iR->repoInvUnloadedquery($inv_id);
            if ($inv) {
                $group_id = $inv->reqGroupId();
                if ($iR->repoCount($inv_id) > 0 && $inv->reqStatusId() === 1 && $inv->getNumber() === '') {
                    // Generate new inv number if applicable
                    $inv->setNumber((string) $this->generateInvGetNumber(
                        $group_id,
                        $sR,
                        $iR,
                        $gR
                    ));
                    $iR->save($inv);
                }
            }
        }
    }

    // above function
    private function generateInvGetNumber(
        int $group_id,
        SR $sR,
        IR $iR,
        GR $gR
    ): mixed {
        $inv_number = '';
        // LooseEqualityComparison
        if ($sR->getSetting('generate_invoice_number_for_draft') === '0') {
            /** @var mixed $inv_number */
            $inv_number = $iR->getInvNumber($group_id, $gR);
        }
        return $inv_number;
    }

    // Delete, Edit, Email, View
    private function inv(int $id, IR $invRepo, bool $unloaded = false): ?Inv
    {
        if ($id) {
            $inv = ($unloaded ? $invRepo->repoInvUnLoadedquery($id) :
                $invRepo->repoInvLoadedquery($id));
            if (null !== $inv) {
                return $inv;
            }
            return null;
        }
        return null;
    }

    /**
     * Used in: Edit, Email, HtmlTrait, PdfTrait, View
     * @param int $inv_id
     * @param icR $icR
     * @return array
     */
    public function invCustomValues(int $inv_id, ICR $icR): array
    {
        // Get all the custom fields that have been registered with this inv on
        // creation, retrieve existing values via repo, and populate
        // custom_field_form_values array
        $custom_field_form_values = [];
        if ($inv_id > 0) {
            if ($icR->repoInvCount($inv_id) > 0) {
                $inv_custom_fields = $icR->repoFields($inv_id);
                /**
                 * @var int $key
                 * @var string $val
                 */
                foreach ($inv_custom_fields as $key => $val) {
                    $custom_field_form_values['custom['
                        . (string) $key . ']'] = $val;
                }
            }
            return $custom_field_form_values;
        }
        return [];
    }

    // deleteInvItem
    private function invItem(int $id, IIR $invitemRepository): ?InvItem
    {
        if ($id) {
            $invitem = $invitemRepository->repoInvItemquery($id) ?: null;
            if ($invitem === null) {
                return null;
            }
            return $invitem;
        }
        return null;
    }

    // deleteInvTaxRate
    protected function invtaxrate(int $id, ITRR $invtaxrateRepository): ?InvTaxRate
    {
        if ($id) {
            $invtaxrate =
                $invtaxrateRepository->repoInvTaxRatequery($id);
            if (null !== $invtaxrate) {
                return $invtaxrate;
            }
        }
        return null;
    }

    /**
     * Purpose:
     * Prevent browser manipulation and ensure that views are only accessible
     * to users 1. with the observer role's VIEW_INV permission and 2. supervise a
     * client requested invoice and are an active current user for these client's
     * invoices.
     * Used in: Attachment, PdfTrait, View
     */
    protected function rbacObserver(Inv $inv, UCR $ucR, UIR $uiR): bool
    {
        $statusId = $inv->reqStatusId();
        // has observer role
        if ($statusId > 0
            && $this->userService->hasPermission(Permissions::VIEW_INV)
            && !$this->userService->hasPermission(Permissions::EDIT_INV)
            // the invoice  is not a draft i.e. has been sent
            && $statusId !== 1
            // the invoice is intended for the current user
            && ($inv->reqUserId() === $this->userService->getUser()?->reqId())
            // the invoice client is associated with the above user
            // the observer user may be paying for more than one client
            && ($ucR->repoUserClientqueryCount(
                $inv->reqUserId(),
                $inv->reqClientId()
            ) > 0)) {
            $userInv = $uiR->repoUserInvUserIdquery($inv->reqUserId());
            // the current observer user is active
            if (null !== $userInv && $userInv->getActive()) {
                return true;
            }
        }
        return false;
    }

    // PdfTrait, View
    protected function rbacAccountant(): bool
    {
        return $this->userService->hasPermission(Permissions::VIEW_INV)
            && $this->userService->hasPermission(Permissions::VIEW_PAYMENT)
            && $this->userService->hasPermission(Permissions::EDIT_PAYMENT);
    }

    // Attachment, Edit, PdfTrait, View
    protected function rbacAdmin(): bool
    {
        return $this->userService->hasPermission(Permissions::VIEW_INV)
            && $this->userService->hasPermission(Permissions::EDIT_INV);
    }

    /**
     * Purpose: Warning: Setting 'Mark invoices as sent when copy' should
     * only be ON during development
     * Use: Toggle Button on Flash message reminder
     */
    protected function markSentFlash(string $_language): void
    {
        // Get the current mark_invoice_sent_copy setting
        $mark_sent = $this->sR->getSetting('mark_invoices_sent_copy');
        // Get the setting_id to allow for editing
        $setting = $this->sR->withKey('mark_invoices_sent_copy');
        $setting_url = '';
        if (null !== $setting) {
            $setting_id = $setting->reqSettingId();
            $setting_url = $this->url_generator->generate(
                'setting/markSent',
                ['_language' => $_language, 'setting_id' => $setting_id]
            );
        }
        // LooseEqualityComparison
        $level = $mark_sent === '0' ? 'success' : 'danger';
        $on_off = $mark_sent === '0' ? 'off' : 'on'; // LooseEqualityComparison
        /**
         * @link https://emojipedia.or/check-mark
         * @link https://emojipedia.org/cross-mark  ️
         */
        $message = ($mark_sent === '0' ? '✔' : '❌') // LooseEqualityComparison
            . $this->translator->translate('mark.sent.'
            . $on_off) . str_repeat('&nbsp;', 2)
            . (!empty($setting_url) ? (string) Html::a(
                Html::tag(
                    'i',
                    '',
                    ['class' => 'bi bi-pencil'],
                ),
                $setting_url,
                ['class' => 'btn btn-' . $level],
            )
          : '');
        $this->flashMessage($level, $message);
    }

    protected function displayEditDeleteButtons(bool $inv_is_read_only): bool
    {
        if (!$inv_is_read_only
                && ($this->sR->getSetting('disable_read_only') === (string) 0)) {
            return true;
        }
        return $this->sR->getSetting('disable_read_only') === (string) 1;
    }

    protected function flashNoEnabledGateways(
        array $enabled_gateways,
        string $message
    ): void {
        if (empty(array_filter($enabled_gateways))) {
            $this->flashMessage('warning', $message);
        }
    }
}
