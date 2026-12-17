# Référence des prix

`sPriceResolver` renvoie les mêmes champs d’affichage des prix dans toutes les interfaces de sCommerce. Les événements `sCommerce.ResolveProductPriceMode` et `sCommerce.ResolveProductPrice` permettent au projet de redéfinir les règles de tarification.

Le tarif personnalisé ou lié au cumul des achats fourni par sPricing est prioritaire s’il s’applique. Viennent ensuite le prix promotionnel, puis le prix de base. L’ancien prix affiché est celui sur lequel la remise a réellement été calculée.

## Événements

Consultez les [événements de sCommerce](developers/events.md) pour le contrat complet et des exemples.

- `sCommerce.CheckoutValidationRules` transmet le tableau des règles de validation de la commande par référence (`data`, `rules`). Vous pouvez ajouter, remplacer et supprimer des règles.
- `sCommerce.ResolveProductPriceMode` — Mode de prix du produit (`product`, `optionId`, `priceMode`) ; la première chaîne non vide sélectionne `auto` ou `wholesale`.
- `sCommerce.ResolveProductPrice` détermine le prix du produit (`product`, `optionId`, `priceMode`, `currency`, `pricing`). Le premier nombre ou tableau renvoyé remplace le prix. sPricing écoute cet événement.
