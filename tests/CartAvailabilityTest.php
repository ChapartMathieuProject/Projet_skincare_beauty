<?php

use PHPUnit\Framework\TestCase;

class CartAvailabilityTest extends TestCase
{
    public function testPanierVideRetourneUnTableauVide(): void
    {
        $this->assertSame([], find_unavailable_cart_items([], []));
    }

    public function testProduitEnRuptureEstSignale(): void
    {
        $result = find_unavailable_cart_items(
            [1 => 2],
            [
                1 => [
                    'product_id' => 1,
                    'product_name' => 'Sérum',
                    'product_quantity' => 0,
                    'product_is_status' => 1,
                ],
            ]
        );

        $this->assertSame([
            ['id' => 1, 'name' => 'Sérum', 'reason' => 'rupture de stock'],
        ], $result);
    }

    public function testProduitDesactiveEstSignale(): void
    {
        $result = find_unavailable_cart_items(
            [1 => 1],
            [
                1 => [
                    'product_id' => 1,
                    'product_name' => 'Crème',
                    'product_quantity' => 5,
                    'product_is_status' => 0,
                ],
            ]
        );

        $this->assertSame([
            ['id' => 1, 'name' => 'Crème', 'reason' => 'indisponible'],
        ], $result);
    }

    public function testProduitSupprimeEstIgnore(): void
    {
        // Un produit absent de la base (supprimé) n'apparaît déjà plus dans le
        // récapitulatif : il ne bloque pas la commande.
        $this->assertSame([], find_unavailable_cart_items([1 => 1], []));
    }

    public function testLigneQuantiteNulleEstIgnoree(): void
    {
        $this->assertSame(
            [],
            find_unavailable_cart_items(
                [1 => 0],
                [
                    1 => [
                        'product_id' => 1,
                        'product_name' => 'Sérum',
                        'product_quantity' => 0,
                        'product_is_status' => 1,
                    ],
                ]
            )
        );
    }

    public function testPlusieursProduitsIndisponiblesSontListes(): void
    {
        $result = find_unavailable_cart_items(
            [1 => 1, 2 => 1, 3 => 2],
            [
                1 => [
                    'product_id' => 1, 'product_name' => 'Rupture',
                    'product_quantity' => 0, 'product_is_status' => 1,
                ],
                2 => [
                    'product_id' => 2, 'product_name' => 'Désactivé',
                    'product_quantity' => 5, 'product_is_status' => 0,
                ],
                3 => [
                    'product_id' => 3, 'product_name' => 'Dispo',
                    'product_quantity' => 10, 'product_is_status' => 1,
                ],
            ]
        );

        $this->assertSame([
            ['id' => 1, 'name' => 'Rupture', 'reason' => 'rupture de stock'],
            ['id' => 2, 'name' => 'Désactivé', 'reason' => 'indisponible'],
        ], $result);
    }
}
