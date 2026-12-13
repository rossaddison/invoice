<?php

declare(strict_types=1);

namespace App\Invoice\CategoryPrimary;

use App\Infrastructure\Persistence\CategoryPrimary\CategoryPrimary;
use Yiisoft\FormModel\FormModel;
use Yiisoft\Validator\Rule\Regex;
use Yiisoft\Validator\Rule\Required;

final class CategoryPrimaryForm extends FormModel
{
    #[Required]
    private string $name = '';

    /** The run area's meeting point, where the workers get into the van: optional, but a UK postcode when given. */
    #[Regex(pattern: '/^\\s*([A-Za-z]{1,2}\\d[A-Za-z\\d]?)\\s*(\\d[A-Za-z]{2})\\s*$/', message: 'Enter a UK postcode such as AB1 2CD.', skipOnEmpty: true)]
    private ?string $postcode = '';

    /** Two letters that mark the area's run dates in the Copy Invoice calendar: optional, but exactly two letters. */
    #[Regex(pattern: '/^\\s*[A-Za-z]{2}\\s*$/', message: 'Enter exactly two letters, such as NE.', skipOnEmpty: true)]
    private ?string $abbreviated_name_code = '';

    public function getName(): string
    {
        return $this->name;
    }

    public function getPostcode(): ?string
    {
        return $this->postcode;
    }

    public function getAbbreviatedNameCode(): ?string
    {
        return $this->abbreviated_name_code;
    }

    public static function show(CategoryPrimary $categoryPrimary): self
    {
        $form = new self();

        $form->name = $categoryPrimary->getName() ?? '';

        $form->postcode = $categoryPrimary->getPostcode() ?? '';

        $form->abbreviated_name_code = $categoryPrimary->getAbbreviatedNameCode() ?? '';

        return $form;
    }

    #[\Override]
    public function getFormName(): string
    {
        return '';
    }
}
