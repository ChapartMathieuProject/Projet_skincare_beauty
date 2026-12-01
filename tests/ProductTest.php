<?php

use PHPUnit\Framework\TestCase;

class ProductTest extends TestCase
{
    public function testIsInStockRetourneFauxPourUneQuantiteNulle(): void
    {
        $product = new Product(['product_quantity' => 0]);
        $this->assertFalse($product->isInStock());
    }

    public function testIsInStockRetourneVraiPourUneQuantitePositive(): void
    {
        $product = new Product(['product_quantity' => 1]);
        $this->assertTrue($product->isInStock());
    }

    public function testIsInStockRetourneFauxPourUneQuantiteNegative(): void
    {
        $product = new Product(['product_quantity' => -3]);
        $this->assertFalse($product->isInStock());
    }
}
