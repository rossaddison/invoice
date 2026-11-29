<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Widget;

use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\DeliveryLocation\DeliveryLocationRepository;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Enum\BusinessType;
use App\Invoice\Inv\InvRepository;
use App\Invoice\InvRecurring\InvRecurringRepository;
use App\Invoice\InvSentLog\InvSentLogRepository;
use App\Invoice\Quote\QuoteRepository;
use App\Invoice\SalesOrder\SalesOrderRepository;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\Worker\WorkerRepository;

final readonly class InvsColumnParams
{
    /**
     * A window-cleaning business (the business_type setting) has no quotes or sales orders: its menus, sidebar and guest menu
     * already leave them out, so the quote link, sales-order link and workflow columns would only ever be empty. See
     * WindowCleaningPreset.
     */
    public function isWindowCleaning(): bool
    {
        return BusinessType::WindowCleaning->value === $this->sR->getSetting(BusinessType::SETTING_KEY);
    }

    public function __construct(
        public InvRepository $iR,
        public InvRecurringRepository $irR,
        public InvSentLogRepository $islR,
        public SettingRepository $sR,
        public WorkerRepository $wR,
        public CategorySecondaryRepository $csR,
        public DwellingRepository $dwR,
        public int $dp,
        public float $totalAmount,
        public float $totalPaid,
        public float $totalBalance,
        public ?QuoteRepository $qR = null,
        public ?SalesOrderRepository $soR = null,
        public ?DeliveryLocationRepository $dlR = null,
        public ?InvAllocationCell $allocationCell = null,
    ) {
    }
}
