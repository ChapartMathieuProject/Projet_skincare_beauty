<?php

declare(strict_types=1);

/**
 * Décrémente le stock d'un produit de façon atomique et conditionnelle.
 * À appeler dans la transaction de la commande : la ligne n'est mise à jour
 * que si le stock restant est suffisant et le produit toujours actif, ce qui
 * garantit qu'un stock ne devient jamais négatif même avec des commandes
 * simultanées.
 *
 * @return bool true si la ligne a bien été débitée, false sinon.
 */
function decrement_stock(PDO $pdo, int $productId, int $quantity): bool
{
    // Paramètres positionnels : un même marqueur nommé ne peut pas être répété
    // quand PDO n'émule pas les requêtes préparées (ATTR_EMULATE_PREPARES = false).
    $stmt = $pdo->prepare(
        'UPDATE products
            SET product_quantity = product_quantity - ?
          WHERE product_id = ?
            AND product_quantity >= ?
            AND product_is_status = 1'
    );
    $stmt->execute([$quantity, $productId, $quantity]);

    return $stmt->rowCount() === 1;
}

/**
 * Décrémente le stock de toutes les lignes d'une commande validée.
 * Lève une RuntimeException dès qu'une ligne ne peut pas être débitée
 * (stock insuffisant ou produit désactivé) : l'appelant fait alors un rollBack
 * et aucune commande n'est créée.
 *
 * @param array<int, array{id: int, name: string, quantity: int}> $cartItems
 */
function decrement_cart_stock(PDO $pdo, array $cartItems): void
{
    foreach ($cartItems as $item) {
        if (!decrement_stock($pdo, (int) $item['id'], (int) $item['quantity'])) {
            throw new RuntimeException('Stock insuffisant pour ' . $item['name']);
        }
    }
}
