<?php

declare(strict_types=1);

namespace App\Invoice\SalesOrder;

// Entities
use App\Infrastructure\Persistence\User\User;
use App\Infrastructure\Persistence\SalesOrderCustom\SalesOrderCustom;
use App\Infrastructure\Persistence\SalesOrder\SalesOrder;
use App\Infrastructure\Persistence\SalesOrderItem\SalesOrderItem;
use App\Infrastructure\Persistence\SalesOrderTaxRate\SalesOrderTaxRate;
// Repositories
use App\Invoice\Client\ClientRepository;
use App\Invoice\Group\GroupRepository;
use App\Invoice\Quote\QuoteRepository;
use App\Invoice\SalesOrderAmount\SalesOrderAmountRepository as SoAR;
use App\Invoice\SalesOrderCustom\SalesOrderCustomRepository as SoCR;
use App\Invoice\SalesOrderItem\SalesOrderItemRepository as SoIR;
use App\Invoice\SalesOrderTaxRate\SalesOrderTaxRateRepository as SoTRR;
use App\Invoice\Setting\VatModeGuard;
use App\User\UserRepository;
// Services
use App\Invoice\SalesOrderAmount\SalesOrderAmountService as SoAS;
use App\Invoice\SalesOrderCustom\SalesOrderCustomService as SoCS;
use App\Invoice\SalesOrderItem\SalesOrderItemService as SoIS;
use App\Invoice\SalesOrderTaxRate\SalesOrderTaxRateService as SoTRS;
// Ancillary
use Yiisoft\Security\Random;

final readonly class SalesOrderService
{
    public function __construct(
        private SalesOrderRepository $repository,
        private ClientRepository $clientRepository,
        private GroupRepository $groupRepository,
        private UserRepository $userRepository,
        private QuoteRepository $quoteRepository,
        private VatModeGuard $vatModeGuard,
    ) {
    }

    private function persist(
        SalesOrder $model,
        array $array
    ): void {
        $client = $this->clientRepository->repoClientquery((int) $array['client_id']);
        $model->setClient($client);
        $model->setClientId($client->reqId());
        $group = $this->groupRepository->repoGroupquery(
            (int) $array['group_id']
        );
        if ($group) {
            $model->setGroup($group);
            $model->setGroupId($group->reqId());
        }
        if (isset($array['user_id'])) {
            $user = $this->userRepository->findById(
                (int) $array['user_id']
            );
            $model->setUser($user);
            $model->setUserId($user->reqId());
        }
        if (isset($array['quote_id'])) {
            $quote = $this->quoteRepository->repoQuoteUnLoadedquery((int) $array['quote_id']);
            if ($quote) {
                $model->setQuote($quote);
                $model->setQuoteId($quote->reqId());
            }
        }
    }

    /**
     * @param User $user
     * @param SalesOrder $model
     * @param array $array
     * @return SalesOrder
     */
    public function addSo(
        User $user,
        SalesOrder $model,
        array $array
    ): SalesOrder {
        $isNew = !$model->hasIdentity();
        if ($isNew) {
            $this->vatModeGuard->assertNewDocumentAllowed();
        }
        $array['user_id'] = $user->reqId();
        $this->persist($model, $array);
        // Not every SalesOrder BelongsTo an Invoice. They can be rejected.
        isset($array['inv_id'])
            ? $model->setInvId((int) ($array['inv_id'] ?? null))
            : '';
        isset($array['client_po_number'])
            ? $model->setClientPoNumber(
                (string) $array['client_po_number']
            )
            : '';
        isset($array['client_po_person'])
            ? $model->setClientPoPerson(
                (string) $array['client_po_person']
            )
            : '';
        isset($array['status_id'])
            ? $model->setStatusId((int) $array['status_id'])
            : '';
        isset($array['discount_amount'])
            ? $model->setDiscountAmount(
                (float) $array['discount_amount']
            )
            : '';
        isset($array['url_key'])
            ? $model->setUrlKey((string) $array['url_key'])
            : Random::string(32);
        isset($array['password'])
            ? $model->setPassword((string) $array['password'])
            : '';
        isset($array['notes'])
            ? $model->setNotes((string) $array['notes'])
            : '';
        isset($array['payment_term'])
            ? $model->setPaymentTerm((string) $array['payment_term'])
            : '';
        $model->setNumber((string) $array['number']);
        if (!$model->hasIdentity()) {
            $model->setStatusId(1);
            $model->setDateCreated(new \DateTimeImmutable('now'));
        }
        // Recorded before the save: if the save fails the database is only
        // over-protected, whereas a saved document with no marker would let
        // a non-VAT one in later.
        if ($isNew) {
            $this->vatModeGuard->recordNewDocument();
        }
        $this->repository->save($model);
        return $model;
    }

    /**
     * @param SalesOrder $model
     * @param array $array
     * @return SalesOrder
     * @psalm-suppress PossiblyUnusedReturnValue
     */
    public function saveSo(
        SalesOrder $model,
        array $array
    ): SalesOrder {
        $isNew = !$model->hasIdentity();
        if ($isNew) {
            $this->vatModeGuard->assertNewDocumentAllowed();
        }
        $this->persist($model, $array);
        // A body without inv_id (a customer's save of an order with no invoice) leaves the link as it is
        if (isset($array['inv_id'])) {
            $model->setInvId((int) $array['inv_id']);
        }
        isset($array['client_po_number'])
            ? $model->setClientPoNumber(
                (string) $array['client_po_number']
            )
            : '';
        isset($array['client_po_person'])
            ? $model->setClientPoPerson(
                (string) $array['client_po_person']
            )
            : '';
        isset($array['status_id'])
            ? $model->setStatusId((int) $array['status_id'])
            : '';
        isset($array['discount_amount'])
            ? $model->setDiscountAmount(
                (float) $array['discount_amount']
            )
            : '';
        isset($array['url_key'])
            ? $model->setUrlKey((string) $array['url_key'])
            : '';
        isset($array['password'])
            ? $model->setPassword((string) $array['password'])
            : '';
        isset($array['notes'])
            ? $model->setNotes((string) $array['notes'])
            : '';
        isset($array['payment_term'])
            ? $model->setPaymentTerm((string) $array['payment_term'])
            : '';

        // Handle date_created like InvService does
        if (isset($array['date_created'])) {
            /** @var string $date_created */
            $date_created = $array['date_created'];
            $datetime = \DateTimeImmutable::createFromFormat(
                'Y-m-d',
                $date_created
            );
            if ($datetime !== false) {
                $model->setDateCreated($datetime);
            }
        }

        // Recorded before the save: if the save fails the database is only
        // over-protected, whereas a saved document with no marker would let
        // a non-VAT one in later.
        if ($isNew) {
            $this->vatModeGuard->recordNewDocument();
        }
        $this->repository->save($model);
        return $model;
    }

    public function deleteSo(
        SalesOrder $model,
        SoDeleteSubEntityDeps $subDeps,
        SoDeleteFinancialDeps $financialDeps,
    ): void {
        $socR = $subDeps->socR;
        $socS = $subDeps->socS;
        $soiR = $subDeps->soiR;
        $soiS = $subDeps->soiS;
        $sotrR = $financialDeps->sotrR;
        $sotrS = $financialDeps->sotrS;
        $soaR = $financialDeps->soaR;
        $soaS = $financialDeps->soaS;
        $so_id = $model->hasIdentity() ? $model->reqId() : null;
        // SalesOrders with no items: If there are no items
        // there will be no amount record so check if there is an
        // amount otherwise null error will occur.
        if (null !== $so_id) {
            $count = $soaR->repoSalesOrderAmountCount($so_id);
            if ($count > 0) {
                $so_amount = $soaR->repoSalesOrderquery($so_id);
                if ($so_amount) {
                    $soaS->deleteSalesOrderAmount($so_amount);
                }
            }

            /** @var SalesOrderItem $item */
            foreach ($soiR->repoSalesOrderItemIdquery($so_id) as $item
            ) {
                $soiS->deleteSalesOrderItem($item);
            }

            /** @var SalesOrderTaxRate $so_tax_rate */
            foreach ($sotrR->repoSalesOrderquery($so_id) as $so_tax_rate
            ) {
                $sotrS->deleteSalesOrderTaxRate($so_tax_rate);
            }

            /** @var SalesOrderCustom $so_custom */
            foreach ($socR->repoFields($so_id) as $so_custom) {
                $socS->deleteSalesOrderCustom($so_custom);
            }
            $this->repository->delete($model);
        }
    }
}
