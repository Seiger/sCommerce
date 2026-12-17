# Méthodes de livraison

> La version 1.5.0 est prévue et non publiée. Voir le [Politique de publication API](../developer-guide.md).

Les widgets de livraison offrent une façon flexible de personnaliser les champs de formulaire de commande pour différentes méthodes de livraison dans sCommerce. Chaque méthode de livraison peut avoir son propre modèle Blade qui rend les champs de formulaire nécessaires.

## Aperçu général

À partir de la version 1.x, sCommerce prend en charge des widgets de livraison personnalisables à travers des modèles Blade. Cela vous permet de :

- Personnaliser les formulaires de paiement pour chaque mode de livraison
- Créer des réalisations spécifiques à chaque projet
- Intégrer les widgets de services de livraison tiers (Nova Poshta, UPS, etc.)
- Maintenir un style uniforme entre les méthodes de livraison

## Ordre de recherche des modèles

Les modèles sont résolus dans l'ordre de priorité suivant :

1. **Vues sur le projet** (la priorité la plus élevée)
   ```
   views/delivery/{delivery-name}.blade.php
   ```

2. **Fournisseur par défaut** (priorité la plus faible)
   ```
   core/vendor/seiger/scommerce/views/delivery/{delivery-name}.blade.php
   ```

Cela vous permet de passer outre n'importe quel modèle de livraison en le recopiant simplement dans le répertoire des vues de votre projet.

## Variables disponibles

Tous les modèles de widget de livraison reçoivent les variables suivantes:

### `$delivery`
Tableau contenant les informations sur la méthode de livraison:
- `$delivery['name']` - Identifiant de livraison unique (e.g., `courier`, `pickup`)
- `$delivery['title']` - Titre de la méthode de livraison localisée
- `$delivery['description']` - Description de la méthode de livraison localisée

### `$checkout`
Array avec les données de contrôle actuelles:
- `$checkout['user']` - Informations d'utilisation
- `$checkout['user']['address']` - Données d'adresse (ville, rue, bâtiment, chambre, etc.)
- `$checkout['cart']` - Données du panier
- Autres informations relatives à la caisse

### `$settings`
Array avec les paramètres de la méthode de livraison configurés dans le panneau d'administration:
- Les paramètres personnalisés varient selon la méthode de livraison
- Exemple pour le service de messagerie : `$settings['cities']`, `$settings['info']`
- Exemple pour le ramassage : `$settings['locations']`

## Création d'un widget de livraison personnalisé

### Étape 1: Créer une classe de livraison

Créer une nouvelle classe de méthode de livraison qui étend `BaseDeliveryMethod`:

```php
<?php namespace App\Delivery;

use Seiger\sCommerce\Delivery\BaseDeliveryMethod;

class CustomDelivery extends BaseDeliveryMethod
{
    public function getName(): string
    {
        return 'custom';
    }

    public function getType(): string
    {
        return "<b>Custom Delivery</b> (custom)";
    }

    public function getValidationRules(): array
    {
        return [
            'delivery.custom.address' => 'required|string|max:255',
            'delivery.custom.phone' => 'required|string',
        ];
    }

    public function calculateCost(array $order): float
    {
        return 50.00; // In getCostCurrency(): the currency of the method's settings row
    }

    public function defineFields(): array
    {
        return [
            // Admin panel settings fields
        ];
    }

    public function prepareSettings(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
```

### Étape 2. Créer le modèle de widget

Créez un modèle Blade pour votre widget de livraison :

**Dossier & #160;:** `views/delivery/custom.blade.php`

```blade
{{--
    Custom Delivery Widget

    Available variables: $delivery, $checkout, $settings
--}}

<label class="form-label">
    <input
        type="text"
        name="delivery[{{$delivery['name']}}][address]"
        value="{{old('delivery.'.$delivery['name'].'.address', '')}}"
        placeholder="Enter delivery address"
        required
    />
    <span>Delivery Address</span>
</label>

<label class="form-label">
    <input
        type="tel"
        name="delivery[{{$delivery['name']}}][phone]"
        placeholder="Phone number"
        required
    />
    <span>Contact Phone</span>
</label>
```

### Étape 3. Enregistrer le mode de livraison

La méthode de livraison sera automatiquement enregistrée lorsqu'elle sera ajoutée à la base de données avec le nom de classe correct.

## Exemples

### Livraison par coursier

Emplacement du modèle par défaut : `core/vendor/seiger/scommerce/views/delivery/courier.blade.php`

Caractéristiques:
- Entrée ville avec sélection rapide de la ville
- Rue, immeuble, terrains d'appartements
- Sélection du receveur (auto ou autre personne)

Pour personnaliser, copiez à : `views/delivery/courier.blade.php`

### Retrait sur place

Emplacement du modèle par défaut : `core/vendor/seiger/scommerce/views/delivery/pickup.blade.php`

Caractéristiques:
- Boutons radio pour la sélection de l'emplacement du pick-up
- Affiche toutes les adresses de retrait configurées

Pour personnaliser, copiez à : `views/delivery/pickup.blade.php`

## Nommage des champs

Utilisez toujours le modèle de nommage suivant pour les champs d'entrée :

```html
name="delivery[{{$delivery['name']}}][field_name]"
```

Cela garantit une structure de données adéquate pour:
- Traitement de validation
- Commandez le stockage des données
- Appui à la prestation multiple

## Utilisation de Widgets dans Checkout

Dans votre vue de caisse, il suffit de sortir le widget:

```blade
@foreach($deliveries as $delivery)
    <div data-delivery="{{$delivery['name']}}">

        {{-- Info message from settings --}}
        @if(isset($delivery['info']) && trim($delivery['info']))
            <div class="message-info">
                {!! nl2br(e($delivery['info'])) !!}
            </div>
        @endif

        {{-- Delivery widget --}}
        {!! $delivery['widget'] !!}

    </div>
@endforeach
```

Le `$delivery['widget']` contient le HTML pré-rendu du modèle de la méthode de livraison.

## Utilisation avancée

### Ajout de JavaScript

Utilisez la directive `@push('scripts')` pour ajouter JavaScript à votre widget :

```blade
<div id="delivery-{{$delivery['name']}}">
    {{-- Your form fields --}}
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Your JavaScript code
    console.log('Delivery widget initialized');
});
</script>
@endpush
```

### Champs conditionnels avec Alpine.js

```blade
<div x-data="{ showAdvanced: false }">
    <label>
        <input type="checkbox" x-model="showAdvanced">
        Show advanced options
    </label>

    <div x-show="showAdvanced" x-transition>
        {{-- Additional fields --}}
    </div>
</div>
```

### API Intégration

Pour les services de prestation par des tiers:

```blade
<div id="delivery-api-widget-{{$delivery['name']}}"></div>

@push('scripts')
<script src="https://api.delivery-service.com/widget.js"></script>
<script>
DeliveryServiceWidget.init({
    container: '#delivery-api-widget-{{$delivery['name']}}',
    apiKey: '{{$settings['api_key'] ?? ''}}',
    onSelect: function(data) {
        // Handle delivery selection
    }
});
</script>
@endpush
```

## Meilleures pratiques

1. **Toujours valider l'entrée** - Définir les règles de validation dans `getValidationRules()`
2. **Utiliser les clés de traduction** - Faire des widgets multilingues avec `__('key')`
3. **Préserver les données utilisateur** - Utilisez l'aide de `old()` pour le repeuplement des formulaires
4. **Gérer les erreurs gracieusement** - Vérifiez si les paramètres existent avant de les utiliser
5. **Gardez les widgets concentrés** - Un widget = une méthode de livraison
6. **Documenter votre code** - Ajouter des commentaires expliquant la logique complexe
7. **Tester dans les navigateurs** - Assurer la compatibilité avec les navigateurs cibles

## Dépannage

### Le widget ne s’affiche pas

1. Vérifiez si le fichier template existe dans l'un des chemins de recherche
2. Vérifier la classe de méthode de livraison implémente `DeliveryMethodInterface`
3. Vérifier les logs Laravel pour les erreurs de rendu : `storage/logs/scommerce.log`

### Erreurs de validation

1. Veiller à ce que les noms de champs correspondent aux règles de validation
2. Vérifiez la méthode `getValidationRules()` en classe de livraison
3. Vérifier que tous les champs requis sont présents dans le widget

### Problèmes de style

1. Vérifiez si les classes CSS de votre projet correspondent à HTML du widget
2. Envisagez de créer un modèle personnalisé dans `views/delivery/`
3. Utilisez les outils de développeur de navigateur pour inspecter les styles appliqués

## Migration des formulaires intégrés au code

Si vous avez déjà des formulaires de livraison codés en dur dans `checkout.blade.php`:

1. Créer un modèle de widget : `views/delivery/{name}.blade.php`
2. Copier le formulaire HTML de la caisse au modèle de widget
3. Remplacer les valeurs codées en dur par des variables de modèle
4. Mettre à jour les noms d'entrée pour utiliser le format `delivery[{{$delivery['name']}}][field]`
5. Procédé de contrôle d'essai approfondi
6. Supprimer l'ancien formulaire codé dur de checkout.blade.php

## Expéditions et suivi (API et événements)

Depuis 1.4.0, une commande peut avoir des expéditions : colis ou livraisons avec un transporteur, un numéro de suivi et les quantités expédiées. Les gestionnaires les ajoutent sur l'écran de commande (bloc **Expéditions**, **Ajouter un suivi**). Les intégrations ERP et transporteurs passent par `Seiger\sCommerce\Services\OrderShipments` et n’écrivent jamais directement dans `s_orders`. Exécutez les migrations sCommerce pour créer la table `s_order_shipments`.

### Enregistrement des expéditions

```php
use Seiger\sCommerce\Events\EventScope;
use Seiger\sCommerce\Services\OrderShipments;
use Seiger\sCommerce\Shipping\ShipmentData;

$shipments = new OrderShipments();

EventScope::run('erp', 0, fn () => $shipments->upsert($order, new ShipmentData(
    status: 'shipped',
    carrier: 'packeta',
    service: 'pickup_point',
    trackingNumber: 'Z123456789',
    trackingUrl: 'https://tracking.packeta.com/Z123456789',
    items: [['line' => 0, 'quantity' => 2], ['line_key' => '7:0', 'quantity' => 1]],
    source: 'erp',
    externalRef: 'SH-2026-0042',
)), integrationActor: 'erp-sync');

// Later updates from the same system:
$shipment = $shipments->findByExternalRef('erp', 'SH-2026-0042');
$shipments->setStatus($shipment, 'delivered', new DateTimeImmutable('2026-10-21 10:15', new DateTimeZone('UTC')));
```

| Méthode | Objet |
|---|---|
| `upsert(sOrder $order, ShipmentData $data)` | Crée une expédition, ou met à jour celle avec le même `(source, externalRef)`. Idempotent: répéter les mêmes données ne change rien. Sans `externalRef` chaque appel crée une expédition |
| `update(sOrderShipment $shipment, ShipmentData $data)` | Applique les données à un envoi connu avec les mêmes règles |
| `setStatus(sOrderShipment $shipment, string $status, ?DateTimeImmutable $at = null, array $metadata = [])` | Déplace une expédition vers un autre statut |
| `findByExternalRef(string $source, string $externalRef)` | Recherche l'envoi écrit par un système source |
| `OrderShipments::coverage(sOrder $order)` | `fullyShipped`, `fullyDelivered` et `anySent` de l'ordonnance |
| `project(int $orderId)` | Reconstruire `delivery_info.tracking` et l'état de la commande à partir des expéditions stockées, par exemple dans un travail de rapprochement |

Champs `ShipmentData`: `status`, `carrier`, `service`, `trackingNumber`, `trackingUrl`, `items`, `source`, `externalRef`, `metadata`, `shippedAt`, `deliveredAt`. Lorsqu'une expédition existe déjà, `null` conserve le transporteur stocké, le service, le suivi, les articles et les dates, et `metadata` est fusionné.

Règles:

- **Statuts** avance le long de `pending → ready → shipped → in_transit → delivered`. `failed`, `returned` et `canceled` mettent fin à toute expédition inachevée. Un retour ou un changement d'expédition fini est ignoré et enregistré comme un avertissement au canal `scommerce`.
- Atteindre `shipped`, `in_transit` ou `delivered` sans avoir à fixer de date `shipped_at` à présent; `delivered` définit également `delivered_at`.
- **Éléments** se réfère aux lignes de commande par `line` (l'indice dans `s_orders.products`) et/ou `line_key`. `product_id` et `sku` sont optionnels et vérifiés par rapport à la ligne. Les quantités sont des nombres entiers positifs; la même ligne énumérée deux fois est résumée. Les lignes avec `requires_shipping = false` (services) ne peuvent pas être expédiées. `items = null` expédie l'ensemble de la commande et ne peut être combiné avec d'autres expéditions actives de la commande.
- Les quantités expédiées des expéditions actives (toutes sauf `failed`, `returned` et `canceled`) ne peuvent dépasser les quantités commandées.
- Les lignes de produits vendus par mesure sont expédiées en unités de base (grammes, millimètres, millilitres). Lorsqu'une quantité réelle est fixée, elle remplace la quantité commandée pour la couverture. Utilisez la ligne `line_weight` (grammes pour toute la ligne) au lieu de `weight × quantity`; voir [Quantités mesurées](measured-quantities.md#lignes-de-commande).
- L'annulation d'un colis envoyé est une correction : ses quantités sont libérées, `metadata.voided_after` enregistre l'état précédent, un avertissement est enregistré et l'état de la commande n'est pas reporté.
- Erreurs : `InvalidArgumentException` pour les données non valides, `Seiger\sCommerce\Shipping\ShipmentConflictException` lorsque la référence appartient à un autre ordre ou que les quantités dépassent ou chevauchent l'ordre.
- Écrit verrouiller la ligne de commande. Un insert simultané de la même référence est détecté et appliqué à l'expédition existante.

Ouvrez un [Portée des événements](events.md#portée-des-événements) avec vos propres `source` et `integrationActor` afin que vos écouteurs puissent ignorer l'écho de vos propres écrits.

### Suivi dans les modèles

Après chaque changement, le `delivery_info['tracking']` de l'ordre contient une liste des expéditions avec un numéro de suivi ou URL (les expéditions par chance sont laissées à l'écart):

```php
[
    ['carrier' => 'packeta', 'number' => 'Z123456789', 'url' => 'https://tracking.packeta.com/Z123456789', 'status' => 'shipped', 'updated_at' => '2026-10-20 14:03:11'],
]
```

Les modèles de commande et les e-mails de notification peuvent l'afficher sans nouveau code. Les autres clés `delivery_info` sont conservées.

```blade
@foreach($order->delivery_info['tracking'] ?? [] as $parcel)
    <a href="{{$parcel['url']}}">{{$parcel['number']}}</a> ({{$parcel['status']}})
@endforeach
```

### État de la commande à partir des expéditions

Arrêt par défaut. Activer **État de la commande à partir des expéditions** dans *Paramètres → Commandes* (`shipping.sync_order_status = 1`) lorsque sCommerce doit définir l'état de l'ordre :

- **Livraison** lorsque tous les produits expédiés sont couverts par des colis livrés; autrement **Expédié** lorsqu'ils sont couverts par des colis envoyés (`shipped`, `in_transit` ou `delivered`).
- Seules les lignes qui nécessitent le nombre d'expéditions. Une commande de services seulement n'est jamais expédiée ou livrée par expéditions.
- **Livraisons partielles** (`shipping.partial_policy`): `on_complete` (par défaut) attend tous les colis; `on_first` définit **Expédié** avec le premier colis envoyé. **Livraison** a toujours besoin de toutes les quantités, donc un colis livré ne règle jamais une commande en espèces à livraison rapide.
- Le statut ne recule jamais et n'est jamais changé de **Achevé** ou d'un statut ultérieur (cancé, en attente, retourne, échoué). Le changement est enregistré dans l'historique de l'ordre par l'utilisateur du système et envoie les événements habituels de l'ordre, donc le règlement hors ligne sur **Livraison** fonctionne comme pour un changement d'état manuel.

Laissez-le en dehors lorsqu'une intégration ERP ou une autre définit l'état de l'ordre; exactement un composant doit le définir.

### Événements

Chaque changement envoie `sCommerce.ShipmentUpdated` après commit. Voir [Événements](events.md#événements-dexpédition).

## Calcul des frais de livraison à la commande

Depuis 1.5.0, `sCheckout::getDeliveries()` et `sCheckout::getDelivery($name)` comprennent:

| Champ | Signification |
| --- | --- |
| `cost` | Frais de livraison calculés par le serveur, convertis dans la monnaie de départ et arrondis à deux décimales. |
| `currency` | Code de devise en majuscules de ce montant, à partir de l'instantané de caisse actuel. |

```php
$delivery = sCheckout::getDelivery('courier');
// Example: 150 UAH configured on the method, checkout in EUR at 0.025:
// $delivery['cost'] === 3.75; $delivery['currency'] === 'EUR';
```

Afficher ces champs ensemble; ne pas convertir un tarif configuré à nouveau dans la façade. Les montants du fournisseur utilisent la monnaie optionnelle `getCostCurrency()` (la devise de la ligne de méthode pour `BaseDeliveryMethod`), ou la monnaie de magasin principale pour les anciennes méthodes d'interface uniquement. Les montants négatifs/non définitifs avant ou après la conversion deviennent nuls. Exceptions des fournisseurs se propagent; un devis non disponible n'est pas remplacé par un tarif gratuit.

La liste conserve son widget HTML; la seule réponse l'opère. D'autres paramètres du fournisseur restent plats, mais ne peuvent pas dépasser `name`, `title`, `description`, `widget`, `cost` ou `currency`.

Les prévisualisations ne sélectionnent pas une méthode ou mettent à jour l'état de caisse/session. La méthode sélectionnée utilise les champs d'adresse courants admis. Une autre méthode commence avec sa propre branche de livraison vide, comme le ferait un vrai commutateur de méthode; l'adresse de l'ancienne méthode n'est jamais réutilisée. Les champs manquants permettent un devis de base lorsque le fournisseur les supporte, tandis que les champs présents invalides sont rejetés. Les méthodes doivent supporter des prévisualisations d'adresses incomplètes sans créer d'expéditions. Les chariots non-acheminés retournent zéro sans invoquer le prix du transporteur.

Après un changement d'adresse, appelez `setOrderData()` et récupérez la liste ou le devis unique. Ce sont des méthodes de façade de caisse, pas de nouvelles routes HTTP. `set-order-data` fournit toujours le coût de livraison calculé par le serveur et la monnaie de départ racine. La soumission finale rafraîchit toujours le panier faisant autorité, valide l'adresse complète et recalcule la livraison; un chariot/monnaie modifié peut nécessiter la réessayer `cart_changed` existante au lieu de charger l'aperçu de l'impasse.

Pour les recherches de métadonnées uniquement, utilisez `sCheckout::getDeliveries(false)` : il omet `cost`/`currency` et ne fait aucun appel de prix pour les entreprises. La liste des commandes du gestionnaire, l'impression et l'exportation CSV utilisent ce mode. La création de l'expédition, les formats de messagerie et les API de suivi sont inchangés.

## Champs d’adresse pour la livraison par coursier

Depuis 1.5.0, le widget et le validateur Courrier expédiés utilisent les mêmes adresses sous `delivery.courier`:

| Champs | Valeurs acceptées |
| --- | --- |
| `country`, `state`, `city`, `street` | Texte Unicode optionnel, jusqu'à 255 caractères; chaîne vide et null sont acceptés. |
| `build`, `room` | Texte facultatif jusqu'à 32 caractères, e.g. `101`, `12B`, `10/2`. Les anciens entiers JSON restent acceptés et conservent leur type. |
| `zip` | Chaîne optionnelle jusqu'à 10 caractères. Envoyez des codes postaux tels que `01001` comme chaînes, y compris dans JSON. |
| `receiver` | Option `self` ou `other`. Les valeurs admises demeurent compatibles avec les formes plus anciennes. |
| `first_name`, `last_name`, `phone` | Obligatoire au moment de la soumission finale lorsque `receiver=other`; autrement facultatif. Les noms permettent les caractères 255, le téléphone 32, y compris les séparateurs d'affichage courants. |
| `middle_name` | Texte Unicode en option jusqu'à 255 caractères. |

Le widget standard demande toujours la ville/la rue avec HTML `required`; le moteur conserve les champs d'adresse optionnels pour les intégrations du passé. Les intégrations peuvent ajouter des exigences de destination plus strictes à travers l'événement de validation de la caisse. Les mises à jour en plusieurs étapes permettent de sélectionner un autre récepteur avant de remplir les contacts manquants, mais la commande finale rejette les données incomplètes explicites sur les autres bénéficiaires. Le widget restaure le récepteur sélectionné et les contacts soumis ; `self` ne montre pas ou n'exige pas de contacts alternatifs simplement parce qu'il s'agit d'une valeur radio non vide.

Les valeurs de calendrier ont ces formats exacts:

| Champ | Nouveau format | Format de l ' héritage accepté |
| --- | --- | --- |
| `date` | `YYYY-MM-DD` | `YYYY-MM-DD HH:mm` |
| `time` | `HH:mm` | `YYYY-MM-DD HH:mm` |
| `datetime` | `YYYY-MM-DDTHH:mm` | `YYYY-MM-DD HH:mm` |

Ce sont des valeurs locales d'horloges murales : aucune conversion de fuseau horaire, inférence offset, fusion automatique ou reformatage de stockage n'est effectué. Les valeurs vides/nulles sont facultatives; les dates de calendrier invalides, les heures non valides, les phrases en format libre et les décalages de fuseau horaire sont rejetés.

Le widget préfère les champs de Courrier explicites, y compris les valeurs vides/nulles, puis les `recipient_region`, `recipient_city`, `recipient_street`, `recipient_build`, `recipient_room`, `recipient_zip`, puis `user.address`. Les clés historiques conservent leur nom dans les commandes stockées. Les champs Profil `country/state/city/street/build/room/zip` restent supportés. Le prix de la ville de messagerie suit la même priorité canonique/législation/profil; le nettoyage explicite de la ville de livraison supprime le repli du profil.

Tous les noms de widgets réels ont des règles de validation, y compris le code pays/État/postal, le récepteur et le téléphone. Les messages de validation Setter utilisent des noms d'entrée appariés comme `delivery[courier][time]` et `user[address][zip]`. Les valeurs d'adresse acceptées passent par la projection de livraison protégée, la session et l'écriture de commande finale. L'entrée rejetée laisse la commande inchangée. Les commandes existantes ne sont pas réécrites, et les surcharges de widget de projet ont besoin de leur propre mise à jour pour restaurer les nouveaux champs et l'état du récepteur.

## Voir aussi

- [Modes de paiement](payments/methods.md)
- [Événements](events.md)
- [Paramètres](settings.md)
