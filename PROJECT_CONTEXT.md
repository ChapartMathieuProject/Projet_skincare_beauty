# Contexte projet — décisions datées

Ce fichier consigne les décisions produit validées par Camil. Il est à maintenir à
jour à chaque lot : une décision plus récente remplace une décision antérieure qui la
contredit.

## Lot « rupture de stock, baisse du stock, carte expirée » — validé par Camil (décembre 2026)

- **Rupture de stock = quantité à 0.** Aucune nouvelle colonne, aucun changement de
  schéma de base. `Product::isInStock()` est vraie si `product_quantity > 0`.
- **Panier :** un produit à stock 0 ne peut pas être ajouté ni remis à une quantité
  supérieure ; la quantité ajoutée ou mise à jour reste plafonnée au stock disponible.
- **Produit en rupture déjà dans le panier :** la commande est bloquée avec un message
  « Retirez du panier : X (rupture de stock) », sans retrait automatique.
- **Baisse automatique du stock :** à chaque commande validée, le stock de chaque ligne
  est décrémenté dans la même transaction que l'enregistrement de la commande, de façon
  atomique et conditionnelle. Une ligne insuffisante annule toute la commande
  (« Stock insuffisant pour X ») et conserve le panier.
- **Carte expirée :** le refus serveur (`is_card_expiry_valid`) reste la référence ; le
  navigateur refuse en plus une date passée avant l'envoi, sans JavaScript, via un
  attribut HTML `pattern` calculé pour le mois en cours.

### Limites connues (à ne pas étendre dans ce lot)

- Le contrôle des années de carte reste limité à 2020–2039 (format MM/AA du formulaire).
- Le stock n'est pas décrémenté pour les commandes créées avant ce lot.
