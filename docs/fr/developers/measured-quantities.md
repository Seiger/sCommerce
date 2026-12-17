# Quantités mesurées

Depuis 1.4.0, un produit peut être vendu en poids, longueur, volume ou nombre au lieu de la pièce : câble au mètre, peinture au litre, sable au kilogramme, impressions publicitaires par millier. Les quantités restent entiers. Une quantité mesurée est un nombre entier de **unités de base**:

| Mesure | Unité de base | Unités de prix | Base des prix |
|---|---|---|---|
| `weight` | gram (`g`) | `kg`, `g` | Unités de prix 1, 10, 100 ou 1000, au maximum 1 kg |
| `length` | millimètre (`mm`) | `m`, `cm`, `mm` | Unités de prix 1, 10, 100 ou 1000, au maximum 1 m |
| `volume` | millilitre (`ml`) | `l`, `ml` | Unité de prix 1, 10, 100 ou 1000, au plus 1 l |
| `count` | Objet | — | par 1, 1,000 ou 1,000,000 articles |

Le prix se réfère aux unités de base `factor`: unités de base par unité de prix × base de prix. `€1.20 / m` a un facteur 1000, `€2.49 / 100 g` a un facteur 100, `€2.50 / 1,000` impressions a un facteur 1000. Un total de ligne est `round_half_up(price × quantity ÷ factor)` en cents, calculé en entiers à partir du prix non arrondi (`price_regular` a cinq décimales). Le prix unitaire n'est jamais arrondi en premier à centimes.

Pièces produits, anciens ordres et thèmes qui postent des quantités entières se comportent exactement comme avant. Exécutez les migrations sCommerce pour ajouter les colonnes du produit.

## Produits

Le produit a un bloc **Vendu par** avec la mesure, l'unité de prix, la base de prix, l'arrondi, l'étape, le minimum et la tolérance. Les valeurs vides utilisent les valeurs par défaut du site. Le champ de stock indique l'unité de base (**Quantité, mm**): le stock d'un produit mesuré est en unités de base.

| Colonne sur `s_products` | Signification |
|---|---|
| `measure` | `0` pièce, poids `1`, longueur `2`, volume `3`, nombre `4` |
| `price_unit` | code unitaire le prix se réfère à (`kg`, `m`, ...); `NULL` = par défaut du site |
| `price_per` | prix en unités de prix (`100` pour un prix par 100 g); `NULL` = défaut de site |
| `quantity_step` | étape ordonnée dans les unités de base (`10` = coupe au centimètre); `NULL` = par défaut du site |
| `quantity_min` | commande minimale en unités de base, au moins une étape; `NULL` = par défaut du site |
| `quantity_tolerance` | dépassement autorisé d'une quantité réelle en points de base (`500` = 5 %); `NULL` = par défaut du site |
| `quantity_rounding` | arrondie à l'étape de la mise en magasin: `up`, `nearest` ou `down`; `NULL` = réglage du site de l'unité de prix |

Changer la mesure d'un produit qui a des stocks ou apparaît dans une commande est refusé, parce qu'il changerait la signification des entiers stockés. Les produits mesurés ne peuvent pas avoir un dépôt de contenants. Les caractéristiques physiques d'un produit mesuré décrivent **une unité de prix** (g de câble par mètre). Les produits `count` sont normalement des services sans expédition ni stock; s'ils suivent le stock, leur quantité maximale est 2,000,000,000.

Les colonnes `measure` (`piece`, `weight`, `length`, `volume`, `count`), `price_unit`, `price_per`, `quantity_step`, `quantity_min`, `quantity_tolerance` et `quantity_rounding` sont utilisées pour l'importation et l'exportation de CSV. Les colonnes manquantes conservent les valeurs du produit; les valeurs invalides échouent la ligne.

## Paramètres

L'onglet Paramètres du produit a **Quantités mesurées**: par mesure l'unité de prix par défaut, base de prix, étape, minimum, maximum (unités de base), tolérance et décimales d'entrée (`product.measures`) et **Arrondissement à l'étape par unité** (`product.quantity_rounding`). Défauts : `up` pour la longueur et le volume (trop court est inutile), `nearest` pour le poids ; une unité sans réglage arrondi. Les valeurs non valides ne sont pas sauvegardées et les valeurs précédentes sont conservées. Changer les lignes de commande par défaut ne change jamais.

## Boutique

`sCart::addProduct()` garde sa signature. Pour les produits mesurés, un champ `amount` de l'unité de prix (`2.53` mètres, toujours avec un séparateur `.`) a priorité sur `quantity` (unités de base). La quantité est portée au minimum, arrondie à l'étape avec l'arrondi du produit, plafonnée au maximum et au stock disponible arrondie à l'étape **à bas**. Lorsque la quantité change, la réponse contient `quantityAdjusted: true` et le message le dit. La quantité par défaut est le minimum.

```blade
{{-- Amount input in the price unit; piece products get the usual quantity input. --}}
<div>
    {!! sCommerce::quantityInput($product) !!}
    <button type="button" data-sc-buy="{{$product->id}}">Buy</button>
</div>
<span>{{ sCommerce::unitPrice($product) }}</span> {{-- €2.49 / 100 g --}}

{{-- In the cart: --}}
{!! sCommerce::quantityInput($product, ['data-sc-quantity' => $product->id, 'value' => $amount]) !!}
```

`quantityInput()` rend `<input type="number" name="amount">` avec `min`, `step` et `max` dans l'unité de prix et `data-sc-measure`, `data-sc-factor` (unités de base par unité de prix), `data-sc-step`, `data-sc-min` (unités de base), `data-sc-decimals` et `data-sc-unit`. Le script fourni affiche le `amount` de ces entrées; les commandes rapides (`data-sc-fast-buy`) l'envoient avec les autres entrées.

Les étiquettes suivent la langue: les unités proviennent du fichier de langue (`kg` est `кг` en ukrainien) et font de même que la décimale et les milliers de séparateurs (`2,53 м`). Utiliser `MeasuredQuantity::label($quantity, $rules, $locale)` et `MeasuredQuantity::unitPriceLabel($formattedPrice, $rules, $locale)`.

## Lignes de commande

Les lignes mesurées portent ces touches à côté de celles habituelles; les lignes de pièces n'en ont aucune:

| Clé | Exemple | Remarques |
|---|---|---|
| `quantity` | `2530` | entiers, unités de base |
| `measure` | `"length"` | `weight`, `length`, `volume` ou `count` |
| `base_unit` | `"mm"` | `g`, `mm`, `ml` ou `unit` |
| `price_unit` | `"m"` | unité le prix se réfère à |
| `price_per` | `1` | prix de base (`100` pour `€2.49 / 100 g`) |
| `factor` | `1000` | unités de base auxquelles se réfère le prix, une puissance de dix |
| `quantity_rounding`, `quantity_step`, `quantity_min`, `quantity_tolerance` | `"up"`, `10`, `1000`, `500` | règles à la caisse |
| `quantity_label`, `unit_price_label` | `"2.53 m"`, `"€1.20 / m"` | afficher uniquement, dans la langue de commande |
| `line_weight` | `475` | grammes pour toute la ligne, lorsqu'ils sont connus |
| `actual_quantity`, `actual_quantity_at`, `actual_quantity_by`, `actual_quantity_source`, `actual_quantity_label` | `2553` | seulement lorsqu'une quantité réelle est définie |

Règles applicables aux consommateurs:

- La quantité facturable est `actual_quantity ?? quantity`: `MeasuredQuantity::effective($line)`.
- Les règles d'une ligne stockée viennent de la ligne, jamais du produit actuel: `MeasuredQuantity::fromLine($line)`.
- N'envoyez jamais d'étiquettes comme données. Pour la comptabilisation, utiliser `MeasuredQuantity::forAccounting($quantity, $price, $rules)` : poids, longueur et volume sont exprimés en l'unité la plus importante (`0.330 kg × 24.90`, `2.530 m × 1.20`; UN/ECE Rec 20 `KGM`, `MTR`, `LTR`) et `count` en unités de base (`1.234567 × 1,000,000 tokens @ 0.50`). Les deux sont exacts; le total de la ligne comptable correspond au total de la ligne sCommerce. Le système comptable doit accepter les décimales de quantité 3 et jusqu'à 6 pour `count`.
- Les fournisseurs de paiement qui ont besoin de quantités entières envoient une ligne mesurée comme quantité 1 avec le total exact de la ligne et un nom tel que `2.53 m × €1.20`.
- Les intégrations de livraison devraient préférer `line_weight` à `weight × quantity`.

Le formulaire de commande du gestionnaire indique les quantités mesurées dans l'unité de prix et la langue du gestionnaire. Les clés de la règle et de la quantité réelle des lignes existantes sont prises de la ligne stockée sur save; les lignes ajoutées dans le gestionnaire les prennent du produit. Les quantités sont vérifiées strictement (minimum, pas, maximum) et ne sont jamais arrondies. Les commandes répétées appliquent les règles actuelles du produit et refusent un produit dont la mesure a changé.

## Quantités réelles

Les marchandises coupées ou pesées diffèrent souvent du montant commandé : 2530 mm commandé, 2553 mm coupé. `Seiger\sCommerce\Services\OrderActualQuantity::set()` enregistre la quantité réelle d'une ligne mesurée:

```php
use Seiger\sCommerce\Services\OrderActualQuantity;

$order = (new OrderActualQuantity())->set($order, '12:0', 2553, 'erp', 0, 'cut-REF-2026-0042');
```

- Arguments: ordre, `line_key`, quantité réelle en unités de base, source (`manager`, `erp` ou `api`), id acteur, clé d'idempotency et `overTolerance`.
- La même clé avec la même valeur retourne l'ordre inchangé ; avec une autre valeur, c'est un conflit (409). Les dernières clés 50 sont conservées dans `meta.actual_quantity_ops`.
- Il n'y a pas de vérification par étapes : la quantité réelle est une mesure. Elle doit être au moins 1 et au maximum la ligne maximale.
- Elle peut dépasser la quantité commandée par le `quantity_tolerance` de la ligne. Plus a besoin de `overTolerance = true`, ce qui signifie que le client a accepté; dans le gestionnaire, cela nécessite la permission `scommerce_order_actual_over_tolerance`.
- Les commandes annulées et supprimées, les lignes de pièces et les lignes déjà dans une expédition expédiée ou livrée sont refusées (une correction après l'expédition est un retour ou un remboursement).
- La somme des lignes, l'accise au détail, le poids de la ligne, le coût de commande et l'historique sont mis à jour dans une transaction, avec un `sCommerce.OrderUpdated` dans le cas de la source. Les actions engagées localement suivent le changement.
- Le refus lance `MeasuredQuantityException` avec `messageKey` et un HTTP `status`; une pénurie de stock lance `StockShortageException`.

Dans le gestionnaire, les lignes mesurées ont une entrée **Nombre effectif** sur l'écran de commande.

## Stocks et expéditions

Stocks, événements de stock, `StockWriter`, `StockProviderInterface` et expéditions conservent leurs signatures; pour les produits mesurés, leurs entiers sont des unités de base. La réduction des stocks et la couverture des expéditions utilisent la quantité facturable, de sorte qu'une réduction plus longue nécessite une expédition plus longue et prend plus de stock. `StockCommitter::adjust($order)` applique les lignes modifiées, ajoutées et retirées d'une commande engagée localement pour stocker; il fonctionne après les modifications de gestionnaire et les quantités réelles. Les commandes engagées par le fournisseur sont laissées au fournisseur, qui reçoit `sCommerce.OrderUpdated`.

## Paiements

`sOrder::authorizationCeiling()` retourne le coût plus, pour chaque ligne mesurée avec une tolérance, le total de la ligne multiplié par la tolérance. Les méthodes qui autorisent et capturent plus tard peuvent se réserver jusqu'à concurrence de ce montant; les méthodes existantes sont inchangées. Après une quantité réelle change le coût, saisir le nouveau montant, percevoir la différence avec le lien de paiement final ou rembourser un trop-payé, comme pour tout changement de coût.

## Détection du support

Soutien des rapports `sCommerce::supportsIntegration('measured-quantities')` et `sCommerce::supportsIntegration('actual-quantities')`. `INTEGRATION_EVENTS_VERSION` reste `1`.
