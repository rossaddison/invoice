<?php

declare(strict_types=1);

namespace Tests\PHPUnit;

use App\Infrastructure\Persistence\Product\Product;
use App\Invoice\Product\ProductRepository;
use Cycle\ORM\Select;
use PHPUnit\Framework\TestCase;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

class ProductRepositoryTest extends TestCase
{
    public function testProductRepositoryExists(): void
    {
        $this->assertTrue(class_exists(ProductRepository::class));
    }

    public function testProductRepositoryCanBeInstantiated(): void
    {
        /** @var Select<Product> $select */
        $select = $this->createStub(Select::class);
        $repository = new ProductRepository($select, $this->createStub(EntityWriter::class));

        $this->assertInstanceOf(ProductRepository::class, $repository);
    }
}
