<?php

declare(strict_types=1);

namespace App\Invoice\PaymentInformation\Service;

use App\Infrastructure\Persistence\Payment\Payment;
use App\Invoice\Merchant\MerchantRepository;
use App\Invoice\Payment\PaymentRepository;
use Psr\Log\LoggerInterface as Logger;
use Stripe\Event;
use Yiisoft\Translator\TranslatorInterface as Translator;

/**
 * Appends a "refund recorded" note to the Payment row when Stripe tells us a payment was refunded, for example
 * from the Stripe dashboard. It is deliberately note-only: it never changes the invoice balance, status or
 * stock. A refund is booked by a manually entered credit note, the same rule PaymentRefundController follows
 * for a refund started from this application.
 *
 * Handles `refund.created` (the object is the Refund) and `charge.refunded` (the object is the Charge, whose
 * `refunds` list is only present when the account's API version still includes it). Stripe may deliver an event
 * more than once and may send both events for one refund, so a note is written once per refund id: if the
 * Payment's note already contains the id, nothing is written.
 */
final class StripeRefundNoteService
{
    public const array EVENT_TYPES = ['refund.created', 'charge.refunded'];

    private const string DRIVER = 'Stripe';

    /** Refund statuses that mean money is not coming back to the customer. */
    private const array NOT_REFUNDED_STATUSES = ['failed', 'canceled'];

    public function __construct(
        private readonly MerchantRepository $merchantRepository,
        private readonly PaymentRepository $paymentRepository,
        private readonly Translator $translator,
        private readonly Logger $logger,
    ) {
    }

    public function handles(Event $event): bool
    {
        return in_array($event->type, self::EVENT_TYPES, true);
    }

    /**
     * @return int the number of notes written (0 when nothing was recorded)
     */
    public function record(Event $event): int
    {
        $object = $event->data->object;
        $paymentIntentId = $this->stringOrNull($object->payment_intent ?? null);
        if (null === $paymentIntentId) {
            $this->logger->warning('Stripe refund webhook: no payment intent on the event.', ['event' => $event->id]);
            return 0;
        }

        $written = 0;
        foreach ($this->refundIds($event->type, $object) as $refundId) {
            $written += $this->appendNote($paymentIntentId, $refundId) ? 1 : 0;
        }
        return $written;
    }

    /**
     * @return list<string>
     */
    private function refundIds(string $eventType, \Stripe\StripeObject $object): array
    {
        if ($eventType === 'refund.created') {
            $status = $this->stringOrNull($object->status ?? null) ?? '';
            $id = $this->stringOrNull($object->id ?? null);
            return null === $id || in_array($status, self::NOT_REFUNDED_STATUSES, true) ? [] : [$id];
        }

        // charge.refunded: list the refunds when the payload carries them, otherwise fall back to the charge
        // itself so the dashboard refund is still noted once.
        $data = $object->toArray();
        /** @var array{data?: array<array-key, mixed>}|null $refunds */
        $refunds = $data['refunds'] ?? null;
        $list = $refunds['data'] ?? [];
        $ids = array_values(array_filter(array_map(
            fn (mixed $refund): ?string => is_array($refund) ? $this->stringOrNull($refund['id'] ?? null) : null,
            $list,
        )));
        if ($ids === []) {
            $chargeId = $this->stringOrNull($object->id ?? null);
            if (null !== $chargeId) {
                $ids[] = $chargeId;
            }
        }
        return $ids;
    }

    private function appendNote(string $paymentIntentId, string $refundId): bool
    {
        $payment = $this->paymentFor($paymentIntentId);
        if (null === $payment) {
            return false;
        }
        $existing = $payment->getNote();
        if (str_contains($existing, $refundId)) {
            return false;
        }

        $payment->setNote(
            $existing . "\n" . sprintf($this->translator->translate('refund.recorded'), self::DRIVER, $refundId),
        );
        $this->paymentRepository->save($payment);
        return true;
    }

    /**
     * The payment to note: the latest one of the invoice that the PaymentIntent paid, found through the successful
     * Merchant record. Null, with a warning saying which link was missing, when there is none.
     */
    private function paymentFor(string $paymentIntentId): ?Payment
    {
        $merchant = $this->merchantRepository->repoMerchantLatestSuccessfulByProviderReference(
            $paymentIntentId,
            self::DRIVER,
        );
        if (null === $merchant) {
            $this->logger->warning('Stripe refund webhook: no payment record for this payment intent.', [
                'payment_intent' => $paymentIntentId,
            ]);
            return null;
        }

        $payment = $this->paymentRepository->repoLatestPaymentForInvquery($merchant->reqInvId());
        if (null === $payment) {
            $this->logger->warning('Stripe refund webhook: invoice has no payment row to note.', [
                'inv_id' => $merchant->reqInvId(),
            ]);
        }
        return $payment;
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
