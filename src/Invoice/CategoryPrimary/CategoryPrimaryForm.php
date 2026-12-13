<?php

declare(strict_types=1);

namespace App\Invoice\CategoryPrimary;

use App\Infrastructure\Persistence\CategoryPrimary\CategoryPrimary;
use Yiisoft\FormModel\FormModel;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Validator\Rule\Regex;
use Yiisoft\Validator\Rule\Required;
use Yiisoft\Validator\RulesProviderInterface;

final class CategoryPrimaryForm extends FormModel implements RulesProviderInterface
{
    private string $name = '';

    /** The run area's meeting point, where the workers get into the van: optional, but a UK postcode when given. */
    private ?string $postcode = '';

    /** Two letters that mark the area's run dates in the Copy Invoice calendar: optional, but exactly two letters. */
    private ?string $abbreviated_name_code = '';

    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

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

    /**
     * @return array{name: list{Required}, postcode: list{Regex}, abbreviated_name_code: list{Regex}}
     */
    #[\Override]
    public function getRules(): array
    {
        return [
            'name' => [new Required()],
            'postcode' => [
                new Regex(
                    pattern: '/^\\s*([A-Za-z]{1,2}\\d[A-Za-z\\d]?)\\s*(\\d[A-Za-z]{2})\\s*$/',
                    message: $this->translator->translate('category.primary.postcode.invalid'),
                    skipOnEmpty: true,
                ),
            ],
            'abbreviated_name_code' => [
                new Regex(
                    pattern: '/^\\s*[A-Za-z]{2}\\s*$/',
                    message: $this->translator->translate('category.primary.code.invalid'),
                    skipOnEmpty: true,
                ),
            ],
        ];
    }

    public static function show(CategoryPrimary $categoryPrimary, TranslatorInterface $translator): self
    {
        $form = new self($translator);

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
