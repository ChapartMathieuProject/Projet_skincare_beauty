<?php

use PHPUnit\Framework\TestCase;

class StockTest extends TestCase
{
    private PDO $pdo;
    private PDOStatement $stmt;

    protected function setUp(): void
    {
        $this->pdo  = $this->createMock(PDO::class);
        $this->stmt = $this->createMock(PDOStatement::class);
    }

    public function testDecrementStockSuffisantRetourneVrai(): void
    {
        $this->pdo->expects($this->once())
            ->method('prepare')
            ->with($this->logicalAnd(
                $this->stringContains('product_quantity = product_quantity - ?'),
                $this->stringContains('product_quantity >= ?'),
                $this->stringContains('product_is_status = 1')
            ))
            ->willReturn($this->stmt);
        $this->stmt->expects($this->once())
            ->method('execute')
            ->with([2, 4, 2])
            ->willReturn(true);
        $this->stmt->method('rowCount')->willReturn(1);

        $this->assertTrue(decrement_stock($this->pdo, 4, 2));
    }

    public function testDecrementStockInsuffisantRetourneFaux(): void
    {
        $this->pdo->method('prepare')->willReturn($this->stmt);
        $this->stmt->method('execute')->willReturn(true);
        $this->stmt->method('rowCount')->willReturn(0);

        $this->assertFalse(decrement_stock($this->pdo, 4, 99));
    }

    public function testDecrementCartStockSuffisantNeLeveRien(): void
    {
        $this->pdo->method('prepare')->willReturn($this->stmt);
        $this->stmt->method('execute')->willReturn(true);
        $this->stmt->method('rowCount')->willReturn(1);

        decrement_cart_stock($this->pdo, [
            ['id' => 1, 'name' => 'Sérum', 'quantity' => 1],
            ['id' => 2, 'name' => 'Crème', 'quantity' => 2],
        ]);

        $this->addToAssertionCount(1);
    }

    public function testDecrementCartStockLigneInsuffisanteLeveUneException(): void
    {
        $this->pdo->method('prepare')->willReturn($this->stmt);
        $this->stmt->method('execute')->willReturn(true);

        // Première ligne débitée (1 rangée), seconde insuffisante (0 rangée).
        $calls = 0;
        $this->stmt->method('rowCount')->willReturnCallback(function () use (&$calls) {
            $calls++;
            return $calls === 1 ? 1 : 0;
        });

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Stock insuffisant pour Crème');

        decrement_cart_stock($this->pdo, [
            ['id' => 1, 'name' => 'Sérum', 'quantity' => 1],
            ['id' => 2, 'name' => 'Crème', 'quantity' => 5],
        ]);
    }
}
