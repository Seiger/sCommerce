# Widgets de livraison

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
        return 50.00; // Montant fixe ou calcul personnalisé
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

### Exemple d’intégration Nova Poshta

Exemple d’emplacement : `core/custom/packages/seiger/views/sCommercePro/Delivery/nova_post.blade.php`

Le modèle propose les éléments suivants.
- Saisie automatique du nom de la ville via l’API de Nova Poshta
- Sélection de l’agence selon la ville
- Champs de coordonnées du destinataire
- Exemple d’intégration de JavaScript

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
4. **Vérifiez la présence des paramètres** en vous assurant que les clés existent dans `$settings`.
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

## Voir aussi

- [Modes de paiement](payments/methods.md)
- [Événements](events.md)
- [Paramètres](settings.md)
