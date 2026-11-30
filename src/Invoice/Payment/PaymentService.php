<?php

declare(strict_types=1);

namespace App\Invoice\Payment;

use App\Infrastructure\Persistence\Payment\Payment;
use App\Invoice\Inv\InvRepository as IR;
use App\Invoice\PaymentMethod\PaymentMethodRepository as PMR;

final readonly class PaymentService
{
    public function __construct(
        private PaymentRepository $repository,
        private IR $iR,
        private PMR $pmR,
    ) {
    }

    /**
     * @param Payment $model
     * @param array $array
     */
    public function savePayment(
        Payment $model,
        array $array
    ): void {
        $this->persist($model, $array);
        isset($array['payment_method_id']) ?
            $model->setPaymentMethodId(
                (int) $array['payment_method_id']
            ) : '';

        $datetime = new \DateTime();
        /** @var string $payment_date */
        $payment_date = $array['payment_date'] ?? '';
        $parsed = $datetime::createFromFormat('Y-m-d', $payment_date);
        $model->setPaymentDate($parsed !== false ? $parsed : null);

        isset($array['amount']) ?
            $model->setAmount((float) $array['amount']) : '';
        isset($array['note']) ?
            $model->setNote((string) $array['note']) : $payment_date;
        isset($array['inv_id']) ?
            $model->setInvId((int) $array['inv_id']) : '';
        $this->repository->save($model);
    }

    private function persist(
        Payment $model,
        array $ray
    ): void {
        $inv = 'inv_id';
        if (isset($ray[$inv])) {
            $invEntity = $this->iR->repoInvUnLoadedquery(
                (int) $ray[$inv]
            );
            if ($invEntity) {
                $model->setInv($invEntity);
            }
        }
        $payment_method = 'payment_method_id';
        if (isset($ray[$payment_method])) {
            $pmEntity = $this->pmR->repoPaymentMethodquery((int) $ray[$payment_method]);
            if ($pmEntity) {
                $model->setPaymentMethod($pmEntity);
            }
        }
    }

    /**
     * @param Payment $model
     * @param array $array
     */
    public function addPaymentViaPaymentHandler(
        Payment $model,
        array $array
    ): void {
        $this->persist($model, $array);
        $model->setPaymentMethodId(
            (int) $array['payment_method_id']
        );
        /** @var \DateTime $paymentDate */
        $paymentDate = $array['payment_date'];
        $model->setPaymentDate($paymentDate);
        /** @var float $amount */
        $amount = $array['amount'];
        $model->setAmount($amount);
        /** @var string $note */
        $note = $array['note'];
        $model->setNote($note);
        $model->setInvId((int) $array['inv_id']);
        $this->repository->save($model);
    }

    /**
     * @param Payment $model
     */
    public function deletePayment(Payment $model): void
    {
        $this->repository->delete($model);
    }
}
