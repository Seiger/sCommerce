# Widgets de livraison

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

2. **Vues personnalisées des paquets**
   ```
   core/custom/packages/seiger/scommerce/views/delivery/{delivery-name}.blade.php
   ```

3. **Fournisseur par défaut** (priorité la plus faible)
   ```
   core/vendor/seiger/scommerce/views/delivery/{delivery-name}.blade.php
   ```

Cela vous permet de passer outre tout modèle de livraison en le recopiant simplement à un endroit prioritaire.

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
        return 50.00; // Fixed cost or custom calculation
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

### Exemple d'intégration Nova Poshta

Exemple d'emplacement : `core/custom/packages/seiger/scommerce/views/delivery/nova-poshta.blade.php`

Caractéristiques:
- Ville automatique via Nova Poshta API
- Sélection d'entrepôts basée sur la ville
- Champs d'information des bénéficiaires
- Exemple d'intégration de JavaScript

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
4. **Vérifier les paramètres** – Vérifiez la présence de la clé dans `$settings` avant de l’utiliser.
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

## Voir aussi

- [Modes de paiement](payments/methods.md)
- [Événements](events.md)
- [Paramètres](settings.md)
