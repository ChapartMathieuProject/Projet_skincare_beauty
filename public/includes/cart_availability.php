<?php

declare(strict_types=1);

/**
 * Dresse la liste des produits du panier qui ne peuvent plus être commandés :
 * rupture de stock (quantité <= 0) ou produit désactivé (product_is_status = 0).
 *
 * - Une ligne dont la quantité est <= 0 est ignorée (bug « ligne à 0 » du panier).
 * - Un produit absent de $productRows (supprimé) est ignoré : il n'apparaît
 *   déjà plus dans le récapitulatif, comme dans le comportement existant du checkout.
 *
 * @param array<int|string, int> $cartQuantities produit_id => quantité
 * @param array<int, array<string, mixed>> $productRows produit_id => ligne SQL (products)
 * @return array<int, array{id: int, name: string, reason: string}>
 */
function find_unavailable_cart_items(array $cartQuantities, array $productRows): array
{
    $unavailable = [];

    foreach ($cartQuantities as $productId => $quantity) {
        if ((int) $quantity <= 0) {
            continue;
        }

        $id = (int) $productId;
        if (!array_key_exists($id, $productRows)) {
            continue;
        }

        $row    = $productRows[$id];
        $active = (int) ($row['product_is_status'] ?? 0) === 1;
        $stock  = (int) ($row['product_quantity'] ?? 0);

        if (!$active || $stock <= 0) {
            $unavailable[] = [
                'id'     => $id,
                'name'   => (string) ($row['product_name'] ?? 'Produit #' . $id),
                'reason' => $active ? 'rupture de stock' : 'indisponible',
            ];
        }
    }

    return $unavailable;
}
