# Modes de livraison

> La version 1.5.0 est prévue, mais n’est pas encore publiée. Voir les [conventions de versionnement de l’API](../developer-guide.md).

Dans sCommerce, les widgets de livraison permettent d’adapter les champs du formulaire de commande à chaque mode de livraison. Chaque mode peut avoir son propre modèle Blade pour afficher les champs nécessaires.

## Aperçu général

Depuis la version 1.x, sCommerce prend en charge les widgets de livraison personnalisables grâce aux modèles Blade. Vous pouvez ainsi effectuer les opérations suivantes.

- Adapter le formulaire de commande à chaque mode de livraison
- Développer des modes de livraison propres au projet
- Intégrer les widgets de services de livraison tiers (Nova Poshta, UPS, etc.)
- Conserver un style uniforme pour tous les modes de livraison

## Ordre de recherche des modèles

sCommerce parcourt les répertoires dans l’ordre suivant.

1. **Modèles du projet** (priorité la plus élevée)
   ```
   views/delivery/{delivery-name}.blade.php
   ```

2. **Modèles de sCommercePro**
   ```
   core/custom/packages/seiger/views/sCommercePro/Delivery/{delivery-name}.blade.php
   ```

3. **Modèles par défaut de sCommerce** (priorité la plus faible)
   ```
   core/vendor/seiger/scommerce/views/delivery/{delivery-name}.blade.php
   ```

Pour remplacer un modèle de livraison, copiez-le dans le répertoire des modèles du projet.

## Variables disponibles

Tous les modèles de widgets de livraison reçoivent les variables suivantes.

### `$delivery`
Ce tableau décrit le mode de livraison.
- `$delivery['name']` — Identifiant unique du mode de livraison (par exemple `courier` ou `pickup`)
- `$delivery['title']` — Nom traduit du mode de livraison
- `$delivery['description']` — Description traduite du mode de livraison

### `$checkout`
Ce tableau contient les données actuelles de la commande.
- `$checkout['user']` — Informations sur l’utilisateur
- `$checkout['user']['address']` — Adresse (ville, rue, numéro, appartement, etc.)
- `$checkout['cart']` - Données du panier
- Autres informations liées au passage de commande

### `$settings`
Ce tableau contient les paramètres du mode de livraison définis dans le panneau d’administration.
- Les clés disponibles dépendent du mode de livraison.
- Pour une livraison par coursier, on trouve par exemple `$settings['cities']` et `$settings['info']`.
- Pour le retrait sur place, on trouve par exemple `$settings['locations']`.

## Création d’un widget de livraison personnalisé

### Étape 1. Créer la classe de livraison

Créez une classe de mode de livraison qui hérite de `BaseDeliveryMethod`.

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
        return "<b>Mode de livraison personnalisé</b> (custom)";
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
        return 50.00; // Dans la devise de la configuration du mode de livraison, renvoyée par getCostCurrency()
    }

    public function defineFields(): array
    {
        return [
            // Champs de configuration dans le gestionnaire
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

**Fichier** — `views/delivery/custom.blade.php`

```blade
{{--
    Widget de livraison personnalisé

    Variables disponibles : $delivery, $checkout, $settings
--}}

<label class="form-label">
    <input
        type="text"
        name="delivery[{{$delivery['name']}}][address]"
        value="{{old('delivery.'.$delivery['name'].'.address', '')}}"
        placeholder="Saisissez l’adresse de livraison"
        required
    />
    <span>Adresse de livraison</span>
</label>

<label class="form-label">
    <input
        type="tel"
        name="delivery[{{$delivery['name']}}][phone]"
        placeholder="Numéro de téléphone"
        required
    />
    <span>Téléphone de contact</span>
</label>
```

### Étape 3. Enregistrer le mode de livraison

sCommerce enregistre automatiquement le mode de livraison lorsque vous l’ajoutez à la base de données avec le nom de classe correct.

## Exemples

### Livraison par coursier

Emplacement du modèle par défaut : `core/vendor/seiger/scommerce/views/delivery/courier.blade.php`

Le modèle propose les éléments suivants.
- Champ de saisie de la ville avec sélection rapide
- Champs pour la rue, le numéro et l’appartement
- Choix du destinataire (soi-même ou une autre personne)

Pour personnaliser ce modèle, copiez-le dans `views/delivery/courier.blade.php`.

### Retrait sur place

Emplacement du modèle par défaut : `core/vendor/seiger/scommerce/views/delivery/pickup.blade.php`

Le modèle propose les éléments suivants.
- Boutons radio pour choisir le point de retrait
- Affichage de toutes les adresses de retrait configurées

Pour personnaliser ce modèle, copiez-le dans `views/delivery/pickup.blade.php`.

## Nommage des champs

Utilisez toujours le format suivant pour nommer les champs de saisie.

```html
name="delivery[{{$delivery['name']}}][field_name]"
```

Ce format garantit la structure de données nécessaire aux opérations suivantes.
- Validation des données
- Enregistrement des données de la commande
- Prise en charge de plusieurs modes de livraison

## Utilisation des widgets lors du passage de commande

Affichez le widget directement dans la vue de commande.

```blade
@foreach($deliveries as $delivery)
    <div data-delivery="{{$delivery['name']}}">

        {{-- Message d’information défini dans les paramètres --}}
        @if(isset($delivery['info']) && trim($delivery['info']))
            <div class="message-info">
                {!! nl2br(e($delivery['info'])) !!}
            </div>
        @endif

        {{-- Widget de livraison --}}
        {!! $delivery['widget'] !!}

    </div>
@endforeach
```

La variable `$delivery['widget']` contient le HTML déjà généré par le modèle du mode de livraison.

## Utilisation avancée

### Ajout de JavaScript

Utilisez la directive `@push('scripts')` pour ajouter JavaScript à votre widget :

```blade
<div id="delivery-{{$delivery['name']}}">
    {{-- Vos champs de formulaire --}}
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Votre code JavaScript
    console.log('Widget de livraison initialisé');
});
</script>
@endpush
```

### Champs conditionnels avec Alpine.js

```blade
<div x-data="{ showAdvanced: false }">
    <label>
        <input type="checkbox" x-model="showAdvanced">
        Afficher les options avancées
    </label>

    <div x-show="showAdvanced" x-transition>
        {{-- Champs supplémentaires --}}
    </div>
</div>
```

### Intégration d’une API

Voici un exemple pour les services de livraison tiers.

```blade
<div id="delivery-api-widget-{{$delivery['name']}}"></div>

@push('scripts')
<script src="https://api.delivery-service.com/widget.js"></script>
<script>
DeliveryServiceWidget.init({
    container: '#delivery-api-widget-{{$delivery['name']}}',
    apiKey: '{{$settings['api_key'] ?? ''}}',
    onSelect: function(data) {
        // Traiter le choix du mode de livraison
    }
});
</script>
@endpush
```

## Meilleures pratiques

1. **Validez les données saisies** en définissant les règles dans `getValidationRules()`.
2. **Utilisez les clés de traduction** avec `__('key')` pour rendre les widgets multilingues.
3. **Conservez les données saisies** en utilisant la fonction `old()` pour rétablir les valeurs du formulaire.
4. **Prévenez les erreurs** en vérifiant que les paramètres existent avant de les utiliser.
5. **Limitez chaque widget à un seul mode de livraison.**
6. **Documentez le code** en commentant les traitements complexes.
7. **Testez la compatibilité** avec tous les navigateurs ciblés.

## Dépannage

### Le widget ne s’affiche pas

1. Vérifiez que le fichier du modèle existe dans l’un des répertoires de recherche.
2. Assurez-vous que la classe du mode de livraison implémente `DeliveryMethodInterface`.
3. Recherchez les erreurs de rendu dans le journal Laravel `storage/logs/scommerce.log`.

### Erreurs de validation

1. Vérifiez que les noms des champs correspondent aux règles de validation.
2. Vérifiez la méthode `getValidationRules()` de la classe de livraison.
3. Assurez-vous que tous les champs obligatoires figurent dans le widget.

### Problèmes de style

1. Vérifiez que les classes CSS du projet correspondent au HTML du widget.
2. Envisagez de créer un modèle personnalisé dans `views/delivery/`
3. Inspectez les styles appliqués avec les outils de développement du navigateur.

## Migration des formulaires intégrés au code

Si vos formulaires de livraison sont codés en dur dans `checkout.blade.php`, procédez comme suit.

1. Créez un modèle de widget dans `views/delivery/{name}.blade.php`.
2. Copiez le HTML du formulaire de commande dans le modèle du widget.
3. Remplacez les valeurs codées en dur par des variables du modèle.
4. Adaptez les noms des champs au format `delivery[{{$delivery['name']}}][field]`.
5. Testez l’ensemble du processus de commande.
6. Supprimez l’ancien formulaire codé en dur dans checkout.blade.php.

## Expéditions et suivi (API et événements)

Depuis 1.4.0, une commande peut avoir des expéditions : colis ou livraisons avec un transporteur, un numéro de suivi et les quantités expédiées. Les gestionnaires les ajoutent sur l’écran de commande (bloc **Expéditions**, **Ajouter un suivi**). Les intégrations ERP et transporteurs passent par `Seiger\sCommerce\Services\OrderShipments` et n’écrivent jamais directement dans `s_orders`. Exécutez les migrations sCommerce pour créer la table `s_order_shipments`.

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

// Mises à jour ultérieures du même système
$shipment = $shipments->findByExternalRef('erp', 'SH-2026-0042');
$shipments->setStatus($shipment, 'delivered', new DateTimeImmutable('2026-10-21 10:15', new DateTimeZone('UTC')));
```

| Méthode | Objet |
|---|---|
| `upsert(sOrder $order, ShipmentData $data)` | Crée une expédition ou met à jour celle qui possède la même paire `(source, externalRef)`. Répéter les mêmes données ne change rien. Sans `externalRef`, chaque appel crée une expédition |
| `update(sOrderShipment $shipment, ShipmentData $data)` | Applique les données à un envoi connu avec les mêmes règles |
| `setStatus(sOrderShipment $shipment, string $status, ?DateTimeImmutable $at = null, array $metadata = [])` | Modifie le statut d’une expédition |
| `findByExternalRef(string $source, string $externalRef)` | Retrouve l’expédition enregistrée par le système source |
| `OrderShipments::coverage(sOrder $order)` | Renvoie `fullyShipped`, `fullyDelivered` et `anySent` de la commande |
| `project(int $orderId)` | Rétablit `delivery_info.tracking` et le statut de la commande à partir des expéditions enregistrées, par exemple lors d’un rapprochement |

Champs `ShipmentData`: `status`, `carrier`, `service`, `trackingNumber`, `trackingUrl`, `items`, `source`, `externalRef`, `metadata`, `shippedAt`, `deliveredAt`. Lorsqu’une expédition existe déjà, `null` conserve le transporteur stocké, le service, le suivi, les articles et les dates, et `metadata` est fusionné.

Règles:

- Les **statuts** progressent uniquement dans le sens `pending → ready → shipped → in_transit → delivered`. Les statuts `failed`, `returned` et `canceled` clôturent toute expédition en cours. Tout retour en arrière ou changement d’une expédition clôturée est ignoré et fait l’objet d’un avertissement sur le canal `scommerce`.
- Si une expédition passe à `shipped`, `in_transit` ou `delivered` sans date, `shipped_at` prend la date et l’heure actuelles. Le statut `delivered` renseigne aussi `delivered_at`.
- Les **articles** désignent les lignes de commande par `line` (indice dans `s_orders.products`), par `line_key` ou par les deux. Les champs facultatifs `product_id` et `sku` sont vérifiés par rapport à la ligne. Les quantités doivent être des entiers strictement positifs. Si une ligne apparaît deux fois, ses quantités s’additionnent. Les lignes avec `requires_shipping = false` (services) ne peuvent pas être expédiées. La valeur `items = null` expédie toute la commande et exclut toute autre expédition active pour cette commande.
- Les quantités expédiées des expéditions actives (toutes sauf `failed`, `returned` et `canceled`) ne peuvent dépasser les quantités commandées.
- Les quantités expédiées des produits vendus à la mesure s’expriment en unités de base (grammes, millimètres, millilitres). Si la quantité réelle est renseignée, elle remplace la quantité commandée pour déterminer si l’expédition couvre toute la ligne. Utilisez `line_weight` (poids total de la ligne en grammes) à la place de `weight × quantity`. Voir [Quantités mesurées](measured-quantities.md#lignes-de-commande).
- L’annulation d’un colis déjà expédié constitue une correction. Les quantités sont libérées, `metadata.voided_after` conserve le statut précédent et un avertissement est enregistré. Le statut de la commande ne revient pas en arrière.
- Des données invalides lèvent `InvalidArgumentException`. Une référence appartenant à une autre commande, des quantités supérieures aux quantités commandées ou un chevauchement avec d’autres expéditions de la commande lèvent `Seiger\sCommerce\Shipping\ShipmentConflictException`.
- Les écritures verrouillent la ligne de la commande en base. Si deux insertions simultanées utilisent la même référence, sCommerce le détecte et applique les données à l’expédition existante.

Ouvrez une [portée d’événements](events.md#portée-des-événements) avec vos propres valeurs de `source` et `integrationActor` pour que vos écouteurs puissent ignorer les changements dus à leurs propres écritures.

### Suivi dans les modèles

Après chaque modification, le champ `delivery_info['tracking']` de la commande contient la liste des expéditions ayant un numéro ou un lien de suivi, à l’exclusion des expéditions annulées.

```php
[
    ['carrier' => 'packeta', 'number' => 'Z123456789', 'url' => 'https://tracking.packeta.com/Z123456789', 'status' => 'shipped', 'updated_at' => '2026-10-20 14:03:11'],
]
```

Les modèles de commande et les e-mails de notification peuvent l’afficher sans nouveau code. Les autres clés `delivery_info` sont conservées.

```blade
@foreach($order->delivery_info['tracking'] ?? [] as $parcel)
    <a href="{{$parcel['url']}}">{{$parcel['number']}}</a> ({{$parcel['status']}})
@endforeach
```

### État de la commande à partir des expéditions

L’option est désactivée par défaut. Pour que sCommerce détermine le statut de la commande, activez **Statut de la commande selon les expéditions** dans *Paramètres → Commandes* (`shipping.sync_order_status = 1`).

- Le statut passe à **Livrée** si les colis livrés couvrent tous les produits nécessitant une livraison. Sinon, il passe à **Expédiée** si les colis expédiés (`shipped`, `in_transit` ou `delivered`) les couvrent tous.
- Seules les lignes nécessitant une livraison sont prises en compte. Les expéditions ne font jamais passer une commande de services seuls au statut *Expédiée* ou *Livrée*.
- Pour les **Expéditions partielles** (`shipping.partial_policy`), `on_complete` (par défaut) attend tous les colis et `on_first` applique le statut **Expédiée** dès l’envoi du premier colis. Le statut **Livrée** exige toujours la livraison de toutes les quantités. Un seul colis livré ne peut donc pas clôturer prématurément une commande payable à la livraison.
- Le statut ne revient jamais en arrière et ne change plus à partir de **Terminée** ou d’un statut ultérieur (annulée, reportée, retournée, en échec). Le changement est inscrit dans l’historique de la commande au nom de l’utilisateur système et déclenche les événements de commande habituels. Le règlement hors ligne au statut **Livrée** fonctionne donc comme lors d’un changement manuel.

Si un ERP ou une autre intégration définit le statut de la commande, laissez cette option désactivée. Un seul composant doit définir le statut.

### Événements

Chaque modification déclenche `sCommerce.ShipmentUpdated` après validation de la transaction. Voir [Événements](events.md#événements-dexpédition).

## Calcul des frais de livraison à la commande

Depuis la version 1.5.0, `sCheckout::getDeliveries()` et `sCheckout::getDelivery($name)` renvoient les champs suivants.

| Champ | Signification |
| --- | --- |
| `cost` | Frais de livraison recalculés côté serveur, convertis dans la devise de la commande et arrondis à deux décimales. |
| `currency` | Code en majuscules de la devise de ce montant, issu de l’état actuel de la commande en cours. |

```php
$delivery = sCheckout::getDelivery('courier');
// Exemple avec un tarif de 150 UAH et une commande en EUR au taux de 0,025.
// $delivery['cost'] === 3.75; $delivery['currency'] === 'EUR';
```

Affichez ces champs ensemble, sans reconvertir le tarif configuré côté client. La méthode facultative `getCostCurrency()` détermine la devise du montant initial. Pour `BaseDeliveryMethod`, il s’agit de la devise de la ligne du mode de livraison. Les anciens modes limités à l’interface utilisent la devise principale de la boutique. Un montant négatif, infini ou NaN avant ou après conversion donne zéro. Une exception du prestataire se propage à l’appelant. Un tarif indisponible ne donne jamais lieu à une livraison gratuite par défaut.

La liste conserve le HTML du widget, mais la réponse pour un seul mode le laisse de côté. Les autres paramètres du prestataire restent au premier niveau sans pouvoir remplacer `name`, `title`, `description`, `widget`, `cost` ou `currency`.

Consulter un tarif ne sélectionne aucun mode et ne modifie ni la commande en cours ni la session. Le mode sélectionné utilise les champs d’adresse autorisés actuels. Tout autre mode reçoit sa propre branche de livraison vide, comme lors d’un changement réel de mode, sans reprendre l’ancienne adresse. En cas de champs manquants, un tarif de base est possible si le prestataire le permet. Les champs fournis mais invalides sont rejetés. Le mode doit pouvoir estimer le prix avec une adresse incomplète sans créer d’expédition. Pour un panier sans livraison physique, le montant est nul et le calcul du transporteur n’est pas appelé.

Après un changement d’adresse, appelez `setOrderData()` puis récupérez à nouveau la liste ou le tarif individuel. Il s’agit de méthodes de la façade de commande, sans nouvelle route HTTP. La réponse de `set-order-data` contient toujours les frais de livraison calculés côté serveur et la devise de la commande à la racine. Lors de la validation finale, sCommerce actualise le panier à partir des données de référence, valide l’adresse complète et recalcule les frais de livraison. Si le panier ou la devise a changé, une nouvelle tentative après `cart_changed` peut être nécessaire pour éviter d’appliquer l’ancien tarif.

Pour obtenir uniquement les descriptions des modes, utilisez `sCheckout::getDeliveries(false)`. Le résultat omet `cost` et `currency`, sans appel au calcul du transporteur. La liste des commandes du gestionnaire, l’impression et l’export CSV utilisent ce mode. La création des expéditions, les formats des champs d’adresse du coursier et l’API de suivi restent inchangés.

## Champs d’adresse pour la livraison par coursier

Depuis la version 1.5.0, le widget standard de livraison par coursier et le validateur utilisent les mêmes noms de champs d’adresse dans `delivery.courier`.

| Champs | Valeurs acceptées |
| --- | --- |
| `country`, `state`, `city`, `street` | Texte Unicode optionnel, jusqu’à 255 caractères ; chaîne vide et null sont acceptés. |
| `build`, `room` | Texte facultatif de 32 caractères maximum, par exemple `101`, `12B`, `10/2`. Les entiers JSON des anciennes intégrations restent acceptés et conservent leur type. |
| `zip` | Chaîne optionnelle jusqu’à 10 caractères. Envoyez des codes postaux tels que `01001` comme chaînes, y compris dans JSON. |
| `receiver` | Valeur facultative `self` ou `other`. L’absence de valeur reste compatible avec les anciens formulaires. |
| `first_name`, `last_name`, `phone` | Obligatoires lors de la validation finale si `receiver=other`, facultatifs sinon. Les noms acceptent jusqu’à 255 caractères et le téléphone jusqu’à 32, séparateurs usuels compris. |
| `middle_name` | Texte Unicode en option jusqu’à 255 caractères. |

Le widget standard exige toujours la ville et la rue via l’attribut HTML `required`. Côté serveur, les champs d’adresse restent facultatifs pour les anciennes intégrations. L’événement de validation de la commande permet d’ajouter des exigences plus strictes. Une mise à jour par étapes permet de choisir d’abord un autre destinataire. Si ce choix est explicite, la validation finale exige ses coordonnées complètes. Le widget rétablit le choix et les coordonnées transmis. La valeur non vide `self` du bouton radio n’affiche pas les coordonnées d’un tiers et ne les rend pas obligatoires.

Respectez les formats de date et d’heure suivants.

| Champ | Nouveau format | Ancien format accepté |
| --- | --- | --- |
| `date` | `YYYY-MM-DD` | `YYYY-MM-DD HH:mm` |
| `time` | `HH:mm` | `YYYY-MM-DD HH:mm` |
| `datetime` | `YYYY-MM-DDTHH:mm` | `YYYY-MM-DD HH:mm` |

Les dates et heures sont locales. Aucune conversion de fuseau horaire, déduction de décalage, combinaison automatique ou modification du format n’a lieu lors de l’enregistrement. Les valeurs vides et null sont acceptées. Les dates inexistantes, heures invalides, textes libres et décalages horaires sont rejetés.

Le widget utilise en priorité les champs d’adresse du coursier fournis explicitement, y compris les valeurs vides et null, puis les anciens champs `recipient_region`, `recipient_city`, `recipient_street`, `recipient_build`, `recipient_room`, `recipient_zip` et enfin `user.address`. Les anciennes clés conservent leur nom dans les commandes. Les champs de profil `country/state/city/street/build/room/zip` sont aussi pris en charge. Le calcul du tarif par ville suit le même ordre (champ actuel, ancien champ, profil). Effacer explicitement la ville de livraison empêche la reprise de la ville du profil.

Chaque champ du widget standard possède une règle de validation, y compris le pays, la région, le code postal, le destinataire et le téléphone. Les messages de validation du setter reprennent les noms des champs entre crochets, par exemple `delivery[courier][time]` et `user[address][zip]`. Une adresse acceptée passe par la projection protégée des données de livraison, la session et l’enregistrement final de la commande. Les données rejetées ne modifient pas la commande en cours. Les anciennes commandes ne sont pas réécrites. Mettez à jour séparément les versions personnalisées du widget pour rétablir les nouveaux champs et le choix du destinataire.

## Voir aussi

- [Modes de paiement](payments/methods.md)
- [Événements](events.md)
- [Paramètres](settings.md)
