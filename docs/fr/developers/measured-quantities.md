# Quantités mesurées

Depuis la version 1.4.0, vous pouvez vendre des produits au poids, à la longueur, au volume ou par quantité, par exemple du câble au mètre, de la peinture au litre, du sable au kilogramme ou des impressions publicitaires au millier. Chaque quantité mesurée reste un nombre entier d’**unités de base**.

| Mode de vente | Unité de base | Unités de prix | Base de tarification |
|---|---|---|---|
| `weight` | gramme (`g`) | `kg`, `g` | 1, 10, 100 ou 1000 unités de prix, dans la limite de 1 kg |
| `length` | millimètre (`mm`) | `m`, `cm`, `mm` | 1, 10, 100 ou 1000 unités de prix, dans la limite de 1 m |
| `volume` | millilitre (`ml`) | `l`, `ml` | 1, 10, 100 ou 1000 unités de prix, dans la limite de 1 l |
| `count` | pièce | — | pour 1, 1 000 ou 1 000 000 de pièces |

Le prix porte sur `factor` unités de base. Ce facteur correspond au nombre d’unités de base par unité de prix multiplié par la base de tarification. Il vaut 1000 pour `€1.20 / m`, 100 pour `€2.49 / 100 g` et 1000 pour `€2.50 / 1,000` impressions. Le montant de la ligne en centimes vaut `round_half_up(price × quantity ÷ factor)`. Le calcul s’effectue en nombres entiers à partir du prix non arrondi (`price_regular` comporte cinq décimales). Le prix unitaire n’est jamais arrondi au centime avant le calcul.

Les produits vendus à la pièce, les anciennes commandes et les thèmes qui envoient des quantités entières continuent à fonctionner comme avant. Exécutez les migrations de sCommerce pour ajouter les colonnes des produits.

## Produits

La section **Mode de vente** de la fiche produit regroupe le mode de vente, l’unité de prix, la base de tarification, l’arrondi, le pas, le minimum et la tolérance. Les champs vides reprennent les valeurs par défaut du site. Le stock d’un produit vendu à la mesure s’exprime dans l’unité de base indiquée par le champ de stock (**Quantité, mm**).

| Colonne de `s_products` | Signification |
|---|---|
| `measure` | `0` à la pièce, `1` au poids, `2` à la longueur, `3` au volume, `4` par quantité |
| `price_unit` | Code de l’unité à laquelle s’applique le prix (`kg`, `m`, etc.). `NULL` reprend la valeur par défaut du site |
| `price_per` | Base de tarification en unités de prix (`100` pour un prix aux 100 g). `NULL` reprend la valeur par défaut du site |
| `quantity_step` | Pas de commande en unités de base (`10` pour une coupe au centimètre près). `NULL` reprend la valeur par défaut du site |
| `quantity_min` | Quantité minimale en unités de base, au moins un pas. `NULL` reprend la valeur par défaut du site |
| `quantity_tolerance` | Dépassement toléré pour la quantité réelle, en points de base (`500` = 5 %). `NULL` reprend la valeur par défaut du site |
| `quantity_rounding` | Arrondi au pas en boutique (`up`, `nearest` ou `down`). `NULL` reprend le réglage du site pour l’unité de prix |

Si un produit a du stock ou figure dans une commande, le changement de mode de vente est refusé, car il modifierait le sens des entiers enregistrés. Les produits vendus à la mesure ne peuvent pas être associés à une consigne d’emballage. Leurs caractéristiques physiques décrivent **une unité de prix** (grammes par mètre de câble). Les produits `count` sont généralement des services sans livraison ni suivi du stock. En cas de suivi, leur quantité maximale est de 2 000 000 000.

L’import et l’export CSV utilisent les colonnes `measure` (`piece`, `weight`, `length`, `volume`, `count`), `price_unit`, `price_per`, `quantity_step`, `quantity_min`, `quantity_tolerance` et `quantity_rounding`. Si une colonne manque, le produit conserve sa valeur. Une valeur invalide provoque une erreur sur la ligne.

## Paramètres

Dans les paramètres des produits, la section **Quantités mesurées** définit pour chaque mode de vente les valeurs par défaut de l’unité de prix, de la base de tarification, du pas, du minimum, du maximum (en unités de base), de la tolérance et du nombre de décimales à la saisie (`product.measures`). Elle propose aussi l’**Arrondi au pas par unité** (`product.quantity_rounding`). Les valeurs par défaut sont `up` pour la longueur et le volume (une coupe trop courte serait inutilisable) et `nearest` pour le poids. Sans réglage, l’arrondi se fait au pas supérieur. Les valeurs invalides sont refusées et les précédentes sont conservées. Modifier les valeurs par défaut ne change jamais les lignes de commande enregistrées.

## Boutique

`sCart::addProduct()` conserve sa signature. Pour les produits vendus à la mesure, le champ `amount` exprimé dans l’unité de prix (`2.53` mètres, toujours avec le séparateur `.`) prime sur `quantity` (unités de base). La quantité est relevée au minimum si nécessaire, arrondie au pas selon la règle du produit, puis plafonnée au maximum et au stock disponible arrondi au pas **inférieur**. Si elle change, la réponse contient `quantityAdjusted: true` et le message signale l’ajustement. La quantité par défaut est le minimum.

```blade
{{-- Saisie dans l’unité de prix. Pour les produits vendus à la pièce, le champ de quantité habituel s’affiche. --}}
<div>
    {!! sCommerce::quantityInput($product) !!}
    <button type="button" data-sc-buy="{{$product->id}}">Acheter</button>
</div>
<span>{{ sCommerce::unitPrice($product) }}</span> {{-- €2.49 / 100 g --}}

{{-- Dans le panier --}}
{!! sCommerce::quantityInput($product, ['data-sc-quantity' => $product->id, 'value' => $amount]) !!}
```

`quantityInput()` génère `<input type="number" name="amount">` avec `min`, `step` et `max` dans l’unité de prix, ainsi que `data-sc-measure`, `data-sc-factor` (unités de base par unité de prix), `data-sc-step`, `data-sc-min` (unités de base), `data-sc-decimals` et `data-sc-unit`. Le script intégré envoie le champ `amount`. Les commandes rapides (`data-sc-fast-buy`) le transmettent avec les autres champs.

Les libellés respectent la langue choisie. Le fichier de langue fournit les unités (`kg` devient `кг` en ukrainien) ainsi que les séparateurs décimal et de milliers (`2,53 м`). Utilisez `MeasuredQuantity::label($quantity, $rules, $locale)` et `MeasuredQuantity::unitPriceLabel($formattedPrice, $rules, $locale)`.

## Lignes de commande

Les lignes de produits vendus à la mesure contiennent les clés suivantes en plus des clés habituelles. Les lignes de produits vendus à la pièce n’en contiennent aucune.

| Clé | Exemple | Remarques |
|---|---|---|
| `quantity` | `2530` | entiers, unités de base |
| `measure` | `"length"` | `weight`, `length`, `volume` ou `count` |
| `base_unit` | `"mm"` | `g`, `mm`, `ml` ou `unit` |
| `price_unit` | `"m"` | Unité à laquelle s’applique le prix |
| `price_per` | `1` | Base de tarification (`100` pour `€2.49 / 100 g`) |
| `factor` | `1000` | unités de base auxquelles se réfère le prix, une puissance de dix |
| `quantity_rounding`, `quantity_step`, `quantity_min`, `quantity_tolerance` | `"up"`, `10`, `1000`, `500` | Règles en vigueur lors du passage de commande |
| `quantity_label`, `unit_price_label` | `"2.53 m"`, `"€1.20 / m"` | Affichage uniquement, dans la langue de la commande |
| `line_weight` | `475` | grammes pour toute la ligne, lorsqu’ils sont connus |
| `actual_quantity`, `actual_quantity_at`, `actual_quantity_by`, `actual_quantity_source`, `actual_quantity_label` | `2553` | seulement lorsqu’une quantité réelle est définie |

Respectez les règles suivantes pour exploiter ces données.

- La quantité facturable est `actual_quantity ?? quantity`: `MeasuredQuantity::effective($line)`.
- Les règles d’une ligne stockée viennent de la ligne, jamais du produit actuel: `MeasuredQuantity::fromLine($line)`.
- Ne transmettez jamais les libellés comme données. Pour la comptabilité, utilisez `MeasuredQuantity::forAccounting($quantity, $price, $rules)`. Le poids, la longueur et le volume s’expriment dans la plus grande unité (`0.330 kg × 24.90`, `2.530 m × 1.20`, codes UN/ECE Rec 20 `KGM`, `MTR`, `LTR`), et `count` en unités de la base de tarification (`1.234567 × 1,000,000 tokens @ 0.50`). Les deux représentations sont exactes. Le montant de la ligne comptable correspond à celui de la ligne dans sCommerce. Le système comptable doit accepter 3 décimales pour les quantités et jusqu’à 6 pour `count`.
- Les fournisseurs de paiement qui ont besoin de quantités entières envoient une ligne mesurée comme quantité 1 avec le total exact de la ligne et un nom tel que `2.53 m × €1.20`.
- Les intégrations de livraison devraient préférer `line_weight` à `weight × quantity`.

Le formulaire de commande du gestionnaire affiche les quantités mesurées dans l’unité de prix et dans la langue du gestionnaire. À l’enregistrement, les clés des règles et de la quantité réelle proviennent de la ligne enregistrée pour les lignes existantes et du produit pour les lignes ajoutées dans le gestionnaire. Les quantités sont vérifiées strictement (minimum, pas, maximum), sans arrondi. Les commandes renouvelées appliquent les règles actuelles du produit et refusent les produits dont le mode de vente a changé.

## Quantités réelles

La quantité coupée ou pesée diffère souvent de la quantité commandée, par exemple 2553 mm coupés pour 2530 mm commandés. Utilisez `Seiger\sCommerce\Services\OrderActualQuantity::set()` pour enregistrer la quantité réelle d’une ligne mesurée.

```php
use Seiger\sCommerce\Services\OrderActualQuantity;

$order = (new OrderActualQuantity())->set($order, '12:0', 2553, 'erp', 0, 'cut-REF-2026-0042');
```

- Passez dans l’ordre la commande, `line_key`, la quantité réelle en unités de base, la source (`manager`, `erp` ou `api`), l’ID de l’auteur, la clé d’idempotence et `overTolerance`.
- La même clé avec la même valeur renvoie la commande inchangée. Une valeur différente provoque un conflit (409). Les 50 dernières clés sont conservées dans `meta.actual_quantity_ops`.
- Le pas n’est pas vérifié, car la quantité réelle est une mesure. Elle doit être comprise entre 1 et le maximum de la ligne.
- La quantité réelle peut dépasser la quantité commandée dans la limite de `quantity_tolerance` de la ligne. Au-delà, il faut `overTolerance = true`, qui indique l’accord du client. Dans le gestionnaire, cette opération exige l’autorisation `scommerce_order_actual_over_tolerance`.
- Les commandes annulées ou supprimées, les lignes à la pièce et celles déjà incluses dans une expédition au statut shipped ou delivered sont refusées. Après expédition, toute correction passe par un retour ou un remboursement.
- Le montant de la ligne, les droits d’accise au détail, le poids de la ligne, le montant de la commande et l’historique sont mis à jour dans une transaction unique. Un seul événement `sCommerce.OrderUpdated` se déclenche dans la portée de la source. Le stock déduit localement est ajusté en conséquence.
- Un refus lève `MeasuredQuantityException` avec `messageKey` et le statut HTTP `status`. Un stock insuffisant lève `StockShortageException`.

Dans le gestionnaire, la page de commande affiche un champ **Quantité réelle** sur chaque ligne mesurée.

## Stocks et expéditions

Les stocks, les événements de stock, `StockWriter`, `StockProviderInterface` et les expéditions conservent leurs signatures. Pour les produits vendus à la mesure, les entiers représentent des unités de base. La déduction du stock et le calcul des quantités couvertes par les expéditions utilisent la quantité facturable. Une coupe plus longue augmente donc la quantité à expédier et celle à déduire du stock. Après une modification dans le gestionnaire ou un changement de quantité réelle, `StockCommitter::adjust($order)` ajuste le stock déduit localement en fonction des lignes modifiées, ajoutées ou supprimées. Si le fournisseur de stock a effectué la déduction, il reste responsable de l’ajustement et reçoit `sCommerce.OrderUpdated`.

## Paiements

Au montant de la commande, `sOrder::authorizationCeiling()` ajoute pour chaque ligne mesurée avec tolérance le produit du montant de la ligne par sa tolérance. Les modes de paiement avec encaissement différé peuvent réserver jusqu’à ce plafond. Les modes existants restent inchangés. Si la quantité réelle modifie le prix, encaissez le nouveau montant, demandez la différence via le lien de paiement du solde ou remboursez le trop-perçu comme pour toute modification de prix.

## Détection des fonctionnalités disponibles

`sCommerce::supportsIntegration('measured-quantities')` et `sCommerce::supportsIntegration('actual-quantities')` indiquent si les fonctionnalités correspondantes sont prises en charge. `INTEGRATION_EVENTS_VERSION` reste à `1`.
