# Référence des prix

`sPriceResolver` fournit des champs d'affichage cohérents pour toutes les surfaces sCommerce. Les événements existants `sCommerce.ResolveProductPriceMode` et `sCommerce.ResolveProductPrice` restent pris en charge pour les dépassements de projet.

Priorité: prix sPricing personnel ou cumulatif applicable, puis prix promotionnel, puis prix de base. L'ancien prix est le prix à partir duquel l'escompte effectif a été accordé.

## Événements

Contrats complets et exemples: [Événements sCommerce](developers/events.md).

- `sCommerce.CheckoutValidationRules` — Règles de départ par référence (`data`, `rules`); ajouter, remplacer ou supprimer les règles.
- `sCommerce.ResolveProductPriceMode` — Mode de prix du produit (`product`, `optionId`, `priceMode`); la première chaîne non vide sélectionne `auto` ou `wholesale`.
- `sCommerce.ResolveProductPrice` — Prix des produits (`product`, `optionId`, `priceMode`, `currency`, `pricing`); la première réponse numérique ou de tableau prime le prix. sPricing écoute cet événement.
