<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

use App\Infrastructure\Persistence\Dwelling\Dwelling;
use Yiisoft\FormModel\FormModel;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;

final class DwellingForm extends FormModel
{
    #[Required]
    private ?int $family_id = null;

    #[Required]
    private ?int $house_number_numeric = null;

    private ?string $house_number_suffix = '';

    private ?string $flat_unit = '';

    #[Length(max: 255, skipOnEmpty: true)]
    private ?string $note = '';

    // Not required: a generated dwelling starts with no postcode (the street may have none either), and a dwelling
    // like that must still save from the form. The column holds at most 10 characters.
    #[Length(max: 10, skipOnEmpty: true)]
    private ?string $postcode = '';

    private ?float $latitude = null;

    private ?float $longitude = null;

    private ?string $source = '';

    public bool $pull_point = false;

    public bool $active = true;

    public bool $water_point = false;

    public bool $contracted = false;

    private ?\DateTimeImmutable $pull_point_sort_order = null;

    public static function show(Dwelling $dwelling): self
    {
        $form = new self();
        $form->family_id = $dwelling->getFamilyId();
        $form->house_number_numeric = $dwelling->getHouseNumberNumeric();
        $form->house_number_suffix = $dwelling->getHouseNumberSuffix();
        $form->flat_unit = $dwelling->getFlatUnit();
        $form->note = $dwelling->getNote();
        $form->postcode = $dwelling->getPostcode();
        $form->latitude = $dwelling->getLatitude();
        $form->longitude = $dwelling->getLongitude();
        $form->source = $dwelling->getSource();
        $form->active = $dwelling->isActive();
        $form->water_point = $dwelling->hasWaterPoint();
        $form->contracted = $dwelling->isContracted();
        $form->pull_point = $dwelling->isPullPoint();
        $form->pull_point_sort_order = $dwelling->getPullPointSortOrder();
        return $form;
    }

    public function getPullPointSortOrder(): ?\DateTimeImmutable
    {
        return $this->pull_point_sort_order;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function hasWaterPoint(): bool
    {
        return $this->water_point;
    }

    public function isContracted(): bool
    {
        return $this->contracted;
    }

    public function isPullPoint(): bool
    {
        return $this->pull_point;
    }

    public function getFamilyId(): ?int
    {
        return $this->family_id;
    }

    public function getHouseNumberNumeric(): ?int
    {
        return $this->house_number_numeric;
    }

    public function getHouseNumberSuffix(): ?string
    {
        return $this->house_number_suffix;
    }

    public function getFlatUnit(): ?string
    {
        return $this->flat_unit;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function getPostcode(): ?string
    {
        return $this->postcode;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function getSource(): ?string
    {
        return $this->source;
    }

    /**
     * @return string
     *
     * @psalm-return ''
     */
    #[\Override]
    public function getFormName(): string
    {
        return '';
    }
}
