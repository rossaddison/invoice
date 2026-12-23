<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

use App\Infrastructure\Persistence\Quote\Quote;
use App\Infrastructure\Persistence\User\User;
use App\Invoice\BaseController;
use App\Invoice\Quote\QuoteConvertCoreDeps;
use App\Invoice\Quote\QuoteConvertItemDeps;
use App\Invoice\Quote\QuoteToSoTransferDeps;
use App\Invoice\Quote\Trait\QuoteToSo as QuoteToSoTrait;
use App\Invoice\SalesOrderAllowanceCharge\SalesOrderAllowanceChargeService as SoAcService;
use App\Invoice\SalesOrderItem\SalesOrderItemService as SoItemService;
use App\Invoice\SalesOrder\SalesOrderService;
use App\Invoice\SalesOrderCustom\SalesOrderCustomService;
use App\Invoice\SalesOrderTaxRate\SalesOrderTaxRateService;
use App\Invoice\SalesOrderItemAmount\SalesOrderItemAmountRepository as SoItemAmountRepository;
use App\Invoice\SalesOrderTaxRate\SalesOrderTaxRateRepository as SoTaxRateRepository;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\UserClient\UserClientRepository as UCR;
use App\Invoice\UserInv\UserInvRepository as UIR;
use App\Service\WebControllerService;
use App\User\UserRepository as UR;
use App\User\UserService;
use Mockery as m;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Router\FastRoute\UrlGenerator;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * Runs the real, private Quote -> Sales Order copy methods of the QuoteToSo
 * trait against real repositories. Only the web plumbing that BaseController
 * requires (and these methods never touch) is mocked.
 */
final class ChainQuoteToSoHarness extends BaseController
{
    use QuoteToSoTrait;

    // Properties the trait's other (unused here) methods read.
    private readonly SalesOrderService $so_service;

    private readonly SalesOrderCustomService $so_custom_service;

    private readonly SalesOrderTaxRateService $so_tax_rate_service;

    private readonly DataResponseFactoryInterface $factory;

    private readonly UrlGenerator $url_generator;

    public function __construct(
        private readonly ChainWorld $world,
        TranslatorInterface $translator,
        private readonly SoItemService $so_item_service,
        private readonly SoAcService $soac_service,
    ) {
        $user = m::mock(UserService::class);
        $user->shouldReceive('hasPermission')->andReturn(true);
        $session = m::mock(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('chain-session');
        $session->shouldReceive('get')->andReturn(true);
        $renderer = m::mock(WebViewRenderer::class);
        $renderer->shouldReceive('withControllerName')->andReturnSelf();
        $renderer->shouldReceive('withLayout')->andReturnSelf();
        $flash = m::mock(Flash::class);
        $flash->shouldReceive('has')->andReturn(false);
        $flash->shouldReceive('add');
        $this->so_service = $world->get(SalesOrderService::class);
        $this->so_custom_service = $world->get(
            SalesOrderCustomService::class,
        );
        $this->so_tax_rate_service = $world->get(
            SalesOrderTaxRateService::class,
        );
        $this->factory = m::mock(DataResponseFactoryInterface::class);
        $this->url_generator = m::mock(UrlGenerator::class);
        parent::__construct(
            m::mock(WebControllerService::class),
            $user,
            $translator,
            $renderer,
            $session,
            $world->get(SettingRepository::class),
            $flash,
        );
    }

    public function copy(int $quoteId, int $soId, FormHydrator $hydrator): void
    {
        $core = $this->world->get(QuoteConvertCoreDeps::class);
        $items = $this->world->get(QuoteConvertItemDeps::class);
        $transfer = $this->world->get(QuoteToSoTransferDeps::class);
        $this->quoteToSoQuoteItems(
            $quoteId,
            $soId,
            $hydrator,
            $core,
            $items,
            $transfer,
        );
        $this->quoteToSoQuoteTaxRates(
            $quoteId,
            $soId,
            $items->qtrR,
            $hydrator,
        );
        $this->quoteToSoQuoteAllowanceCharges(
            $quoteId,
            $soId,
            $core->acqR,
            $hydrator,
        );
    }

    public function copyAmount(int $quoteId, int $soId): void
    {
        $this->quoteToSoQuoteAmount(
            $quoteId,
            $soId,
            $this->world->get(\App\Invoice\QuoteAmount\QuoteAmountRepository::class),
            $this->world->get(\App\Invoice\SalesOrder\SalesOrderRepository::class),
            $this->world->get(SoItemAmountRepository::class),
            $this->world->get(SoTaxRateRepository::class),
        );
    }

    protected function activeUser(
        int $client_id,
        UR $uR,
        UCR $ucR,
        UIR $uiR,
    ): ?User {
        unset($client_id, $uR, $ucR, $uiR);
        return null;
    }

    protected function rbacObserver(Quote $quote, UCR $ucR, UIR $uiR): bool
    {
        unset($quote, $ucR, $uiR);
        return false;
    }
}
