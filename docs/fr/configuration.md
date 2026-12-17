# Configuration

Le catalogue de base de sCommerce ne nécessite aucune configuration. Pour activer la tarification dynamique, installez sPricing et créez les types de prix actifs correspondants. Sans sPricing, tous les champs et mécanismes de tarification existants continuent de fonctionner.

## Stocks

Depuis la version 1.4.0, sCommerce peut déduire du stock les quantités commandées. Les options figurent dans les paramètres des produits à côté de **Quantité**.

| Paramètre | Valeurs | Par défaut |
|---|---|---|
| `product.inventory_commit` (**Déduire du stock**) | `none` jamais, `order_created` à la commande, `order_paid` lorsque le paiement passe à l’état *Payé* | `none` |
| `product.inventory_release_on_cancel` (**Remettre en stock en cas d’annulation**) | `1` réintégrer les quantités déduites en cas d’annulation ou de suppression, `0` conserver le stock réduit | `1` |

- La déduction se fait une seule fois pour l’ensemble des lignes. Si le stock d’un produit est insuffisant, aucun stock ne change et sCommerce réessaie plus tard. Le stock ne devient jamais négatif.
- Les lignes sans suivi de stock (produits virtuels et services) et les commandes des utilisateurs de test de confiance ne modifient jamais le stock.
- Si le gestionnaire modifie, ajoute ou retire des lignes après la déduction, le stock s’ajuste. La remise en stock restitue exactement les quantités alors déduites. Si la commande quitte l’état annulé, elles sont à nouveau déduites.
- `s_orders.inventory_committed_at` identifie les commandes déjà déduites du stock. `meta.inventory` indique les quantités déduites.
- La déduction suit l’enregistrement de la commande, indépendamment des écouteurs d’événements. La tâche masquée **Rapprochement des stocks** de sTask relance les déductions et les remises en stock en échec toutes les 15 minutes.
- Si les quantités importées de l’ERP excluent déjà les commandes en cours, conservez `none` pour éviter une double déduction. Un fournisseur de stock configuré peut aussi effectuer les deux opérations directement dans l’ERP. Voir [Événements de stock](developers/events.md#événements-de-stock).
- L’onglet des paramètres affiche un avertissement si la déduction est active alors que la gestion des quantités est désactivée ou si les migrations n’ont pas été exécutées.
