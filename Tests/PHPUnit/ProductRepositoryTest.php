<?php

declare(strict_types=1);

namespace Tests\PHPUnit;

use PHPUnit\Framework\TestCase;
use App\Invoice\Product\ProductRepository;

class ProductRepositoryTest extends TestCase
{
    public function testProductRepositoryExists(): void
    {
        $this->assertTrue(class_exists(ProductRepository::class));
    }

    public function testProductRepositoryCanBeInstantiated(): void
    {
        // The constructor needs the ORM collaborators, so only instantiability is checked here.
        $this->assertTrue((new \ReflectionClass(ProductRepository::class))->isInstantiable());
    }
}
