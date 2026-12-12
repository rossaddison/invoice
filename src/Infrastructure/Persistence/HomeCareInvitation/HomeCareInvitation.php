<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\HomeCareInvitation;

use App\Infrastructure\Persistence\Trait\RequireId;
use App\Invoice\HomeCareInvitation\HomeCareInvitationRepository;
use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use Cycle\Annotated\Annotation\Table\Index;

/**
 * An invitation for one customer to start the HomeCare service at one house. Staff, or a field worker at the customer's
 * door, pick an existing Dwelling and enter the customer's WhatsApp number; the customer then confirms with one tap on
 * the link they are sent, or in person on the worker's phone. Nothing is created for the customer until they confirm.
 *
 * The link carries a random token; only its SHA-256 hash is stored, so a copy of the table cannot be used to confirm.
 */
#[Entity(repository: HomeCareInvitationRepository::class)]
#[Index(columns: ['token_hash'], unique: true)]
#[Index(columns: ['dwelling_id'])]
class HomeCareInvitation
{
    use RequireId;

    public const string CONFIRMED_BY_SELF = 'self';
    public const string CONFIRMED_IN_PERSON = 'in_person';

    #[Column(type: 'primary')]
    private ?int $id = null;

    #[Column(type: 'datetime', nullable: false)]
    private \DateTimeImmutable $date_created;

    #[Column(type: 'datetime', nullable: true)]
    private ?\DateTimeImmutable $date_confirmed = null;

    #[Column(type: 'datetime', nullable: true)]
    private ?\DateTimeImmutable $date_cancelled = null;

    // CONFIRMED_BY_SELF or CONFIRMED_IN_PERSON once confirmed
    #[Column(type: 'string(12)', nullable: true)]
    private ?string $confirmed_by = null;

    // the user who tapped "confirm" on their own phone for the customer, when it was done in person
    #[Column(type: 'integer(11)', nullable: true)]
    private ?int $confirmed_in_person_user_id = null;

    // when the link was last handed to WhatsApp (accepted by Meta, not necessarily read)
    #[Column(type: 'datetime', nullable: true)]
    private ?\DateTimeImmutable $date_whatsapp_sent = null;

    // when the link was last sent as a text message (accepted by the SMS provider, not necessarily delivered)
    #[Column(type: 'datetime', nullable: true)]
    private ?\DateTimeImmutable $date_sms_sent = null;

    // the customer's own answer, given when confirming: may copies of their invoices go to the relative on this
    // invitation? Never true unless there is a relative's mobile, and false until the customer says yes.
    #[Column(type: 'boolean', nullable: false, default: false)]
    private bool $share_with_relative = false;

    // the first invoice raised when the invitation was confirmed; null until then, or when it could not be made
    #[Column(type: 'integer(11)', nullable: true)]
    private ?int $inv_id = null;

    // when the first invoice's link was last handed to WhatsApp for the customer, and for their relative
    #[Column(type: 'datetime', nullable: true)]
    private ?\DateTimeImmutable $date_invoice_sent = null;

    #[Column(type: 'datetime', nullable: true)]
    private ?\DateTimeImmutable $date_relative_copy_sent = null;

    // the client made or joined when the invitation was confirmed
    #[Column(type: 'integer(11)', nullable: true)]
    private ?int $client_id = null;

    public function __construct(
        #[Column(type: 'integer(11)', nullable: false)]
        private int $dwelling_id = 0,
        #[Column(type: 'string(64)', nullable: false)]
        private string $token_hash = '',
        #[Column(type: 'string(151)', nullable: false)]
        private string $client_name = '',
        #[Column(type: 'string(151)', nullable: false)]
        private string $client_surname = '',
        // international form, digits only after the plus sign, e.g. +441632960123
        #[Column(type: 'string(20)', nullable: false)]
        private string $mobile = '',
        #[Column(type: 'string(151)', nullable: false, default: '')]
        private string $relative_name = '',
        #[Column(type: 'string(20)', nullable: false, default: '')]
        private string $relative_mobile = '',
        #[Column(type: 'decimal(20,2)', nullable: false, default: 0)]
        private float $price = 0.00,
        #[Column(type: 'string(20)', nullable: false, default: '')]
        private string $payment_option = '',
        #[Column(type: 'string(30)', nullable: false, default: '')]
        private string $service = '',
        // the user who made the invitation
        #[Column(type: 'integer(11)', nullable: false, default: 0)]
        private int $created_by_user_id = 0,
        #[Column(type: 'datetime', nullable: false)]
        private ?\DateTimeImmutable $date_expires = null,
    ) {
        $this->date_created = new \DateTimeImmutable();
        $this->date_expires ??= $this->date_created->modify('+14 days');
    }

    public function reqId(): int
    {
        return $this->requireId($this->id, 'HomeCareInvitation');
    }

    public function hasIdentity(): bool
    {
        return $this->id !== null;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getDwellingId(): int
    {
        return $this->dwelling_id;
    }

    public function getTokenHash(): string
    {
        return $this->token_hash;
    }

    public function getClientName(): string
    {
        return $this->client_name;
    }

    public function getClientSurname(): string
    {
        return $this->client_surname;
    }

    public function getMobile(): string
    {
        return $this->mobile;
    }

    public function getRelativeName(): string
    {
        return $this->relative_name;
    }

    public function getRelativeMobile(): string
    {
        return $this->relative_mobile;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function getPaymentOption(): string
    {
        return $this->payment_option;
    }

    public function getService(): string
    {
        return $this->service;
    }

    public function getCreatedByUserId(): int
    {
        return $this->created_by_user_id;
    }

    public function getDateCreated(): \DateTimeImmutable
    {
        return $this->date_created;
    }

    public function getDateExpires(): \DateTimeImmutable
    {
        return $this->date_expires ?? $this->date_created->modify('+14 days');
    }

    public function getDateConfirmed(): ?\DateTimeImmutable
    {
        return $this->date_confirmed;
    }

    public function getDateCancelled(): ?\DateTimeImmutable
    {
        return $this->date_cancelled;
    }

    public function getConfirmedBy(): ?string
    {
        return $this->confirmed_by;
    }

    public function getConfirmedInPersonUserId(): ?int
    {
        return $this->confirmed_in_person_user_id;
    }

    public function getDateWhatsAppSent(): ?\DateTimeImmutable
    {
        return $this->date_whatsapp_sent;
    }

    public function getDateSmsSent(): ?\DateTimeImmutable
    {
        return $this->date_sms_sent;
    }

    public function hasRelative(): bool
    {
        return '' !== $this->relative_mobile;
    }

    /** The relative may be sent copies: they exist and the customer said yes when confirming. */
    public function sharesWithRelative(): bool
    {
        return $this->share_with_relative && $this->hasRelative();
    }

    public function getInvId(): ?int
    {
        return $this->inv_id;
    }

    public function markInvoiceRaised(int $invId): void
    {
        $this->inv_id = $invId;
    }

    public function getDateInvoiceSent(): ?\DateTimeImmutable
    {
        return $this->date_invoice_sent;
    }

    public function getDateRelativeCopySent(): ?\DateTimeImmutable
    {
        return $this->date_relative_copy_sent;
    }

    public function markInvoiceSent(\DateTimeImmutable $now): void
    {
        $this->date_invoice_sent = $now;
    }

    public function markRelativeCopySent(\DateTimeImmutable $now): void
    {
        $this->date_relative_copy_sent = $now;
    }

    public function getClientId(): ?int
    {
        return $this->client_id;
    }

    public function isConfirmed(): bool
    {
        return null !== $this->date_confirmed;
    }

    public function isCancelled(): bool
    {
        return null !== $this->date_cancelled;
    }

    public function isExpired(\DateTimeImmutable $now): bool
    {
        return $this->getDateExpires() < $now;
    }

    /** Still waiting for the customer: not confirmed, not cancelled and not past its expiry. */
    public function isOpen(\DateTimeImmutable $now): bool
    {
        return !$this->isConfirmed() && !$this->isCancelled() && !$this->isExpired($now);
    }

    /**
     * @param string $by self::CONFIRMED_BY_SELF or self::CONFIRMED_IN_PERSON
     * @param int|null $workerUserId the signed-in user whose phone it was, for an in-person confirmation
     */
    public function confirm(
        string $by,
        \DateTimeImmutable $now,
        int $clientId,
        ?int $workerUserId = null,
        bool $shareWithRelative = false,
    ): void {
        $this->share_with_relative = $shareWithRelative && $this->hasRelative();
        $this->date_confirmed = $now;
        $this->confirmed_by = $by;
        $this->client_id = $clientId;
        $this->confirmed_in_person_user_id = self::CONFIRMED_IN_PERSON === $by ? $workerUserId : null;
    }

    public function markWhatsAppSent(\DateTimeImmutable $now): void
    {
        $this->date_whatsapp_sent = $now;
    }

    public function markSmsSent(\DateTimeImmutable $now): void
    {
        $this->date_sms_sent = $now;
    }

    public function cancel(\DateTimeImmutable $now): void
    {
        $this->date_cancelled = $now;
    }

    /** A fresh link: the old one stops working and the invitation is open again for the same period. */
    public function renew(string $tokenHash, \DateTimeImmutable $now): void
    {
        $this->token_hash = $tokenHash;
        $this->date_expires = $now->modify('+14 days');
        $this->date_cancelled = null;
        $this->date_whatsapp_sent = null;
        $this->date_sms_sent = null;
    }
}
