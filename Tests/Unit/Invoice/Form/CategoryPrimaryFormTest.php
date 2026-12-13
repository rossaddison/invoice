<?php

declare(strict_types=1);

namespace Tests\Unit\Invoice\Form;

use App\Infrastructure\Persistence\CategoryPrimary\CategoryPrimary;
use App\Invoice\CategoryPrimary\CategoryPrimaryForm;
use PHPUnit\Framework\TestCase;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Validator\Rule\Required;

class CategoryPrimaryFormTest extends TestCase
{
    public function testDefaultsAreEmpty(): void
    {
        $form = new CategoryPrimaryForm($this->createStub(TranslatorInterface::class));

        $this->assertSame('', $form->getName());
        $this->assertSame('', $form->getFormName());
    }

    public function testGetFormNameReturnsEmptyString(): void
    {
        $this->assertSame('', (new CategoryPrimaryForm($this->createStub(TranslatorInterface::class)))->getFormName());
    }

    public function testShowPopulatesName(): void
    {
        $entity = new CategoryPrimary();
        $entity->setName('Electronics');

        $form = CategoryPrimaryForm::show($entity, $this->createStub(TranslatorInterface::class));

        $this->assertSame('Electronics', $form->getName());
    }

    public function testShowWithEmptyName(): void
    {
        $entity = new CategoryPrimary();
        $entity->setName('');

        $form = CategoryPrimaryForm::show($entity, $this->createStub(TranslatorInterface::class));

        $this->assertSame('', $form->getName());
    }

    public function testShowReturnsNewInstance(): void
    {
        $entity = new CategoryPrimary();
        $entity->setName('Books');

        $this->assertNotSame(
            CategoryPrimaryForm::show($entity, $this->createStub(TranslatorInterface::class)),
            CategoryPrimaryForm::show($entity, $this->createStub(TranslatorInterface::class))
        );
    }

    public function testNameIsString(): void
    {
        $entity = new CategoryPrimary();
        $entity->setName('Hardware');

        $this->assertIsString(CategoryPrimaryForm::show($entity, $this->createStub(TranslatorInterface::class))->getName());
    }

    public function testRulesCarryTheTranslatedMessages(): void
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('translate')->willReturnCallback(static fn (string $id): string => "t:{$id}");

        $rules = (new CategoryPrimaryForm($translator))->getRules();

        $this->assertSame(['name', 'postcode', 'abbreviated_name_code'], array_keys($rules));
        $this->assertInstanceOf(Required::class, $rules['name'][0]);
        $this->assertSame('t:category.primary.postcode.invalid', $rules['postcode'][0]->getMessage());
        $this->assertSame('t:category.primary.code.invalid', $rules['abbreviated_name_code'][0]->getMessage());
    }
}
