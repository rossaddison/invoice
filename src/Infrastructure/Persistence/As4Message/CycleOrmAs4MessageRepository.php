<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\As4Message;

use App\Invoice\AppConstants;
use App\Invoice\As4\As4MessageRepositoryInterface;
use App\Invoice\As4\As4MessageState;
use Cycle\Database\DatabaseInterface;
use Cycle\ORM\Select;
use DateTime;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Writer\DataWriterInterface;
use Yiisoft\Data\Reader\Sort;

/**
 * Cycle ORM implementation of As4MessageRepositoryInterface.
 *
 * All state-machine transitions are handled by As4Message methods; this class
 * is responsible only for persistence and the one atomic SQL operation
 * (claimForRetry) that must bypass the ORM to guarantee concurrency safety.
 *
 * @extends Select\Repository<As4Message>
 */
final class CycleOrmAs4MessageRepository extends Select\Repository implements As4MessageRepositoryInterface
{
    /** Seconds a claim lock is held before it expires and another worker may retry. */
    private const int CLAIM_TTL_SECONDS = 600;

    /**
     * @param Select<As4Message> $select
     */
    public function __construct(
        Select $select,
        private readonly DataWriterInterface $entityWriter,
        private readonly DatabaseInterface $database,
    ) {
        parent::__construct($select);
    }

    /**
     * @return As4Message[]
     */
    #[\Override]
    public function findPendingRetries(): array
    {
        /** @var As4Message[] */
        return $this->select()
            ->where('state', As4MessageState::sent->value)
            ->orderBy('last_attempt_at', 'ASC')
            ->fetchAll();
    }

    /**
     * @return As4Message[]
     */
    #[\Override]
    public function findAwaitingReceipts(): array
    {
        /** @var As4Message[] */
        return $this->select()
            ->where('state', As4MessageState::sent->value)
            ->where('first_sent_at', '!=', null)
            ->orderBy('first_sent_at', 'ASC')
            ->fetchAll();
    }

    #[\Override]
    public function findByMessageId(string $messageId): ?As4Message
    {
        /** @var As4Message|null */
        return $this->select()
            ->where('message_id', $messageId)
            ->fetchOne() ?: null;
    }

    /**
     * Same shape as PeppolMessageRepository::mostRecentByStatus() — used by
     * SiteController::peppolStatus() to show a real "AS4 Bilateral" sandbox
     * status derived from actual send history, not a synthetic ping.
     */
    public function mostRecentByState(As4MessageState $state): ?As4Message
    {
        /** @var As4Message|null */
        return $this->select()
            ->where('state', $state->value)
            ->orderBy('id', 'DESC')
            ->fetchOne() ?: null;
    }

    /**
     * Atomically claim this message for retry.
     *
     * Issues a single UPDATE with a compound WHERE that matches only when the
     * row is still unclaimed (locked_at IS NULL) or the previous claim has
     * expired (locked_at older than CLAIM_TTL_SECONDS). Returns true when
     * exactly one row was updated — i.e., this worker won the race.
     *
     * The locked_at column is intentionally managed here via raw SQL rather
     * than through the Cycle ORM entity mapper, so the claim is atomic at the
     * database level and cannot be split across two round-trips.
     */
    #[\Override]
    public function claimForRetry(As4Message $message): bool
    {
        if (!$message->isPersisted()) {
            return false;
        }

        $now      = new DateTime();
        $expiry   = (clone $now)->modify(sprintf('-%d seconds', self::CLAIM_TTL_SECONDS));

        $affected = $this->database->execute(
            <<<SQL
            UPDATE as4_messages
               SET locked_at  = ?,
                   updated_at = ?
             WHERE id         = ?
               AND state      = ?
               AND (locked_at IS NULL OR locked_at < ?)
            SQL,
            [
                $now->format(AppConstants::DATETIME_FORMAT),
                $now->format(AppConstants::DATETIME_FORMAT),
                $message->reqId(),
                As4MessageState::sent->value,
                $expiry->format(AppConstants::DATETIME_FORMAT),
            ],
        );

        return $affected === 1;
    }

    #[\Override]
    public function save(As4Message $message): void
    {
        $this->entityWriter->write([$message]);
    }

    /** @return EntityReader<array-key, array|object> */
    public function findAllMessages(): EntityReader
    {
        return $this->prepareDataReader($this->select());
    }

    /**
     * Same filterCombined(array $queryParams) shape as
     * ProductRepository::filterCombined() and
     * PeppolMessageRepository::filterCombined() — one Select, one andWhere
     * per non-empty query param, straight from $request->getQueryParams().
     * Column names are the embeddables' real DB columns (sender_party_id,
     * receiver_party_id — Cycle flattens As4Routing's embedded properties
     * onto as4_messages directly, no embeddable-name prefix), confirmed
     * against the live schema rather than assumed.
     *
     * @param array<array-key, mixed> $queryParams
     * @return EntityReader<array-key, array|object>
     */
    public function filterCombined(array $queryParams): EntityReader
    {
        $query = $this->select();
        if (!empty($queryParams['state'])) {
            $query = $query->andWhere(['state' => trim((string) $queryParams['state'])]);
        }
        if (!empty($queryParams['message_id'])) {
            $query = $query->andWhere(
                'message_id',
                'like',
                '%' . trim((string) $queryParams['message_id']) . '%'
            );
        }
        if (!empty($queryParams['sender_party_id'])) {
            $query = $query->andWhere(
                'sender_party_id',
                'like',
                '%' . trim((string) $queryParams['sender_party_id']) . '%'
            );
        }
        if (!empty($queryParams['receiver_party_id'])) {
            $query = $query->andWhere(
                'receiver_party_id',
                'like',
                '%' . trim((string) $queryParams['receiver_party_id']) . '%'
            );
        }
        return $this->prepareDataReader($query);
    }

    public function repoFind(int $id): ?As4Message
    {
        /** @var As4Message|null */
        return $this->select()->where(['id' => $id])->fetchOne() ?: null;
    }

    /**
     * @param Select<object> $query
     * @return EntityReader<array-key, array|object>
     */
    private function prepareDataReader(Select $query): EntityReader
    {
        return (new EntityReader($query))->withSort(
            Sort::only(['id'])->withOrder(['id' => 'desc'])
        );
    }
}
