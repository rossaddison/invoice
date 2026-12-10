<?php

declare(strict_types=1);

namespace App\Invoice\Merchant;

use App\Infrastructure\Persistence\Merchant\Merchant;
use App\Invoice\Inv\InvRepository as IR;

final readonly class MerchantService
{
    public function __construct(
        private MerchantRepository $repository,
        private IR $iR,
    ) {
    }

    /**
     * @param Merchant $model
     * @param array $array
     */
    public function saveMerchant(
        Merchant $model,
        array $array
    ): void {
        $this->persist($model, $array);
        isset($array['inv_id']) ?
            $model->setInvId((int) $array['inv_id']) : '';
        $model->setSuccessful((bool) $array['successful']);

        $datetime = new \DateTime();
        /** @var string $date */
        $date = $array['date'] ?? '';
        $parsedDate = $datetime::createFromFormat('Y-m-d', $date);
        if ($parsedDate !== false) {
            $model->setDate($parsedDate);
        }

        isset($array['driver']) ?
            $model->setDriver((string) $array['driver']) : '';
        isset($array['response']) ?
            $model->setResponse((string) $array['response']) : '';
        isset($array['reference']) ?
            $model->setReference(
                (string) $array['reference']
            ) : '';
        $this->repository->save($model);
    }

    private function persist(
        Merchant $model,
        array $array
    ): void {
        $inv = 'inv_id';
        if (isset($array[$inv])) {
            $invEntity = $this->iR->repoInvUnLoadedquery((int) $array[$inv]);
            if ($invEntity) {
                $model->setInv($invEntity);
            }
        }
    }

    /**
     * @param Merchant $model
     * @param array $array
     */
    public function saveMerchantViaPaymentHandler(
        Merchant $model,
        array $array
    ): void {
        $this->persist($model, $array);
        $model->setInvId((int) $array['inv_id']);
        /** @var bool $merchantResponseSuccessful */
        $merchantResponseSuccessful = $array['merchant_response_successful'];
        $model->setSuccessful(
            $merchantResponseSuccessful
        );
        /** @var \DateTime $merchantResponseDate */
        $merchantResponseDate = $array['merchant_response_date'];
        $model->setDate($merchantResponseDate);
        /** @var string $merchantResponseDriver */
        $merchantResponseDriver = $array['merchant_response_driver'];
        $model->setDriver($merchantResponseDriver);
        // Payment success message
        /** @var string $merchantResponse */
        $merchantResponse = $array['merchant_response'];
        $model->setResponse($merchantResponse);
        /** @var string $merchantResponseReference */
        $merchantResponseReference = $array['merchant_response_reference'];
        $model->setReference(
            $merchantResponseReference
        );
        /** @var string|null $merchantResponseProviderReference */
        $merchantResponseProviderReference = $array['merchant_response_provider_reference'] ?? null;
        $model->setProviderReference(
            $merchantResponseProviderReference
        );
        $this->repository->save($model);
    }

    /**
     * @param Merchant $model
     */
    public function deleteMerchant(Merchant $model): void
    {
        $this->repository->delete($model);
    }
}
