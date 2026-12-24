<?php

declare(strict_types=1);

namespace App\Invoice\Quote;

// Entities
use App\Infrastructure\Persistence\{
    Quote\Quote, User\User
};
// Repositories
use App\Invoice\Client\ClientRepository as CR;
use App\Invoice\Group\GroupRepository as GR;
use App\Invoice\Setting\SettingRepository as SR;
use App\Invoice\Setting\VatModeGuard;
use App\User\UserRepository as UR;
// Services
use App\Invoice\Quote\QuoteDeletionService as QDS;
// Ancillary
use Yiisoft\Security\Random;

final readonly class QuoteService
{
    public function __construct(
        private QuoteRepository $repository,
        private CR $cR,
        private GR $gR,
        private UR $uR,
        private QDS $deletionService,
        private VatModeGuard $vatModeGuard,
    ) {
    }

    /**
     * @param array $array
     * @param Quote $model
     * @return void
     */
    private function persist(array $array, Quote $model): void
    {
        if (isset($array['client_id'])) {
            $client = $this->cR->repoClientquery((int) $array['client_id']);
            $model->setClient($client);
        }
        if (isset($array['group_id'])) {
            $group = $this->gR->repoGroupquery(
                (int) $array['group_id']
            );
            if ($group) {
                $model->setGroup($group);
            }
        }
        if (isset($array['user_id'])) {
            $user = $this->uR->findById(
                (int) $array['user_id']
            );
            $model->setUser($user);
        }
    }

    /**
     * @param User $user
     * @param Quote $model
     * @param array $array
     * @param SR $s
     * @param GR $gR
     * @return Quote
     */
    public function saveQuote(
        User $user,
        Quote $model,
        array $array,
        SR $s,
        GR $gR
    ): Quote {
        $isNew = !$model->hasIdentity();
        if ($isNew) {
            $this->vatModeGuard->assertNewDocumentAllowed();
        }
        $previousClientId = $model->hasIdentity() ? $model->getClientId() : null;
        $this->persist($array, $model);

        $this->numberADraft($model, $array, $gR);
        $datetime_created = new \DateTimeImmutable();
        /** @var string $date_created */
        $date_created = $array['date_created'] ?? '';
        $model->setDateCreated(
            $datetime_created::createFromFormat(
                'Y-m-d',
                $date_created
            ) ?: new \DateTimeImmutable('1901/01/01')
        );

        $this->applyFields($model, $array);
        if (!$model->hasIdentity()) {
            $this->initNewQuote($model, $array, $s, $gR, $user);
        } elseif ($this->clientChanged($previousClientId, $array) && !isset($array['user_id'])) {
            $this->giveToUser($model, $user);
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
     * Give a legitimate quote number to a quote that currently:
     * 1. Exists
     * 2. Has no quote number
     * 3. Has a status of 'draft'
     *
     * @param array $array
     */
    private function numberADraft(Quote $model, array $array, GR $gR): void
    {
        if ($model->hasIdentity()
            && 0 === strlen($model->getNumber() ?? '')
            && 1 === (int) ($array['status_id'] ?? 0)) { // LooseEqualityComparison
            $model->setNumber((string) $gR->generateNumber((int) $array['group_id'], true));
        }
    }

    /**
     * The fields that are given in the array, and only those.
     *
     * @param array $array
     */
    private function applyFields(Quote $model, array $array): void
    {
        isset($array['inv_id']) ?
            $model->setInvId((int) $array['inv_id']) : '';
        isset($array['so_id']) ?
            $model->setSoId((int) $array['so_id']) : '';
        isset($array['client_id']) ?
            $model->setClientId((int) $array['client_id']) : 0;
        isset($array['group_id']) ?
            $model->setGroupId((int) $array['group_id']) : 0;
        isset($array['status_id']) ?
            $model->setStatusId((int) $array['status_id']) : '';
        isset($array['delivery_location_id']) ?
            $model->setDeliveryLocationId(
                (int) $array['delivery_location_id']
            ) : '';
        isset($array['discount_amount']) ?
            $model->setDiscountAmount(
                (float) $array['discount_amount']
            ) : '';
        isset($array['url_key']) ?
            $model->setUrlKey((string) $array['url_key']) : '';
        isset($array['password']) ?
            $model->setPassword((string) $array['password']) : '';
        isset($array['notes']) ?
            $model->setNotes((string) $array['notes']) : '';
    }

    /**
     * Whether the array moves an existing quote to a different client (or gives one that had none its client). A
     * quote belongs to the user assigned to its client (the guest menu, the emailed link and the guest checks go by
     * that owner), so a quote moved to another client has to move to that client's user, and one left on its client
     * keeps its owner.
     *
     * @param array $array
     */
    private function clientChanged(?int $previousClientId, array $array): bool
    {
        return isset($array['client_id']) && (int) $array['client_id'] !== $previousClientId;
    }

    private function giveToUser(Quote $model, User $user): void
    {
        $model->setUser($user);
        $model->setUserId($user->reqId());
    }

    private function initNewQuote(
        Quote $model,
        array $array,
        SR $s,
        GR $gR,
        User $user
    ): void {
        $model->setInvId(0);
        $model->setSoId(0);
        // if draft quotes must get quote numbers
        $model->setNumber(
            $s->getSetting('generate_quote_number_for_draft') === '1'
                ? (string) $gR->generateNumber((int) $array['group_id'], true)
                : ''
        );
        $model->setStatusId(1);
        $model->setUser($user);
        $model->setUserId($user->reqId());
        $model->setUrlKey(Random::string(32));
        $model->setDateCreated(new \DateTimeImmutable('now'));
        $model->setDateExpires($s);
        $model->setDiscountAmount(0.00);
    }

    public function deleteQuote(Quote $quote): void
    {
        $this->deletionService->delete($quote);
        $this->repository->delete($quote);
    }
}
