<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

use App\Invoice\Helpers\NumberHelper;
use App\Invoice\Inv\InvService;
use App\Invoice\InvAllowanceCharge\InvAllowanceChargeService;
use App\Invoice\InvAmount\InvAmountService;
use App\Invoice\InvCustom\InvCustomService;
use App\Invoice\InvItem\InvItemService;
use App\Invoice\InvTaxRate\InvTaxRateService;
use App\Invoice\Quote\Trait\QuoteToInvoice as QuoteToInvoiceTrait;
use App\Invoice\QuoteAmount\QuoteAmountRepository;
use App\Invoice\QuoteAmount\QuoteAmountService;
use App\Invoice\QuoteTaxRate\QuoteTaxRateRepository;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use Mockery as m;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Router\FastRoute\UrlGenerator;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * Runs the real, private Quote -> Invoice copy methods of the
 * QuoteToInvoice trait against real repositories. The trait's web methods
 * are not used, so none of the controller plumbing is built.
 */
final class ChainQuoteToInvoiceHarness
{
    use QuoteToInvoiceTrait;

    // Properties the trait's other (unused here) methods read.
    private readonly DataResponseFactoryInterface $factory;

    private readonly InvAllowanceChargeService $inv_allowance_charge_service;

    private readonly InvCustomService $inv_custom_service;

    private readonly InvItemService $inv_item_service;

    private readonly InvService $inv_service;

    private readonly QuoteAmountService $quote_amount_service;

    private readonly NumberHelper $numberHelper;

    private readonly SessionInterface $session;

    private readonly TranslatorInterface $translator;

    private readonly UrlGenerator $url_generator;

    private readonly WebControllerService $webService;

    private readonly SettingRepository $sR;

    private readonly InvTaxRateService $inv_tax_rate_service;

    private readonly InvAmountService $inv_amount_service;

    private readonly FormHydrator $hydrator;

    public function __construct(private readonly ChainWorld $world)
    {
        $this->sR = $world->get(SettingRepository::class);
        $this->factory = TypedMock::of(
            DataResponseFactoryInterface::class,
        );
        $this->inv_service = TypedMock::of(InvService::class);
        $this->session = TypedMock::of(SessionInterface::class);
        $this->translator = TypedMock::of(TranslatorInterface::class);
        $this->url_generator = TypedMock::of(UrlGenerator::class);
        $this->webService = TypedMock::of(WebControllerService::class);
        $this->numberHelper = $world->get(NumberHelper::class);
        $this->inv_item_service = $world->get(InvItemService::class);
        $this->inv_custom_service = $world->get(InvCustomService::class);
        $this->quote_amount_service = $world->get(
            QuoteAmountService::class,
        );
        $this->inv_allowance_charge_service = $world->get(
            InvAllowanceChargeService::class,
        );
        $this->inv_tax_rate_service = $world->get(InvTaxRateService::class);
        $this->inv_amount_service = $world->get(InvAmountService::class);
        $hydrator = m::mock(FormHydrator::class);
        $hydrator->shouldReceive('populateAndValidate')->andReturn(true);
        $this->hydrator = $hydrator;
    }

    /** Copies the quote's document tax rows and header to the invoice. */
    public function copyTaxToInvoice(int $quote_id, int $inv_id): void
    {
        $this->quoteToInvoiceQuoteTaxRates(
            $quote_id,
            $inv_id,
            $this->world->get(QuoteTaxRateRepository::class),
            $this->hydrator,
        );
        $this->quoteToInvoiceQuoteAmount(
            $quote_id,
            $inv_id,
            $this->world->get(QuoteAmountRepository::class),
            $this->hydrator,
        );
    }
}
