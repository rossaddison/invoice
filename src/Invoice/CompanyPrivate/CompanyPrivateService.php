<?php

declare(strict_types=1);

namespace App\Invoice\CompanyPrivate;

use App\Infrastructure\Persistence\CompanyPrivate\CompanyPrivate;
use App\Invoice\Company\CompanyRepository as CR;

final readonly class CompanyPrivateService
{
    public function __construct(
        private CompanyPrivateRepository $repository,
        private CR $cR,
    ) {
    }

    /** Request key => setter on the model, for the values that are written only when they are in the request. */
    private const array INT_SETTERS = [
        'company_id' => 'setCompanyId',
        'logo_width' => 'setLogoWidth',
        'logo_height' => 'setLogoHeight',
        'logo_margin' => 'setLogoMargin',
    ];

    private const array STRING_SETTERS = [
        'vat_id' => 'setVatId',
        'tax_code' => 'setTaxCode',
        'iban' => 'setIban',
        'bacs_sort_code' => 'setBacsSortCode',
        'bacs_account_number' => 'setBacsAccountNumber',
        'gln' => 'setGln',
        'rcc' => 'setRcc',
        'logo_filename' => 'setLogoFilename',
    ];

    private const array DATE_SETTERS = [
        'start_date' => 'setStartDate',
        'end_date' => 'setEndDate',
    ];

    /**
     * @param CompanyPrivate $model
     * @param array $array
     */
    public function saveCompanyPrivate(
        CompanyPrivate $model,
        array $array
    ): void {
        $this->persist($model, $array);
        foreach (self::INT_SETTERS as $key => $setter) {
            if (isset($array[$key])) {
                $model->$setter((int) $array[$key]);
            }
        }
        foreach (self::STRING_SETTERS as $key => $setter) {
            if (isset($array[$key])) {
                $model->$setter((string) $array[$key]);
            }
        }
        foreach (self::DATE_SETTERS as $key => $setter) {
            if (isset($array[$key])) {
                $model->$setter(\DateTime::createFromFormat('Y-m-d', (string) $array[$key]) ?: null);
            }
        }
        $this->repository->save($model);
    }

    private function persist(
        CompanyPrivate $model,
        array $array
    ): void {
        $company = 'company_id';
        if (isset($array[$company])) {
            $model->setCompany(
                $this->cR->repoCompanyquery((int) $array[$company])
            );
        }
    }

    /**
     * @param array|CompanyPrivate $model
     */
    public function deleteCompanyPrivate(array|CompanyPrivate $model): void
    {
        $this->repository->delete($model);
    }
}
