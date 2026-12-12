<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\InvItem\InvItem;
use App\Infrastructure\Persistence\Payment\Payment;
use App\Infrastructure\Persistence\User\User;
use App\Auth\Form\HomeCareSignupForm;
use App\Invoice\Enum\ServiceType;
use App\Invoice\Group\GroupRepository as gR;
use App\Invoice\Helpers\InvRecalculator;
use App\Invoice\Inv\InvForm;
use App\Invoice\Inv\InvRepository as iR;
use App\Invoice\Inv\InvService;
use App\Invoice\InvItem\IiAddProductDeps;
use App\Invoice\InvItem\InvItemService;
use App\Invoice\InvItemAmount\InvItemAmountRepository as iiaR;
use App\Invoice\InvItemAmount\InvItemAmountService as iias;
use App\Invoice\Payment\PaymentService;
use App\Invoice\PaymentMethod\PaymentMethodRepository as pmR;
use App\Invoice\Product\ProductRepository as pR;
use App\Invoice\Product\ProductService;
use App\Invoice\ProductClient\ProductClientService;
use App\Invoice\Setting\SettingRepository as sR;
use App\Invoice\TaxRate\TaxRateRepository as trR;
use App\Invoice\Unit\UnitRepository as unR;
use App\User\UserRepository as uR;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Rbac\Manager;

/**
 * Raises the first invoice for a customer whose invitation was just confirmed: one line on the shared "HomeCare
 * Service" product at the invitation's price, sent (status 2) and left unpaid, or recorded as paid in cash when the
 * invitation said so. It mirrors what the public signup raises (HomeCareSignupController), with one difference: the
 * customer has no user account here, so the invoice belongs to an admin: the admin follows it up, while a cleaner who
 * made the invitation is only there to clean. That is the admin who made the invitation, else the first admin by user
 * id. The customer reaches it through its url_key link, which needs no account.
 *
 * Returns the invoice id, or null when something is not set up (no admin, tax rate, unit or default invoice group, or
 * the invoice did not validate). The caller keeps the confirmation either way.
 *
 * @api
 */
final class HomeCareFirstInvoice
{
    public function __construct(
        private readonly uR $users,
        private readonly ProductService $productService,
        private readonly trR $taxRates,
        private readonly unR $units,
        private readonly iR $invoices,
        private readonly InvService $invService,
        private readonly gR $groups,
        private readonly InvItemService $invItemService,
        private readonly pR $products,
        private readonly iias $itemAmountService,
        private readonly iiaR $itemAmounts,
        private readonly sR $settings,
        private readonly InvRecalculator $recalculator,
        private readonly ProductClientService $productClients,
        private readonly PaymentService $payments,
        private readonly pmR $paymentMethods,
        private readonly FormHydrator $formHydrator,
        private readonly Manager $rbac,
    ) {
    }

    public function raise(HomeCareInvitation $invitation, Client $client, Dwelling $dwelling, \DateTimeImmutable $now): ?int
    {
        $taxRate = $this->taxRates->repoFirstByIdQuery();
        $unit = $this->units->repoFirstByIdQuery();
        $ownerId = $this->ownerId($invitation->getCreatedByUserId());
        if (null === $taxRate || null === $unit || null === $ownerId) {
            return null;
        }
        $user = $this->users->findById($ownerId);
        $product = $this->productService->findOrCreateHomeCareServiceProduct($dwelling->reqFamilyId(), $taxRate->reqId(), $unit->reqId());
        $invId = $this->createInvoice($user, $client->reqId(), $product->reqId(), $taxRate->reqId(), $unit->reqId(), $invitation, $now);
        if ($invId <= 0) {
            return null;
        }
        $this->finish($invId, $client->reqId(), $product->reqId(), $invitation, $now);
        return $invId;
    }

    private function finish(int $invId, int $clientId, int $productId, HomeCareInvitation $invitation, \DateTimeImmutable $now): void
    {
        $this->productClients->syncFromInvItems($clientId, [$productId]);
        $this->recalculator->recalculate($invId);
        if (HomeCareSignupForm::PAYMENT_HAVE_PAID_CASH === $invitation->getPaymentOption()) {
            $this->recordCashPayment($invId, $now);
        }
    }

    /** The admin who made the invitation, else the lowest-numbered admin; null when there is no admin at all. */
    private function ownerId(int $createdByUserId): ?int
    {
        $admins = array_map('intval', $this->rbac->getUserIdsByRoleName('admin'));
        if ([] === $admins) {
            return null;
        }
        return in_array($createdByUserId, $admins, true) ? $createdByUserId : min($admins);
    }

    private function createInvoice(
        User $user,
        int $clientId,
        int $productId,
        int $taxRateId,
        int $unitId,
        HomeCareInvitation $invitation,
        \DateTimeImmutable $now,
    ): int {
        $body = [
            'client_id' => $clientId,
            'group_id' => (int) $this->settings->getSetting('default_invoice_group'),
            'status_id' => 2,
            // the service is supplied the day it is raised; see HomeCareSignupController::createInvoice()
            'date_tax_point' => $now->format('Y-m-d'),
            'discount_amount' => 0.00,
            'password' => '',
            'terms' => '',
            'note' => '',
        ];
        $invId = 0;
        $this->invService->withTransaction(function () use ($user, $body, $productId, $taxRateId, $unitId, $invitation, &$invId): void {
            $form = new InvForm();
            if (!$this->formHydrator->populateAndValidate($form, $body)) {
                return;
            }
            $saved = $this->invService->saveInv($user, new Inv(), $body, $this->settings, $this->groups);
            if (!$saved->hasIdentity()) {
                return;
            }
            // always sent, deterministically, whatever 'mark_invoices_sent_copy' says
            $saved->setStatusId(2);
            if ('' === ($saved->getNumber() ?? '')) {
                $saved->setNumber((string) $this->groups->generateNumber($body['group_id'], true));
            }
            // the new Inv's amount is made without its link back; see HomeCareSignupController::createInvoice()
            $saved->getInvAmount()->setInv($saved);
            $this->invoices->save($saved);
            $invId = $saved->reqId();

            $item = [
                'tax_rate_id' => $taxRateId,
                'product_id' => $productId,
                'quantity' => 1.00,
                'price' => $invitation->getPrice(),
                'discount_amount' => 0.00,
                'product_unit_id' => $unitId,
            ];
            $service = ServiceType::tryFrom($invitation->getService());
            if (null !== $service) {
                $item['description'] = $service->productName();
            }
            $this->invItemService->addInvItemProduct(
                new InvItem(),
                $item,
                (string) $invId,
                new IiAddProductDeps($this->products, $this->taxRates, $this->itemAmountService, $this->itemAmounts, $this->settings, $this->units),
            );
        });
        return $invId;
    }

    private function recordCashPayment(int $invId, \DateTimeImmutable $now): void
    {
        $cash = $this->paymentMethods->repoPaymentMethodByNameQuery('Cash');
        $total = $this->invoices->repoInvLoadInvAmountquery($invId)?->getInvAmount()?->getTotal();
        if (null === $cash || null === $total || $total <= 0.00) {
            return;
        }
        $this->payments->savePayment(new Payment(), [
            'inv_id' => $invId,
            'payment_method_id' => $cash->reqId(),
            'payment_date' => $now->format('Y-m-d'),
            'amount' => $total,
            'note' => 'HomeCare invitation - paid cash',
        ]);
        $this->recalculator->recalculate($invId);
        $invoice = $this->invoices->repoInvUnLoadedquery($invId);
        if (null !== $invoice) {
            $invoice->setStatusId(4);
            $invoice->setPaymentMethod($cash->reqId());
            $this->invoices->save($invoice);
        }
    }
}
