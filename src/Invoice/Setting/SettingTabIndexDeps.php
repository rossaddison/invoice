<?php

declare(strict_types=1);

namespace App\Invoice\Setting;

use App\Invoice\CategorySecondary\CategorySecondaryRepository as CSR;
use App\Invoice\Company\CompanyRepository as CR;
use App\Invoice\EmailTemplate\EmailTemplateRepository as ER;
use App\Invoice\Group\GroupRepository as GR;
use App\Invoice\PaymentMethod\PaymentMethodRepository as PM;
use App\Invoice\TaxRate\TaxRateRepository as TR;
use App\Invoice\Worker\WorkerRepository as WR;

final class SettingTabIndexDeps
{
    public function __construct(
        public readonly ER $eR,
        public readonly GR $gR,
        public readonly PM $pm,
        public readonly TR $tR,
        public readonly CSR $csR,
        public readonly WR $wR,
        public readonly CR $cR,
    ) {
    }
}
