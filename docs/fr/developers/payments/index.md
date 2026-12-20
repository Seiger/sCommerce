---
id: payments
title: Paiements
sidebar_position: 13
---

# Créer des modes de paiement personnalisés

Le [contrat de remboursement](refunds.md) décrit l’association des comptes, les paiements mixtes, les réservations et l’API côté serveur pour les remboursements externes.

Ce guide explique comment étendre les fonctions de paiement de sCommerce pour intégrer une passerelle de votre choix ou mettre en œuvre votre propre logique de paiement.

## Aperçu général

L’architecture de paiement de sCommerce permet de réaliser les opérations suivantes.

- Intégrer des passerelles de paiement externes (Stripe, PayPal, LiqPay, etc.)
- Implémenter une logique de paiement personnalisée
- Configurer les identifiants et paramètres de paiement via le panneau d’administration
- Prendre en charge plusieurs environnements (test et production)
- Gérer la validation et le traitement des paiements
- Afficher des boutons et formulaires de paiement personnalisés

## Architecture des modes de paiement

### Composants principaux

1. **`PaymentMethodInterface`** - Définit les méthodes requises pour toutes les intégrations de paiement
2. **`BasePaymentMethod`** - Classe de base abstraite offrant des fonctionnalités communes
3. **`sPaymentMethod`** - Modèle de base de données pour stocker la configuration du paiement
4. **`sCheckout`** - Service d’enregistrement et d’utilisation des moyens de paiement

### Cycle de vie d’un mode de paiement

```
Enregistrement → Configuration → Validation → Traitement → Finalisation
```

## Créer un mode de paiement

### Étape 1. Créer la classe du mode de paiement

Chaque mode de paiement doit hériter de `BasePaymentMethod` et implémenter `PaymentMethodInterface`.

**Exemple de paiement simple en espèces**

```php
<?php namespace Seiger\sCommerce\Payment;

use Seiger\sCommerce\Payment\BasePaymentMethod;

/**
 * Paiement en espèces
 *
 * Mode de paiement simple en espèces, par exemple à la livraison.
 */
class CashPayment extends BasePaymentMethod
{
    /**
     * Renvoyer le nom unique du mode de paiement.
     *
     * Ce nom sert d’identifiant dans le système.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'cash';
    }

    /**
     * Renvoyer le libellé du mode de paiement dans le gestionnaire.
     *
     * Ce libellé figure dans la liste des modes de paiement.
     *
     * @return string
     */
    public function getType(): string
    {
        $title = __('sCommerce::global.cash');
        $title = str_contains($title, '::') ? 'Cash' : $title;
        return "<b>" . $title . "</b> (cash)";
    }

    /**
     * Vérifier les données de paiement.
     *
     * Renvoyer true si les données sont valides.
     *
     * @param array $data
     * @return bool
     */
    public function validatePayment(array $data): bool
    {
        return true; // Aucune vérification requise pour les espèces.
    }

    /**
     * Définir les champs des identifiants d’accès dans le gestionnaire.
     *
     * Renvoyer un tableau vide si aucun identifiant n’est requis.
     *
     * @return array
     */
    public function defineCredentials(): array
    {
        return [];
    }

    /**
     * Définir les champs de configuration dans le gestionnaire.
     *
     * Ces champs figurent dans la configuration du mode de paiement.
     *
     * @return array
     */
    public function defineSettings(): array
    {
        return [
            'message' => [
                'label' => __('sCommerce::global.message'),
                'fields' => [
                    'info' => [
                        'type' => 'text',
                        'label' => '',
                        'name' => 'info',
                        'value' => $this->getSettings()['info'] ?? '',
                        'placeholder' => __('sCommerce::global.info_message'),
                    ],
                ],
            ],
        ];
    }

    /**
     * Générer le code HTML du bouton de paiement.
     *
     * Renvoyer le code HTML du bouton à afficher dans la boutique.
     *
     * @param int|string|array $data Identifiant, clé ou tableau de données de la commande
     * @return string
     */
    public function payButton(int|string|array $data): string
    {
        return ''; // Aucun bouton requis pour les espèces.
    }

    /**
     * Traiter le paiement.
     *
     * Cette méthode est appelée lors du traitement du paiement.
     * Renvoyer true en cas de succès, false en cas d’échec ou un tableau de données complémentaires, par exemple l’URL de redirection.
     *
     * @param array $data
     * @return bool|array
     */
    public function processPayment(array $data): bool|array
    {
        return true; // Accepter la commande. Enregistrer l’encaissement séparément.
    }
}
```

### Étape 2. Intégrer une passerelle à un mode de paiement avancé

**Exemple d’intégration de la passerelle Stripe**

```php
<?php namespace YourNamespace\Payment;

use Seiger\sCommerce\Payment\BasePaymentMethod;

/**
 * Intégration de la passerelle de paiement Stripe
 */
abstract class StripePayment extends BasePaymentMethod
{
    public function getName(): string
    {
        return 'stripe';
    }

    public function getType(): string
    {
        return "<b>Stripe</b> (stripe)";
    }

    /**
     * Définir les champs des identifiants d’accès. Veillez à les stocker de manière sécurisée dans votre intégration.
     * Il s’agit généralement de clés d’API et de secrets.
     */
    public function defineCredentials(): array
    {
        return [
            'api_keys' => [
                'label' => __('sCommerce::global.api_keys'),
                'fields' => [
                    'publishable_key' => [
                        'type' => 'text',
                        'label' => __('sCommerce::global.publishable_key'),
                        'name' => 'publishable_key',
                        'value' => $this->credentials['publishable_key'] ?? '',
                        'placeholder' => 'pk_test_...',
                    ],
                    'secret_key' => [
                        'type' => 'password',
                        'label' => __('sCommerce::global.secret_key'),
                        'name' => 'secret_key',
                        'value' => $this->credentials['secret_key'] ?? '',
                        'placeholder' => 'sk_test_...',
                    ],
                    'webhook_secret' => [
                        'type' => 'password',
                        'label' => __('sCommerce::global.webhook_secret'),
                        'name' => 'webhook_secret',
                        'value' => $this->credentials['webhook_secret'] ?? '',
                        'placeholder' => 'whsec_...',
                    ],
                ],
            ],
        ];
    }

    /**
     * Définir les paramètres du mode de paiement.
     * Ces options permettent de configurer le mode de paiement.
     */
    public function defineSettings(): array
    {
        return [
            'general' => [
                'label' => __('sCommerce::global.general_settings'),
                'fields' => [
                    'capture_method' => [
                        'type' => 'select',
                        'label' => __('sCommerce::global.capture_method'),
                        'name' => 'capture_method',
                        'value' => $this->getSettings()['capture_method'] ?? 'automatic',
                        'options' => [
                            'automatic' => __('sCommerce::global.automatic'),
                            'manual' => __('sCommerce::global.manual'),
                        ],
                    ],
                    'save_cards' => [
                        'type' => 'checkbox',
                        'label' => __('sCommerce::global.save_cards'),
                        'name' => 'save_cards',
                        'value' => $this->getSettings()['save_cards'] ?? 0,
                    ],
                    'description' => [
                        'type' => 'textarea',
                        'label' => __('sCommerce::global.statement_descriptor'),
                        'name' => 'statement_descriptor',
                        'value' => $this->getSettings()['statement_descriptor'] ?? '',
                        'placeholder' => 'Achat en boutique',
                    ],
                ],
            ],
        ];
    }

    /**
     * Définir les modes de fonctionnement disponibles pour ce moyen de paiement.
     * Les modes habituels sont 'test' et 'production'.
     */
    public function defineAvailableModes(): array
    {
        return [
            'test' => __('sCommerce::global.test_mode'),
            'production' => __('sCommerce::global.production_mode'),
        ];
    }

    public function validatePayment(array $data): bool
    {
        return !empty($data['order']);
    }

    public function payButton(int|string|array $data): string
    {
        $order = \Seiger\sCommerce\Payment\PaymentView::order($data, $this->getIdentifier());
        if (!$order || \Seiger\sCommerce\Payment\PaymentView::data($order, $this) === null) {
            return '';
        }

        return \Seiger\sCommerce\Payment\PaymentView::action($order, $this);
    }

    abstract public function processPayment(array $data): array|bool;
}
```

Cet exemple abstrait illustre la configuration et l’affichage en lecture seule. Implémentez `processPayment()` dans une classe concrète.

Utilisez le montant, la devise et l’environnement enregistrés. Réservez la tentative avant d’appeler le prestataire et réutilisez la même clé d’idempotence en cas de nouvel essai. Inscrivez uniquement un résultat vérifié au registre.

### Étape 3. Enregistrer le mode de paiement

Implémentez `PaymentMethodInterface`. Dans les paramètres de paiement, lancez **Enregistrer les méthodes disponibles** avec le droit `scommerce_payments_manage`. Configurez et activez l’instance dans `s_payment_methods` via le gestionnaire. L’ouverture de la liste n’enregistre aucune méthode.

## Référence de l’interface des modes de paiement

### Méthodes requises

#### `getName(): string`

Renvoie l’identifiant unique du mode de paiement.

```php
public function getName(): string
{
    return 'stripe'; // Doit être unique
}
```

#### `getType(): string`

Renvoie le nom à afficher dans le panneau d’administration.

```php
public function getType(): string
{
    return "<b>Stripe</b> (stripe)";
}
```

#### `getIdentifier(): string`

Retourne le nom et l’identifiant combinés (automatiquement gérés par `BasePaymentMethod`).

#### `validatePayment(array $data): bool`

Valide les données de paiement avant le traitement.

```php
public function validatePayment(array $data): bool
{
    return !empty($data['order']);
}
```

#### `processPayment(array $data): array|bool`

Traite le paiement. Renvoyez `true` ou `false`, ou un tableau détaillant le résultat.

Depuis la version 1.4.0, `$data['checkout_context']` contient le contexte vérifié de la commande, transmis lors du passage de commande et par les liens de paiement qui fournissent `order`. Utilisez les identifiants de test si `environment` vaut `test` et les identifiants de production dans les autres cas. Ne vous fiez jamais à l’utilisateur actuel ni aux données de la requête pour faire ce choix. Voir [Contexte de commande vérifié](../events.md#contexte-de-commande-vérifié).

```php
public function processPayment(array $data): array|bool
{
    return [
        'success' => true,
        'transaction_id' => '...',
        'redirect_url' => '...',
    ];
}
```

#### `payButton(int|string|array $data): string`

N’affichez les informations que pour une commande enregistrée à laquelle le visiteur a accès. Une indication de recherche ne donne aucun droit à un invité. Voir les règles d’affichage ci-dessous.

```php
public function payButton(int|string|array $data): string
{
    $order = \Seiger\sCommerce\Payment\PaymentView::order($data, $this->getIdentifier());
    if (!$order || ($stored = \Seiger\sCommerce\Payment\PaymentView::data($order, $this)) === null) {
        return '';
    }
    // Cette vue ne doit ni appeler le prestataire ni modifier la commande.
    return view('payment.instructions', ['order' => $stored])->render();
}
```

#### `defineCredentials(): array`

Définit les champs d’identification (clés API, secrets) à configurer dans le panneau d’administration.

```php
public function defineCredentials(): array
{
    return [
        'api_keys' => [
            'label' => 'Clés d’API',
            'fields' => [
                'api_key' => [
                    'type' => 'password',
                    'label' => 'Clé d’API',
                    'name' => 'api_key',
                    'value' => $this->credentials['api_key'] ?? '',
                ],
            ],
        ],
    ];
}
```

Lorsque le gestionnaire enregistre la méthode, sCommerce appelle `prepareCredentials(array $data): string` et stocke le JSON. `BasePaymentMethod` l’implémente déjà et ne conserve que les champs déclarés dans `defineCredentials()`. Une classe qui n’étend pas `BasePaymentMethod` doit également fournir cette méthode, bien que `PaymentMethodInterface` ne la déclare pas dans 1.x.

Les identifiants sont stockés dans `s_payment_methods.credentials`. Depuis la version 1.3.15, la migration `2026_10_20_000001_rename_payment_method_credentials_column` renomme l’ancienne colonne dont le nom commençait par la lettre cyrillique U+0441. Utilisez `sPaymentMethod::CREDENTIALS` pour lire et écrire les identifiants via le modèle. Avant comme après la migration, le modèle associe les deux graphies à la colonne existante. Déployez le code mis à jour avant de lancer la migration. Après la migration, les requêtes SQL directes et l’ancien code qui contourne le modèle doivent utiliser le nouveau nom de colonne. Si les deux colonnes existent déjà, la migration copie les valeurs uniquement dans les champs `credentials` vides. En cas de valeurs différentes, elle conserve l’ancienne colonne et consigne les ID des modes de paiement concernés pour vous permettre de résoudre le conflit manuellement.

#### `defineSettings(): array`

Définit les champs de configuration dans le panneau d’administration.

```php
public function defineSettings(): array
{
    return [
        'options' => [
            'label' => 'Options',
            'fields' => [
                'auto_capture' => [
                    'type' => 'checkbox',
                    'label' => 'Capture automatique',
                    'name' => 'auto_capture',
                    'value' => $this->getSettings()['auto_capture'] ?? 1,
                ],
            ],
        ],
    ];
}
```

#### `defineAvailableModes(): array`

Définit les modes disponibles (test/production).

```php
public function defineAvailableModes(): array
{
    return [
        'test' => 'Mode test',
        'production' => 'Mode production',
    ];
}
```

## Types de champs pour la configuration

### Champ de texte

```php
[
    'type' => 'text',
    'label' => 'Libellé',
    'name' => 'field_name',
    'value' => $this->settings['field_name'] ?? '',
    'placeholder' => 'Saisissez une valeur',
]
```

### Champ de mot de passe

```php
[
    'type' => 'password',
    'label' => 'Clé secrète de l’API',
    'name' => 'api_secret',
    'value' => $this->credentials['api_secret'] ?? '',
]
```

### Zone de texte

```php
[
    'type' => 'textarea',
    'label' => 'Description',
    'name' => 'description',
    'value' => $this->settings['description'] ?? '',
    'rows' => 5,
]
```

### Case à cocher

```php
[
    'type' => 'checkbox',
    'label' => 'Activer la fonctionnalité',
    'name' => 'feature_enabled',
    'value' => $this->settings['feature_enabled'] ?? 0,
]
```

### Liste déroulante

```php
[
    'type' => 'select',
    'label' => 'Choisir une option',
    'name' => 'option',
    'value' => $this->settings['option'] ?? 'default',
    'options' => [
        'option1' => 'Option 1',
        'option2' => 'Option 2',
    ],
]
```

### Sélection multiple

Les valeurs sélectionnées sont enregistrées sous forme de liste. Terminez `name` par `[]`.

```php
[
    'type' => 'multiselect',
    'label' => 'Statuts de commande',
    'name' => 'statuses[]',
    'value' => $this->getSettings()['statuses'] ?? [],
    'options' => \Seiger\sCommerce\Models\sOrder::listOrderStatuses(),
]
```

## Enregistrement des paiements (API du registre)

Chaque paiement d’une commande correspond à une ligne du registre des paiements (`s_order_payments`). sCommerce calcule `s_orders.payment_status` à partir du registre. Ne modifiez jamais ce champ directement. Utilisez `Seiger\sCommerce\Payment\PaymentFlow` pour enregistrer les résultats des paiements.

```php
use Seiger\sCommerce\Payment\LedgerEntry;
use Seiger\sCommerce\Payment\PaymentFlow;

$flow = new PaymentFlow();

// Forme générale avec un appel par mouvement de fonds et par changement de statut.
$result = $flow->record($order, new LedgerEntry(
    kind: 'final',               // deposit | final | manual | refund
    status: 'captured',          // voir le tableau des statuts ci-dessous
    amount: 49.90,               // montant positif, égal à la somme restituée en cas de remboursement
    currency: 'EUR',             // doit correspondre à $order->currency
    provider: 'mypsp-live',      // espace de noms du compte et de l’environnement du prestataire
    providerRef: 'pay_123',      // identifiant du paiement, du remboursement ou du débit chez le prestataire
    metadata: ['event_id' => 'evt_456'],
));

// Méthodes raccourcies.
$flow->recordAuthorized($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordCaptured($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordFailed($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordCanceled($order, 'mypsp-live', 'pay_123');
$flow->recordRefunded($order, 10.00, 'EUR', 'mypsp-live', 're_789', 'pay_123');
$flow->recordDisputed($order, 'mypsp-live', 'pay_123');

$summary = $flow->summary($order); // totaux en unités monétaires minimales et statut de paiement calculé
```

`record()` renvoie un `LedgerResult` avec `payment` (la ligne), `created`, `changed` et `previousStatus`. `recordCaptured()` conserve son ancienne signature et renvoie le numéro de séquence de paiement.

### Statuts

| Statut | Signification |
|---|---|
| `pending` | Paiement lancé, résultat en attente |
| `authorized` | Fonds réservés, pas encore débités |
| `captured` | Fonds reçus |
| `failed`, `rejected`, `expired`, `canceled` | Aucun encaissement |
| `refunded`, `partially_refunded` | Pour une ligne `refund`, fonds remboursés. Pour une ligne de paiement, ancien changement manuel dans le gestionnaire |
| `disputed` | Le client a contesté le paiement |

### Idempotence et changements d’état

Chaque ligne est identifiée par la paire `(provider, providerRef)`. Vous pouvez répéter un appel avec la même paire en toute sécurité.

- le même statut ne change rien et n’envoie aucun événement ;
- un changement d’état autorisé met à jour la ligne existante ;
- une modification qui n’est pas autorisée (par exemple un `failed` tardif après `captured`) est ignorée et enregistrée comme avertissement ;
- la réutilisation de la paire avec une autre commande, un autre type, montant ou paiement d’origine pour un remboursement, ou une autre devise, lève `LedgerConflictException` ;
- une devise différente de celle de la commande lève `InvalidArgumentException`.

| De → vers | `authorized` | `captured` | `failed`, `rejected`, `expired`, `canceled` | `refunded`, `partially_refunded` | `disputed` |
|---|---|---|---|---|---|
| `pending` | oui | oui | oui | lignes de remboursement uniquement | non |
| `authorized` | – | oui | oui | non | non |
| `captured` | non | – | non | formulaire du gestionnaire uniquement | oui |
| `disputed` | non | oui (litige gagné) | non | oui (litige perdu) | – |
| `failed`, `rejected`, `expired`, `canceled` | non | oui (succès tardif) | – | non | non |

Les lignes de remboursement commencent au statut `pending` ou `refunded` et ne passent jamais à `authorized` ou `captured`. Les méthodes `recordCanceled()` et `recordDisputed()` modifient une ligne existante. Si la référence est inconnue, elles lèvent `OutOfBoundsException`. Renvoyez alors au prestataire une erreur qui déclenchera une nouvelle tentative.

Sans `providerRef`, chaque appel insère une nouvelle ligne. Utilisez-le uniquement pour les entrées manuelles.

### Choisir `provider` et `providerRef`

- `provider` est une clé en minuscules de 32 caractères maximum (`a-z`, `0-9`, `_ . : -`). Utilisez une clé distincte par compte de prestataire de services de paiement (PSP) et par environnement, par exemple `mypsp-live` et `mypsp-test`, pour éviter les conflits entre identifiants identiques en test et en production.
- `providerRef` désigne le mouvement de fonds chez le PSP (ID d’intention de paiement, de débit, de transaction ou de remboursement). Réutilisez-le pour chaque mise à jour du statut du paiement. N’utilisez pas l’ID de l’événement du webhook, car un paiement peut générer plusieurs événements. Conservez leurs ID dans `metadata` si nécessaire.
- Pour un remboursement, transmettez le `providerRef` du paiement initial dans `parentProviderRef`. La commande, la devise et le prestataire doivent être identiques.

### Métadonnées

`metadata` est enregistré sous forme d’objet JSON de 64 Ko maximum. La clé `_ledger` est réservée. sCommerce y conserve le paiement d’origine du remboursement, le contexte de la portée des événements (source, acteur, corrélation, causalité, acteur de l’intégration) et l’historique des statuts. Les clés existantes sont conservées lors d’un changement de statut.

Renseignez `environment` (`live` ou `test`) avec l’environnement de l’événement du PSP. Si cette clé est présente et diffère de [l’environnement de la commande](../events.md#contexte-de-commande-vérifié), `record()` lève `InvalidArgumentException`. Un paiement de test ne peut donc jamais marquer une commande réelle comme payée.

### État du paiement de la commande

Lors de la synchronisation, sCommerce calcule `payment_status` dans la devise de la commande. Si le statut change, l’enregistrement du modèle déclenche `sCommerce.OrderPaymentStatusChanged`.

- Les fonds reçus comprennent les lignes de paiement aux statuts `captured`, `disputed`, `refunded` et `partially_refunded`.
- Les fonds remboursés comprennent les lignes `refund` et les anciennes lignes de paiement au statut `refunded`.
- Tout paiement contesté fait passer la commande au statut `disputed`.
- Après un [changement de devise](../currencies.md), les paiements conservent leur montant et leur devise d’origine. `PaymentFlow::summarize()` regroupe les écritures par devise et arrondit les encaissements nets de remboursements une seule fois par groupe. Les taux de `manager_info.payment_exchange` restent applicables si la boutique change ses taux. Les écritures en devises sans taux enregistré sont exclues du calcul. Leurs codes figurent dans `ignoredCurrencies`.

Si le gestionnaire marque un paiement comme partiellement remboursé sans enregistrer le montant du remboursement, la commande apparaît comme partiellement remboursée, sans changement des totaux.

Si des paiements existent, sCommerce recalcule le statut après l’enregistrement d’un changement de total ou de devise. Pour une commande payée, une hausse peut laisser un solde à régler et une baisse créer un trop-perçu. La modification des articles conserve les frais de livraison et les autres suppléments. Si le gestionnaire fixe aussi le statut manuellement et indique un motif, sCommerce omet ce recalcul pour cet enregistrement. Utilisez **Enregistrer un paiement** pour saisir le montant réellement reçu.

Le registre déclenche `sCommerce.PaymentRecorded` et `sCommerce.PaymentStatusChanged` (voir [Événements](../events.md)).

## Webhooks

### URL de rappel

sCommerce reçoit les callbacks des prestataires sur une route intégrée.

```php
route('payment.callback', ['method' => 'mypsp']);                                  // /payment-callback/mypsp
route('payment.callback.identified', ['method' => 'mypsp', 'identifier' => 'eu']); // /payment-callback/mypsp/eu
```

Si plusieurs instances de la même classe de paiement utilisent des identifiants différents, par exemple pour deux comptes, utilisez l’URL avec identifiant. Elle cible uniquement la ligne correspondante. Dans le mode de paiement, `sCommerce::paymentCallbackUrl($this)` renvoie l’URL à afficher dans les paramètres ou à communiquer au prestataire. Les routes ne vérifient pas le jeton CSRF. Le mode de paiement doit donc authentifier lui-même chaque requête.

Les modes désactivés reçoivent toujours les callbacks, car les prestataires continuent à signaler les remboursements et les litiges liés aux paiements antérieurs.

### Implémentation de `WebhookPaymentMethodInterface`

Implémentez `Seiger\sCommerce\Interfaces\WebhookPaymentMethodInterface`.

- `matchesWebhook(Request $request): bool` intervient si l’URL ne précise pas le mode de paiement. Limitez le coût de ce traitement et évitez tout effet de bord.
- `handleWebhook(Request $request): Response` vérifie la requête, inscrit le résultat au registre et renvoie la réponse attendue par le prestataire.

Le traitement s’exécute dans une portée d’événements dont la source est `payment_callback`. Cet exemple complet illustre le cas d’un prestataire qui signe le corps JSON avec HMAC-SHA256.

```php
<?php namespace EvolutionCMS\Main\Payment;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Seiger\sCommerce\Interfaces\WebhookPaymentMethodInterface;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Payment\BasePaymentMethod;
use Seiger\sCommerce\Payment\LedgerConflictException;
use Seiger\sCommerce\Payment\PaymentFlow;
use Symfony\Component\HttpFoundation\Response;

class ExamplePspPayment extends BasePaymentMethod implements WebhookPaymentMethodInterface
{
    public function getName(): string
    {
        return 'examplepsp';
    }

    public function getType(): string
    {
        return '<b>Example PSP</b> (examplepsp)';
    }

    public function validatePayment(array $data): bool
    {
        return true;
    }

    public function processPayment(array $data): array|bool
    {
        // Créez ici le paiement chez le prestataire et transmettez $data['identifier'] sous la clé order_key des métadonnées.
        return ['success' => true];
    }

    public function payButton(int|string|array $data): string
    {
        return '';
    }

    public function defineCredentials(): array
    {
        return [
            'keys' => [
                'label' => 'Clés',
                'fields' => [
                    'webhook_secret' => [
                        'type' => 'password',
                        'label' => 'Secret du webhook',
                        'name' => 'webhook_secret',
                        'value' => $this->credentials['webhook_secret'] ?? '',
                    ],
                ],
            ],
        ];
    }

    public function defineSettings(): array
    {
        return [];
    }

    public function matchesWebhook(Request $request): bool
    {
        return $request->headers->has('X-Example-Signature');
    }

    public function handleWebhook(Request $request): Response
    {
        $secret = (string)($this->credentials['webhook_secret'] ?? '');
        $payload = $request->getContent();
        $signature = (string)$request->header('X-Example-Signature', '');
        if ($secret === '' || !hash_equals(hash_hmac('sha256', $payload, $secret), $signature)) {
            return response('INVALID SIGNATURE', 400);
        }

        $event = json_decode($payload, true);
        if (!is_array($event)) {
            return response('INVALID PAYLOAD', 400);
        }

        // La clé de commande est l’identifiant aléatoire que sCommerce génère pour les prestataires de paiement.
        $order = sOrder::query()->where('identifier', (string)($event['order_key'] ?? ''))->first();
        if (!$order) {
            return response('UNKNOWN ORDER', 200); // Une nouvelle tentative serait inutile.
        }

        $flow = new PaymentFlow();
        $provider = $this->getName() . '-' . (!empty($event['livemode']) ? 'live' : 'test');
        $amount = ((int)($event['amount'] ?? 0)) / 100;
        $currency = strtoupper((string)($event['currency'] ?? ''));
        $paymentId = (string)($event['payment_id'] ?? '');
        $metadata = ['event_id' => (string)($event['id'] ?? '')];

        try {
            match ($event['type'] ?? '') {
                'payment.authorized' => $flow->recordAuthorized($order, 'final', $amount, $currency, $provider, $paymentId, $metadata),
                'payment.succeeded' => $flow->recordCaptured($order, 'final', $amount, $currency, $provider, $paymentId, $metadata),
                'payment.failed' => $flow->recordFailed($order, 'final', $amount, $currency, $provider, $paymentId, $metadata),
                'payment.canceled' => $flow->recordCanceled($order, $provider, $paymentId, $metadata),
                'refund.succeeded' => $flow->recordRefunded($order, $amount, $currency, $provider, (string)$event['refund_id'], $paymentId, $metadata),
                'dispute.created' => $flow->recordDisputed($order, $provider, $paymentId, $metadata),
                default => null,
            };
        } catch (LedgerConflictException|\InvalidArgumentException $e) {
            // Erreur permanente. Consigner l’erreur pour vérification manuelle et empêcher toute nouvelle tentative du prestataire.
            Log::channel('scommerce')->error('Example PSP webhook rejected', ['event_id' => $metadata['event_id'], 'error' => $e->getMessage()]);
            return response('REJECTED', 200);
        } catch (\OutOfBoundsException) {
            // Le paiement n’est pas encore enregistré. Demander au prestataire de réessayer plus tard.
            return response('RETRY', 503);
        }

        return response('OK', 200);
    }
}
```

### Idempotence et nouvelles tentatives

Les prestataires peuvent renvoyer des callbacks ou les transmettre dans le désordre. Comme `record()` est idempotent pour la paire `(provider, providerRef)`, un callback répété ne change rien. Renvoyez une réponse 2xx pour les doublons et pour les requêtes qu’une nouvelle tentative ne pourrait pas corriger. Réservez les réponses 5xx aux problèmes temporaires. Le répartiteur renvoie `500 CALLBACK ERROR` si le gestionnaire du webhook lève une exception.

N’écrivez jamais `s_orders.payment_status` ou d’autres colonnes de commande à partir d’un webhook : enregistrez le paiement et laissez sCommerce déterminer l’état de la commande.

### Anciens gestionnaires

Les classes qui définissent `handleWebhook()` sans paramètres ou les méthodes de correspondance `canHandleWebhook()`, `matchWebhook()` ou `webhookMatches()` continuent de fonctionner. sCommerce consigne un avertissement d’obsolescence une fois par requête. La détection intégrée des signatures Stripe, WayForPay et Portmone reste active tant que `basic.legacy_webhook_signatures` vaut `1` (valeur par défaut dans la branche 1.x). Elle sera supprimée dans la version 2.0.

### Écouter les résultats

Utilisez `sCommerce.PaymentRecorded`, `sCommerce.PaymentStatusChanged` et `sCommerce.OrderPaymentStatusChanged` pour réagir aux paiements (voir [Événements](../events.md)).

## Opérations de paiement dans le gestionnaire

Depuis la version 1.4.0, le panneau **Paiements** de la commande affiche les écritures du registre. Les interfaces facultatives permettent d’ajouter les boutons **Encaisser**, **Rembourser** et **Annuler**. Implémentez uniquement les opérations prises en charge par le prestataire.

| Interface | Méthode | Bouton affiché pour |
|---|---|---|
| `CapturablePaymentMethodInterface` | `capture(sOrder, sOrderPayment, ?float $amount, string $idempotencyKey)` | Lignes `authorized`. `$amount` vaut `null` pour encaisser la totalité du montant autorisé |
| `RefundablePaymentMethodInterface` | `refund(sOrder, sOrderPayment, float $amount, string $reason, string $idempotencyKey)` | Lignes `captured` avec un solde remboursable |
| `CancelablePaymentMethodInterface` | `cancel(sOrder, sOrderPayment, string $reason, string $idempotencyKey)` | Lignes `pending` et `authorized` |

Les interfaces se trouvent dans `Seiger\sCommerce\Interfaces` et étendent `PaymentMethodInterface`. Chaque méthode renvoie un objet `Seiger\sCommerce\Payment\PaymentOperationResult`.

```php
new PaymentOperationResult(
    outcome: 'succeeded',      // succeeded | pending | failed
    providerRef: 're_789',     // identifiant du remboursement ou de la capture chez le prestataire
    message: '',               // peut être affiché au gestionnaire sans risque
    metadata: [],              // stocké avec l’écriture du registre
);
```

Le bouton apparaît uniquement si le mode de paiement implémente l’interface, si la ligne permet l’action et si le gestionnaire dispose du droit `exec_module` ainsi que de l’autorisation correspondante (`scommerce_payment_capture`, `scommerce_payment_refund` ou `scommerce_payment_cancel`). La migration crée ces autorisations et les attribue au rôle administrateur. Les lignes des modes dépourvus de ces interfaces s’affichent en lecture seule.

```php
use Seiger\sCommerce\Interfaces\RefundablePaymentMethodInterface;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Models\sOrderPayment;
use Seiger\sCommerce\Payment\BasePaymentMethod;
use Seiger\sCommerce\Payment\PaymentOperationResult;

class MyPspPayment extends BasePaymentMethod implements RefundablePaymentMethodInterface
{
    // getName(), processPayment() et les autres méthodes sont omises.

    public function supportsPartialRefund(): bool
    {
        return true;
    }

    public function refund(sOrder $order, sOrderPayment $payment, float $amount, string $reason, string $idempotencyKey): PaymentOperationResult
    {
        $response = $this->client()->refunds->create([
            'payment' => $payment->provider_ref,
            'amount' => (int)round($amount * 100),
            'reason' => $reason,
        ], ['idempotency_key' => $idempotencyKey]); // Une même clé désigne le même remboursement chez le prestataire.

        return match ($response->status) {
            'succeeded' => new PaymentOperationResult('succeeded', $response->id),
            'pending' => new PaymentOperationResult('pending', $response->id),
            default => new PaymentOperationResult('failed', $response->id, 'Le prestataire a refusé le remboursement.'),
        };
    }
}
```

sCommerce exécute l’opération en quatre étapes.

1. Il vérifie la session du gestionnaire, le jeton CSRF, les autorisations et le jeton à usage unique du formulaire (nonce) lié à la commande, au paiement et à l’action.
2. Après avoir verrouillé la commande, sCommerce vérifie la ligne et réserve le montant. Le plafond correspond au montant encaissé moins les remboursements enregistrés, en attente ou en cours. L’opération figure dans `s_payment_operations` sous la clé `{action}/{orderId}/{paymentId}/{nonce}`, qui sert aussi de `$idempotencyKey`. Le verrou est levé avant l’appel au prestataire.
3. Il enregistre le résultat via `PaymentFlow` selon les règles suivantes.
   - Pour un remboursement `succeeded`, il crée une ligne `refund` au statut `refunded`. Le champ `providerRef` contient l’identifiant du remboursement renvoyé par le prestataire et `parentProviderRef` désigne le paiement initial. Tout remboursement réussi doit renvoyer son identifiant chez le prestataire.
   - Pour un remboursement `pending`, il crée une ligne `refund` au statut `pending`. Votre webhook enregistre ensuite `refunded` (ou `failed`) avec le même `providerRef`. Sans `providerRef`, le montant reste réservé dans l’opération.
   - Pour un encaissement `succeeded`, la même ligne passe à `captured`. En cas d’encaissement partiel, son montant devient la somme encaissée et le montant autorisé est conservé dans `metadata._ledger.authorized_amount`.
   - Pour une annulation `succeeded`, la ligne passe à `canceled`.
   - Un encaissement ou une annulation au statut `pending` et tout résultat `failed` laissent les lignes du registre inchangées.
4. Un nouvel envoi du même formulaire renvoie l’opération enregistrée sans appeler le prestataire. Réutiliser le même nonce avec un montant ou un motif différent provoque un conflit et le rejet de la demande.

Si l’appel au prestataire lève une exception, par exemple un délai dépassé après envoi, l’opération passe à `unknown`. sCommerce maintient la réservation sans relancer automatiquement l’appel. Implémentez `PaymentOperationLookupInterface::findPaymentOperation(PaymentOperationRequest $request)` pour interroger le prestataire par clé d’idempotence. Renvoyez le résultat ou `null` uniquement si le prestataire n’a certainement pas reçu la demande. Elle est alors renvoyée avec la même clé. Toutes les 15 minutes, la tâche masquée sTask **Rapprochement des paiements** vérifie les opérations inconnues et finalise celles en attente à partir du registre.

Si un mode de paiement dispose déjà de son propre stockage persistant des opérations (par exemple un paquet d’intégration financière), il implémente plutôt `DelegatedPaymentOperationsInterface`. sCommerce effectue alors les contrôles de sécurité du gestionnaire et transmet `PaymentOperationRequest` à `runPaymentOperation()` sans créer une seconde opération. L’implémentation doit elle-même éliminer les doublons à l’aide de `idempotencyKey`, réserver le montant, déterminer l’issue des opérations incertaines et enregistrer les mouvements de fonds confirmés via `PaymentFlow`. La méthode `supportsPaymentOperation($action)` détermine les boutons à afficher.

### Encaissement partiel des produits vendus au poids

Pour les produits dont le prix final n’est connu qu’après pesée, demandez une autorisation sur un montant estimé lors du passage de commande, puis encaissez le montant réel. Si `supportsPartialCapture()` renvoie `true`, le bouton **Encaisser** s’accompagne d’un champ prérempli avec le montant autorisé, plafonné au solde dû. Ce montant doit être strictement positif et ne pas dépasser l’autorisation. La méthode `capture()` le reçoit dans `$amount` et le prestataire libère le reste de l’autorisation. Les modes qui renvoient `false` encaissent uniquement la totalité du montant autorisé. Si le prix après pesée dépasse l’autorisation, encaissez le montant autorisé puis demandez le solde via un lien de paiement (voir [Échéanciers de paiement](#échéanciers-acompte-et-solde)).

Si le prestataire signale d’abord l’encaissement par webhook, l’enregistrement suit la même règle. Un appel à `PaymentFlow::record()` avec le statut `captured`, la référence `providerRef` de l’autorisation et un montant inférieur transforme la ligne `authorized` en encaissement partiel. Une notification ultérieure répétant l’autorisation initiale est ignorée.

### Plafond d’autorisation et quantités réelles des produits vendus à la mesure

La longueur coupée ou le poids mesuré peut dépasser la quantité commandée dans la limite de la tolérance de la ligne (voir [Quantités mesurées](../measured-quantities.md#quantités-réelles)). Au montant de la commande, `sOrder::authorizationCeiling()` ajoute pour chaque ligne mesurée avec tolérance le produit du montant de la ligne par sa tolérance, arrondi au centime le plus proche, au centime supérieur en cas d’égalité (half up). Les modes de paiement avec encaissement différé peuvent demander une autorisation jusqu’à ce plafond. Cette option est facultative et les modes existants conservent leurs montants. Si la quantité réelle modifie le prix, encaissez le nouveau montant, demandez la différence à la dernière échéance ou remboursez le trop-perçu.

### Enregistrement des paiements hors ligne

Le gestionnaire enregistre les espèces et les virements sans intervention du prestataire. Pour les méthodes hors ligne qui implémentent `OfflineSettlementPaymentMethodInterface`, comme **Espèces** et **Virement bancaire**, le panneau propose deux actions.

- **Enregistrer le paiement** inscrit la somme reçue dans la limite du solde dû, avec une référence ou une note facultative. L’état est `captured` et `provider` contient le nom du mode de paiement. Le type est `deposit` si la somme tient dans l’acompte restant, sinon `final`.
- **Enregistrer le remboursement** consigne la somme rendue au client après une baisse du prix ou du poids, dans la limite des fonds reçus par cette méthode. La ligne est de type `refund` avec l’état `refunded`.

Ces deux actions exigent `scommerce_payment_record`. La référence dépend du nonce du formulaire. Un nouvel envoi ne crée pas de doublon et toute modification du montant est refusée. Le règlement automatique couvre ensuite uniquement le solde impayé.

`sCommerce::supportsIntegration('payment-capabilities')` indique si la fonctionnalité est prise en charge.

## Échéanciers (acompte et solde)

Par défaut, le montant total de la commande est débité en une seule fois. Lors du passage de commande, classique ou rapide, un écouteur `sCommerce.ResolvePaymentSchedule` peut le répartir entre plusieurs échéances avant le premier enregistrement de la commande.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolvePaymentSchedule', function (array $payload) {
    $order = $payload['order']; // objet sOrder avant enregistrement
    if (!str_starts_with((string)($order->products[0]['sku'] ?? ''), 'SRV-')) {
        return;
    }

    $deposit = round($order->cost * 0.3, 2);
    $payload['schedule'] = [
        ['kind' => 'deposit', 'amount' => $deposit, 'due' => 'checkout', 'label' => 'Acompte de réservation'],
        ['kind' => 'final', 'amount' => round($order->cost - $deposit, 2), 'due' => 'on_status:8'],
    ];
});
```

| Clé | Valeurs |
|---|---|
| `kind` | `deposit` ou `final` ; les types répétés sont autorisés |
| `amount` | Nombre strictement positif. La somme des échéances doit correspondre au montant de la commande (tolérance de 0.01) |
| `due` | `checkout`: débité au moment de la commande ; `manual`: payable par lien de paiement à tout moment ; `on_status:<int>`: payable une fois que la commande a atteint ce statut |
| `label` | Texte facultatif pour les gestionnaires et les courriels |

sCommerce vérifie l’échéancier et l’enregistre dans `payment_info.schedule` avec un identifiant stable par échéance. Un échéancier invalide interrompt le processus avant l’enregistrement de la commande ou le débit des fonds. sCommerce ne bascule jamais sur un débit du montant total.

Le montant à facturer est toujours calculé sur le serveur et transmis à `processPayment()` et `payButton()` en tant que `payment_request` :

```php
[
    'kind' => 'deposit',
    'amount' => 30.0,
    'currency' => 'EUR',
    'orderIdentifier' => 'kq3...',   // s_orders.identifier
    'scheduleItem' => '1',
    'key' => 'installment/15/1/3000', // stable pour une même commande, une même ligne et un même montant
]
```

- Lors du passage de commande, seule l’échéance prévue à `checkout` est demandée. Si la première échéance ouverte est payable plus tard, `processPayment()` n’est pas appelé.
- `sCheckout::payOrder()` exige une commande `order` enregistrée et les droits du propriétaire ou une clé opaque d’invité. Les données destinées à la passerelle proviennent du stockage. Les champs financiers envoyés par le client sont ignorés. Voir [Nouvelle tentative de paiement](../api.md#nouvelle-tentative-de-paiement-dune-commande-enregistrée).
- Quelle que soit la forme de recherche, `sCommerce::payButton()` recharge la commande, vérifie l’accès et calcule le montant dû à partir du registre. Aucune action n’est proposée pour une commande payée ou inaccessible. Les montants et le champ payment_request du tableau sont ignorés.
- Les paiements reçus, autorisés et en attente sont affectés aux échéances dans l’ordre. Pour une échéance partiellement payée, seul le solde est demandé. Un remboursement ne rouvre pas une échéance. Un nouvel encaissement exige une demande explicite.
- La dernière échéance absorbe les variations du montant après la commande. Elle correspond au montant actuel de la commande diminué des échéances précédentes. Un supplément l’augmente et un prix plus faible après pesée la réduit. Les échéances antérieures restent inchangées. Le panneau affiche le montant ajusté.
- Pour les modes qui implémentent `InstallmentPaymentMethodInterface`, `payOrder()` calcule l’échéance suivante ou le solde exact à partir du registre. Si des fonds ont été reçus ou réservés, le montant total n’est pas demandé à nouveau. Un montant partiel inconnu issu d’une ancienne version nécessite un rapprochement. Le comportement de `payButton()` est décrit séparément.

Les modes de paiement doivent confirmer qu’ils débitent `payment_request.amount` en implémentant l’interface marqueur `InstallmentPaymentMethodInterface` et enregistrer chaque paiement avec le `kind` demandé. Le passage de commande et les liens de paiement refusent les commandes avec échéancier pour les autres modes. Les modes hors ligne (espèces, virement bancaire) acceptent les échéanciers.

`PaymentFlow::summary($order)` renvoie les totaux, `outstandingMinor()` (solde dû), `overpaidMinor()` et `nextInstallment`. Avec ou sans échéancier, `PaymentSchedule::nextPayment($order, $summary)` renvoie le prochain paiement à demander. `sCommerce::supportsIntegration('payment-schedule')` indique si la fonctionnalité est prise en charge.

## Règlement hors ligne

Les paiements en espèces à la livraison et les virements bancaires peuvent être automatiquement marqués comme payés lorsque la commande atteint un statut donné. Dans les paramètres du mode **Espèces** ou **Virement bancaire**, sélectionnez les statuts dans **Marquer comme payée aux statuts suivants**, par exemple *Livrée*. Par défaut, le champ est vide et la fonctionnalité est désactivée.

Lorsque la commande utilisant cette méthode atteint l’un des états choisis, sCommerce enregistre le solde dû en un seul encaissement de type `final`.

- `provider` contient le nom du mode (`cash`, `bank_invoice`) et `providerRef` vaut `settle/{orderId}/{status}`. Un nouveau passage au même statut n’enregistre donc jamais un deuxième paiement.
- `metadata` contient `source: offline_settlement` et `trigger_status` ; les événements portent la source `offline_settlement` ;
- Seul le solde dû est enregistré, ce qui tient compte de tout acompte versé en ligne.
- rien n’est enregistré lorsque l’argent a été remboursé, qu’une opération de paiement est inachevée ou que la commande est entièrement payée ;
- Les paiements partiels saisis via **Enregistrer le paiement** sont également pris en compte.

Les commandes de test sont exclues. Le règlement a lieu une fois par opération après validation du changement d’état. La tâche **Rapprochement des paiements** reprend les règlements manqués, notamment après une erreur ou une modification directe en base. Activez cette option uniquement si aucun autre système, tel qu’un import ERP ou une intégration financière, n’enregistre les mêmes paiements.

Pour intégrer un mode hors ligne tiers, implémentez l’interface marqueur `OfflineSettlementPaymentMethodInterface` et le paramètre `settle_on_statuses`. Le trait `OfflineSettlementSettings` fournit le champ de configuration. `sCommerce::supportsIntegration('offline-settlement')` indique si la fonctionnalité est prise en charge.

## Consigne des emballages réutilisables

Depuis la version 1.4.0, un produit peut être associé à une consigne pour son emballage réutilisable, par exemple une bonbonne d’eau. La consigne s’ajoute au prix du produit, sans remise ni TVA sur la consigne. Lorsque le client rapporte des emballages vides en échange, aucune nouvelle consigne n’est facturée pour les unités échangées et le prix du produit reste inchangé.

| Opération | Montant |
|---|---|
| Eau 18.9 l, TVA comprise | 120 |
| Consigne de la bonbonne | 250 |
| À payer au premier achat | 370 |
| À payer à l’achat suivant avec échange de la bonbonne | 120 |
| Remboursement au retour définitif de la bonbonne | 250 |

### Mise en place

- Activez **Consigne des emballages réutilisables** dans **Paramètres → Produit** (`product.container_deposit_on`, désactivé par défaut). Quand l’option est désactivée, les produits n’ont pas de champ de consigne, l’onglet **Emballages** et les conditions de retour sont masqués, aucune consigne n’est facturée et `scommerce/container-exchange` renvoie `404`. Il reste possible de rembourser depuis une commande les consignes déjà facturées.
- Renseignez le champ **Consigne de l’emballage** sur la fiche produit (`s_products.deposit`, dans la devise du produit). Un écouteur `sCommerce.ResolveProductDeposit` peut renvoyer un autre montant. Voir [Événements](../events.md#scommerceresolveproductdeposit).
- Dans **Paramètres → Produit**, renseignez **Conditions de retour des emballages** avec la clause contractuelle qui définit les emballages comme réutilisables et à restituer, par exemple une clause de votre offre publique. En Ukraine, cette formulation justifie l’exclusion de la consigne de l’assiette de la TVA au titre du point 189.2 du code fiscal ukrainien. Chaque ligne avec consigne et chaque retour d’emballage conservent une copie de cette clause. Les modifications ultérieures du paramètre ne changent donc pas les enregistrements existants.

### Commande et échange

Le client déclare le nombre d’emballages vides qu’il rapporte. Cette déclaration annule la consigne avant toute vérification des emballages. Elle exige donc l’option **Les clients déclarent les emballages à échanger** (`product.container_exchange_on`, désactivée par défaut). Sinon, la route renvoie `404`, `setContainerExchange()` échoue et l’échange déclaré est ignoré. Envoyez `productId`, `optionId` et `quantity` par POST à `scommerce/container-exchange` (route `sCommerce.containerExchange`) ou appelez `sCart::setContainerExchange($productId, $optionId, $count)`. Les commandes rapides acceptent `exchange`. Le nombre d’emballages ne peut dépasser la quantité de la ligne. sCommerce ne tient pas de solde d’emballages par client. Si le livreur constate un écart, le gestionnaire corrige **Emballages à échanger** sur la ligne de commande. La consigne et le montant de la commande sont alors recalculés.

Les lignes du panier et de la commande avec consigne conservent les données suivantes.

| Clé | Signification |
|---|---|
| `deposit_unit` | Consigne par unité |
| `exchange_quantity` | Unités échangées contre des emballages vides |
| `deposit_quantity` | Unités donnant lieu à une nouvelle consigne |
| `deposit_amount` | `deposit_unit × deposit_quantity` |
| `deposit_returnable` | Toujours `true`, car l’emballage est réutilisable et peut être rapporté |
| `deposit_terms` | Conditions de retour des emballages au moment de la commande |
| `deposit_returned_quantity` | Emballages de cette ligne rapportés ultérieurement |

Le mini-panier contient `totalGoods`, `totalDeposit` et `totalSum` (montant à payer pour les produits et la consigne). Le champ `cost` de la commande inclut la consigne. La page de la commande dans le gestionnaire et le document imprimé l’affichent sous **Dont consigne des emballages**. Le document imprimé précise aussi les conditions de retour.

### Retour des emballages

Chaque retour correspond à une ligne dans `s_container_returns` (`sContainerReturn`). Elle contient le produit, la quantité, la consigne unitaire, le montant, la devise, le mode de règlement, les commandes concernées, le client, le gestionnaire et les conditions de retour. Un même formulaire envoyé plusieurs fois ne crée qu’un enregistrement.

- **Depuis une commande**, le panneau **Paiements** propose **Retourner les emballages** pour les lignes dont la consigne a été payée. La consigne et le montant de la commande diminuent. La sortie de fonds figure au registre sur une ligne `refund` avec le prestataire `container_deposit`. Les produits restent donc payés.
- **Sans commande**, l’onglet **Emballages** du module permet d’enregistrer le retour pour un client (nom, téléphone ou ID de compte) et un produit consigné ou un montant de consigne libre.
- **Remboursement en espèces**. Le client reçoit la somme en espèces. Sans commande, la ligne `s_container_returns` constitue le seul enregistrement, car le registre des paiements exige une commande.
- **Affectation au paiement d’une commande**. Indiquez l’ID de la commande. La somme y est enregistrée comme paiement `manual` avec le prestataire `container_deposit`, dans la devise de la commande et dans la limite du solde dû. Si les emballages proviennent d’une autre commande, les fonds sont transférés par une écriture `refund` sur la commande d’origine et un paiement sur la commande cible.

Les retours exigent l’autorisation `scommerce_payment_record`. `sCommerce::supportsIntegration('container-deposit')` indique si la fonctionnalité est prise en charge.

## Tester les modes de paiement

### Tests unitaires

```php
<?php namespace Tests\Unit\Payment;

use Tests\TestCase;
use YourNamespace\Payment\StripePayment;
use Seiger\sCommerce\Models\sOrder;

class StripePaymentTest extends TestCase
{
    public function test_payment_validation(): void
    {
        $payment = $this->getMockBuilder(StripePayment::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['processPayment'])
            ->getMock();

        $this->assertTrue($payment->validatePayment(['order' => 'example-key']));
        $this->assertFalse($payment->validatePayment([]));
    }
}
```

## Meilleures pratiques

### 1. **Sécurité**
- Stockez les clés d’API dans le champ `credentials` et veillez à les chiffrer dans la base de données.
- N’exposez jamais les clés secrètes dans le code côté client.
- Vérifiez les signatures des webhooks.
- Utilisez HTTPS pour toutes les requêtes de paiement.

### 2. **Gestion des erreurs**
- Interceptez et consignez toujours les exceptions.
- Affichez des messages d’erreur compréhensibles pour l’utilisateur.
- Renvoyez des réponses d’erreur structurées.

```php
try {
    // Traitement du paiement
} catch (\Exception $e) {
    \Log::error('Erreur de paiement', [
        'error' => $e->getMessage(),
        'data' => $data,
    ]);

    return [
        'success' => false,
        'message' => 'Le traitement du paiement a échoué. Veuillez réessayer.',
    ];
}
```

### 3. **Journalisation**
- Consignez toutes les tentatives de paiement.
- Incluez les identifiants des commandes et des transactions.
- Consignez les événements des webhooks.

### 4. **Tests**
- Utilisez le mode test pendant le développement.
- Utilisez les numéros de carte de test fournis par le prestataire.
- Testez le traitement des webhooks.
- Testez les scénarios d’erreur.

### 5. **Modes**
- Prenez en charge les modes test et production.
- Utilisez des clés API distinctes pour chaque mode.
- Affichez le mode actif dans le panneau d’administration.

## Schémas courants

### Paiements basés sur les redirections (PayPal, etc.)

```php
public function payButton(int|string|array $data): string
{
    $order = \Seiger\sCommerce\Payment\PaymentView::order($data, $this->getIdentifier());
    if (!$order || ($stored = \Seiger\sCommerce\Payment\PaymentView::data($order, $this)) === null) {
        return '';
    }

    return \Seiger\sCommerce\Payment\PaymentView::action($order, $this);
}
```

### Formulaires de paiement intégrés (Stripe, etc.)

```php
public function payButton(int|string|array $data): string
{
    $order = \Seiger\sCommerce\Payment\PaymentView::order($data, $this->getIdentifier());
    if (!$order || ($stored = \Seiger\sCommerce\Payment\PaymentView::data($order, $this)) === null) {
        return '';
    }

    return view('payment.form', ['order' => $stored])->render();
}
```

### Paiements avec rappel

Utilisez `WebhookPaymentMethodInterface` et l’exemple de vérification du webhook ci-dessus.

## Liens

- [Méthodes de paiement intégrées](methods.md) - Liste des modes de paiement disponibles
- [API de passage de commande](../api.md) — Documentation de l’API de commande et de paiement
- [Gestion des commandes](../../admin/index.md) - Travailler avec les commandes
- [Guide de test](index.md) - Bonnes pratiques de test de paiement

## Paiement sur la page de remerciement

`sCommerce::payButton($lookup)` et les appels directs à `payButton()` des modes de paiement rechargent la commande. Un entier `int`, une chaîne ou un tableau servent uniquement à la recherche. Les champs du tableau indiquant un montant, une devise, un propriétaire, un mode de paiement, une URL ou `payment_request` sont ignorés. Si `user_id > 0`, le propriétaire doit disposer d’une session web sur la boutique. Une session dans le gestionnaire ne suffit pas. Un invité doit fournir la véritable clé opaque `order` dans la requête ou disposer, dans sa session, d’un reçu émis pour cette commande lors du passage de commande en cours. Transmettre `$order->toArray()` depuis le contrôleur ne suffit pas à autoriser un invité.

Après l’enregistrement de la commande d’un invité, les parcours classique et rapide émettent un reçu de session. La session conserve jusqu’aux 20 derniers reçus sous forme d’empreintes des clés. L’affichage les lit sans en émettre de nouveaux. Une valeur `order` explicitement erronée interdit le recours au reçu. Le numéro de commande transmis après l’achat permet ainsi d’afficher les instructions pour sa propre commande, sans donner accès à d’autres commandes par leur numéro. Dans une autre session, le lien exige la clé opaque générée. L’identifiant primaire ne suffit pas.

Aucune action de paiement ne s’affiche pour les opérations payées, remboursées, contestées ou non confirmées. Le montant d’un paiement partiel provient du registre uniquement si le contrat du mode de paiement le permet. Un ancien montant inconnu nécessite un rapprochement. Les modèles de facture utilisent la devise de la commande enregistrée, quelle que soit celle du visiteur. Une commande impayée peut afficher un lien enregistré, un formulaire POST de préparation protégé par CSRF ou des instructions. Pendant l’affichage, il est interdit de créer un paiement, d’interroger l’API, de traiter un callback, de rediriger le client ou de modifier l’état financier.

Les passerelles personnalisées doivent utiliser `PaymentView::order()` et `PaymentView::data()`. Le contrôleur de la page vérifie séparément l’accès **avant** d’afficher le numéro, les produits, les coordonnées ou toute autre donnée de la commande. La protection de `payButton()` ne couvre pas les champs déjà affichés par un autre code. Excluez du cache partagé entre visiteurs les fragments contenant des coordonnées ou des liens de paiement ou un jeton CSRF de session.

## Solde à encaisser et commandes clôturées

`PaymentFlow::summary()` distingue le bilan des paiements du montant à encaisser.

- `outstandingMinor()` soustrait les encaissements nets du coût de la commande. Un remboursement peut augmenter ce solde même après clôture.
- `collectibleMinor()` vaut zéro pour une commande annulée, retournée, marquée comme supprimée ou supprimée logiquement. Les autres commandes, même terminées, conservent leur solde dû.
- `receivableMinor()` déduit aussi les paiements autorisés et en attente, tous modes confondus. Le gestionnaire propose ce montant par défaut et le serveur l’impose comme plafond.

Une commande clôturée interdit tout nouvel encaissement, débit sur autorisation, lien de paiement, règlement automatique hors ligne et paiement par retour d’emballages. Les remboursements et annulations d’autorisation restent possibles dans les limites des droits et plafonds en vigueur. Le débit ne peut dépasser ni l’autorisation ni le solde exigible. Un prestataire sans débit partiel ne peut débiter une autorisation supérieure à ce solde.

Le remboursement intégral d’une commande annulée conserve le statut « Remboursée » et un montant à encaisser nul. Après un remboursement partiel sur une commande active, le gestionnaire peut enregistrer explicitement un nouvel encaissement de ce montant. En cas de trop-perçu, le solde dû reste nul. La réouverture rétablit l’encaissement en fonction du solde réel sans modifier l’historique des paiements. Le règlement automatique et les liens de paiement conservent les contrôles des remboursements et ne prélèvent pas automatiquement les sommes remboursées. Le calcul du total de plusieurs modes ne sélectionne pas les identifiants du prestataire et ne modifie pas l’acheminement des remboursements.

Avant d’enregistrer ou de débiter un paiement, le serveur recharge la commande sous verrou. Une requête répétée peut renvoyer le résultat enregistré. Après clôture, le rapprochement peut inscrire un débit antérieur confirmé. Une réponse vide du prestataire n’autorise pas une nouvelle tentative. Les notifications tardives sont comptabilisées sans rouvrir l’encaissement.
