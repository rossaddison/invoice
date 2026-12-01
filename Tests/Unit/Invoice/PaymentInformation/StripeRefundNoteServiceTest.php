<?php

declare(strict_types=1);

namespace Tests\Unit\Invoice\PaymentInformation;

use App\Infrastructure\Persistence\Merchant\Merchant;
use App\Infrastructure\Persistence\Payment\Payment;
use App\Invoice\Merchant\MerchantRepository;
use App\Invoice\Payment\PaymentRepository;
use App\Invoice\PaymentInformation\Service\StripeRefundNoteService;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Stripe\Event;
use Yiisoft\Translator\TranslatorInterface;

/**
 * A refund made in the Stripe dashboard must leave exactly one note on the Payment row and nothing else:
 * no balance, status or stock change. MerchantRepository/PaymentRepository are `final`, mockable here only
 * because Tests/bootstrap.php enables DG\BypassFinals.
 */
#[AllowMockObjectsWithoutExpectations]
final class StripeRefundNoteServiceTest extends TestCase
{
    private const string NOTE_FORMAT = 'Refunded via %s. Provider reference: %s';

    /** @param array<string, mixed> $object */
    private function event(string $type, array $object): Event
    {
        return Event::constructFrom([
            'id' => 'evt_1',
            'type' => $type,
            'data' => ['object' => $object],
        ]);
    }

    private function translator(): TranslatorInterface
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('translate')->willReturn(self::NOTE_FORMAT);

        return $translator;
    }

    private function merchantFor(int $invId): Merchant
    {
        $merchant = $this->createStub(Merchant::class);
        $merchant->method('reqInvId')->willReturn($invId);

        return $merchant;
    }

    private function service(
        ?Merchant $merchant,
        ?Payment $payment,
        ?PaymentRepository $paymentRepository = null,
    ): StripeRefundNoteService {
        $merchantRepository = $this->createStub(MerchantRepository::class);
        $merchantRepository->method('repoMerchantLatestSuccessfulByProviderReference')->willReturn($merchant);

        if (null === $paymentRepository) {
            $paymentRepository = $this->createStub(PaymentRepository::class);
            $paymentRepository->method('repoLatestPaymentForInvquery')->willReturn($payment);
        }

        return new StripeRefundNoteService(
            $merchantRepository,
            $paymentRepository,
            $this->translator(),
            new NullLogger(),
        );
    }

    public function testHandlesOnlyRefundEventTypes(): void
    {
        $service = $this->service(null, null);

        self::assertTrue($service->handles($this->event('refund.created', [])));
        self::assertTrue($service->handles($this->event('charge.refunded', [])));
        self::assertFalse($service->handles($this->event('payment_intent.succeeded', [])));
        self::assertFalse($service->handles($this->event('refund.failed', [])));
    }

    public function testRefundCreatedAppendsOneNoteWithTheRefundId(): void
    {
        $payment = new Payment(id: 7, inv_id: 190, note: 'Paid by Stripe');
        $paymentRepository = $this->createMock(PaymentRepository::class);
        $paymentRepository->expects(self::once())->method('repoLatestPaymentForInvquery')->with(190)->willReturn($payment);
        $paymentRepository->expects(self::once())->method('save')->with($payment);
        $service = $this->service($this->merchantFor(190), null, $paymentRepository);

        $written = $service->record($this->event('refund.created', [
            'id' => 're_1',
            'payment_intent' => 'pi_1',
            'status' => 'succeeded',
        ]));

        self::assertSame(1, $written);
        self::assertSame("Paid by Stripe\nRefunded via Stripe. Provider reference: re_1", $payment->getNote());
    }

    public function testTheSameRefundIsNotNotedTwice(): void
    {
        $payment = new Payment(id: 7, inv_id: 190, note: "Paid by Stripe\nRefunded via Stripe. Provider reference: re_1");
        $paymentRepository = $this->createMock(PaymentRepository::class);
        $paymentRepository->method('repoLatestPaymentForInvquery')->willReturn($payment);
        $paymentRepository->expects(self::never())->method('save');
        $service = $this->service($this->merchantFor(190), null, $paymentRepository);

        $written = $service->record($this->event('refund.created', [
            'id' => 're_1',
            'payment_intent' => 'pi_1',
            'status' => 'succeeded',
        ]));

        self::assertSame(0, $written);
    }

    public function testChargeRefundedNotesEachRefundInTheList(): void
    {
        $payment = new Payment(id: 7, inv_id: 190, note: '');
        $paymentRepository = $this->createMock(PaymentRepository::class);
        $paymentRepository->method('repoLatestPaymentForInvquery')->willReturn($payment);
        $paymentRepository->expects(self::exactly(2))->method('save');
        $service = $this->service($this->merchantFor(190), null, $paymentRepository);

        $written = $service->record($this->event('charge.refunded', [
            'id' => 'ch_1',
            'payment_intent' => 'pi_1',
            'refunds' => ['data' => [['id' => 're_1'], ['id' => 're_2']]],
        ]));

        self::assertSame(2, $written);
        self::assertStringContainsString('re_1', $payment->getNote());
        self::assertStringContainsString('re_2', $payment->getNote());
    }

    public function testChargeRefundedWithoutARefundListFallsBackToTheChargeId(): void
    {
        $payment = new Payment(id: 7, inv_id: 190, note: '');
        $service = $this->service($this->merchantFor(190), $payment);

        $written = $service->record($this->event('charge.refunded', [
            'id' => 'ch_1',
            'payment_intent' => 'pi_1',
        ]));

        self::assertSame(1, $written);
        self::assertStringContainsString('ch_1', $payment->getNote());
    }

    public function testAFailedRefundLeavesNoNote(): void
    {
        $payment = new Payment(id: 7, inv_id: 190, note: '');
        $service = $this->service($this->merchantFor(190), $payment);

        $written = $service->record($this->event('refund.created', [
            'id' => 're_1',
            'payment_intent' => 'pi_1',
            'status' => 'failed',
        ]));

        self::assertSame(0, $written);
        self::assertSame('', $payment->getNote());
    }

    public function testNothingIsWrittenWhenThePaymentIntentIsUnknown(): void
    {
        $paymentRepository = $this->createMock(PaymentRepository::class);
        $paymentRepository->expects(self::never())->method('save');
        $service = $this->service(null, null, $paymentRepository);

        $written = $service->record($this->event('refund.created', [
            'id' => 're_1',
            'payment_intent' => 'pi_unknown',
            'status' => 'succeeded',
        ]));

        self::assertSame(0, $written);
    }

    public function testNothingIsWrittenWhenTheEventHasNoPaymentIntent(): void
    {
        $paymentRepository = $this->createMock(PaymentRepository::class);
        $paymentRepository->expects(self::never())->method('save');
        $service = $this->service($this->merchantFor(190), new Payment(), $paymentRepository);

        $written = $service->record($this->event('refund.created', ['id' => 're_1', 'status' => 'succeeded']));

        self::assertSame(0, $written);
    }

    public function testNothingIsWrittenWhenTheInvoiceHasNoPaymentRow(): void
    {
        $paymentRepository = $this->createMock(PaymentRepository::class);
        $paymentRepository->method('repoLatestPaymentForInvquery')->willReturn(null);
        $paymentRepository->expects(self::never())->method('save');
        $service = $this->service($this->merchantFor(190), null, $paymentRepository);

        $written = $service->record($this->event('refund.created', [
            'id' => 're_1',
            'payment_intent' => 'pi_1',
            'status' => 'succeeded',
        ]));

        self::assertSame(0, $written);
    }
}
