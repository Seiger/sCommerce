---
id: payments
title: Paiements
sidebar_position: 13
---

# Créer des méthodes de paiement personnalisées

Pour les liaisons de compte configurées, les paiements mixtes, les capacités de réservation et le remboursement externe API uniquement PHP, voir [Contrats de remboursement](refunds.md).

Ce guide explique comment créer des intégrations de méthodes de paiement personnalisées dans sCommerce. Vous apprendrez comment étendre la fonctionnalité de paiement de base pour l'intégrer à n'importe quelle passerelle de paiement ou mettre en œuvre une logique de paiement personnalisée.

## Aperçu général

sCommerce fournit une architecture de paiement flexible qui vous permet de:

- Intégration avec des passerelles de paiement externes (Stripe, PayPal, LiqPay, etc.)
- Implémenter une logique de paiement personnalisée
- Configurer les identifiants et paramètres de paiement via le panneau d'administration
- Prise en charge de plusieurs modes de paiement (test / production)
- Gérer la validation et le traitement des paiements
- Rendu des boutons et formulaires de paiement personnalisés

## Architecture de méthode de paiement

### Composantes principales

1. **`PaymentMethodInterface`** - Définit les méthodes requises pour toutes les intégrations de paiement
2. **`BasePaymentMethod`** - Classe de base abstraite offrant des fonctionnalités communes
3. **`sPaymentMethod`** - Modèle de base de données pour stocker la configuration du paiement
4. **`sCheckout`** - Service d'enregistrement et d'utilisation des moyens de paiement

### Cycle de vie d’un mode de paiement

```
Registration → Configuration → Validation → Processing → Completion
```

## Créer un mode de paiement

### Étape 1: Créer une classe de méthode de paiement

Tous les modes de paiement doivent s'étendre `BasePaymentMethod` et mettre en œuvre `PaymentMethodInterface`.

**Exemple : Paiement en espèces simple**

```php
<?php namespace Seiger\sCommerce\Payment;

use Seiger\sCommerce\Payment\BasePaymentMethod;

/**
 * Cash Payment Method
 *
 * A simple payment method for cash payments (e.g., cash on delivery)
 */
class CashPayment extends BasePaymentMethod
{
    /**
     * Get the unique name of the payment method.
     *
     * This is used as the identifier in the system.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'cash';
    }

    /**
     * Get the admin display type for the payment method.
     *
     * This is shown in the admin panel payment methods list.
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
     * Validate the payment data.
     *
     * Return true if the payment data is valid.
     *
     * @param array $data
     * @return bool|array
     */
    public function validatePayment(array $data): bool
    {
        return true; // No validation needed for cash
    }

    /**
     * Define credentials fields for admin panel.
     *
     * Return an empty array if no credentials are needed.
     *
     * @return array
     */
    public function defineCredentials(): array
    {
        return [];
    }

    /**
     * Define settings fields for admin panel.
     *
     * These fields will be displayed in the payment method configuration.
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
     * Render payment button HTML.
     *
     * Return HTML for the payment button that will be displayed on the frontend.
     *
     * @param int|string|array $data Order ID, order key, or order data array
     * @return string
     */
    public function payButton(int|string|array $data): string
    {
        return ''; // No button needed for cash payment
    }

    /**
     * Process the payment.
     *
     * This method is called when the payment is being processed.
     * Return true for success, false for failure, or an array with additional data (e.g. redirect URL).
     *
     * @param array $data
     * @return bool
     */
    public function processPayment(array $data): bool|array
    {
        return true; // Accepter la commande. Enregistrer l’encaissement séparément.
    }
}
```

### Étape 2: Méthode de paiement avancée avec intégration de passerelle

**Exemple : Intégration de paiement Stripe**

```php
<?php namespace YourNamespace\Payment;

use Seiger\sCommerce\Payment\BasePaymentMethod;


/**
 * Stripe Payment Gateway Integration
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
     * Define credentials that will be stored securely.
     * These are typically API keys and secrets.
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
     * Define payment method settings.
     * These are configurable options for the payment method.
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
                        'placeholder' => 'My Shop Purchase',
                    ],
                ],
            ],
        ];
    }

    /**
     * Define available modes for this payment method.
     * Common modes are 'test' and 'production'.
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

## Référence de l'interface de méthode de paiement

### Méthodes requises

#### `getName(): string`

Renvoie l'identifiant unique du mode de paiement.

```php
public function getName(): string
{
    return 'stripe'; // Must be unique
}
```

#### `getType(): string`

Retourne le nom d'affichage du panneau d'administration.

```php
public function getType(): string
{
    return "<b>Stripe</b> (stripe)";
}
```

#### `getIdentifier(): string`

Retourne le nom et l'identifiant combinés (automatiquement gérés par `BasePaymentMethod`).

#### `validatePayment(array $data): bool`

Valide les données de paiement avant le traitement.

```php
public function validatePayment(array $data): bool
{
    return !empty($data['order']);
}
```

#### `processPayment(array $data): array|bool`

Traiter le paiement. Retourne `true`/`false` ou un tableau avec des détails.

Depuis 1.4.0, `$data['checkout_context']` porte le contexte de paiement de confiance de la commande, à partir du paiement et des liens de paiement qui envoient `order`. Utilisez les informations d'identification sandbox lorsque son `environment` est `test` et les informations d'identification en direct autrement; ne décidez jamais de l'utilisateur actuel ou des données de la demande. Voir [Contexte de commande vérifié](../events.md#contexte-de-commande-vérifié).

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

Rendu uniquement pour une commande enregistrée autorisée. Un indice de recherche n'est pas une autorisation d'invité; voir la politique de paiement ci-dessous.

```php
public function payButton(int|string|array $data): string
{
    $order = \Seiger\sCommerce\Payment\PaymentView::order($data, $this->getIdentifier());
    if (!$order || ($stored = \Seiger\sCommerce\Payment\PaymentView::data($order, $this)) === null) {
        return '';
    }
    // This view must not call the provider or mutate the order.
    return view('payment.instructions', ['order' => $stored])->render();
}
```

#### `defineCredentials(): array`

Définit les champs d'informations d'identification (clés API, secrets) pour la configuration de l'administrateur.

```php
public function defineCredentials(): array
{
    return [
        'api_keys' => [
            'label' => 'API Keys',
            'fields' => [
                'api_key' => [
                    'type' => 'password',
                    'label' => 'API Key',
                    'name' => 'api_key',
                    'value' => $this->credentials['api_key'] ?? '',
                ],
            ],
        ],
    ];
}
```

Lorsque le gestionnaire enregistre la méthode, sCommerce appelle `prepareCredentials(array $data): string` et stocke le JSON. `BasePaymentMethod` l'implémente déjà et ne conserve que les champs déclarés dans `defineCredentials()`. Une classe qui n'étend pas `BasePaymentMethod` doit également fournir cette méthode, bien que `PaymentMethodInterface` ne la déclare pas dans 1.x.

Les informations d'identification sont stockées dans `s_payment_methods.credentials`. Depuis 1.3.15, la migration `2026_10_20_000001_rename_payment_method_credentials_column` renomme la colonne héritée dont la première lettre était cyrillique U+0441. Lire et écrire les informations d'identification à travers le modèle avec `sPaymentMethod::CREDENTIALS` ; le modèle mappe les deux orthographes à la colonne existante avant et après la migration. Déployez le code mis à jour avant d'exécuter la migration. Direct SQL et ancien code qui contournent le modèle doivent utiliser le nouveau nom de colonne après la migration. Si les deux colonnes existent déjà, la migration copie les valeurs uniquement dans des champs `credentials` vides. Lorsque les deux colonnes contiennent des valeurs différentes, il conserve la colonne héritée et enregistre les identifiants de méthode de paiement affectés afin que vous puissiez les résoudre manuellement.

#### `defineSettings(): array`

Définit les champs de paramètres pour la configuration de l'administrateur.

```php
public function defineSettings(): array
{
    return [
        'options' => [
            'label' => 'Options',
            'fields' => [
                'auto_capture' => [
                    'type' => 'checkbox',
                    'label' => 'Auto Capture',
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
        'test' => 'Test Mode',
        'production' => 'Production Mode',
    ];
}
```

## Types de champs pour la configuration

### Champ de texte

```php
[
    'type' => 'text',
    'label' => 'Label',
    'name' => 'field_name',
    'value' => $this->settings['field_name'] ?? '',
    'placeholder' => 'Enter value',
]
```

### Champ de mot de passe

```php
[
    'type' => 'password',
    'label' => 'API Secret',
    'name' => 'api_secret',
    'value' => $this->credentials['api_secret'] ?? '',
]
```

### Champ Textarea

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
    'label' => 'Enable Feature',
    'name' => 'feature_enabled',
    'value' => $this->settings['feature_enabled'] ?? 0,
]
```

### Sélectionner un champ

```php
[
    'type' => 'select',
    'label' => 'Choose Option',
    'name' => 'option',
    'value' => $this->settings['option'] ?? 'default',
    'options' => [
        'option1' => 'Option 1',
        'option2' => 'Option 2',
    ],
]
```

### Champ Multiselect

Les valeurs sélectionnées sont stockées sous forme de liste. Terminez le `name` avec `[]` :

```php
[
    'type' => 'multiselect',
    'label' => 'Order statuses',
    'name' => 'statuses[]',
    'value' => $this->getSettings()['statuses'] ?? [],
    'options' => \Seiger\sCommerce\Models\sOrder::listOrderStatuses(),
]
```

## Enregistrement des paiements (API du registre)

Chaque paiement d'une commande est une ligne dans le grand livre des paiements (`s_order_payments`). `s_orders.payment_status` est dérivé du grand livre : ne l'écrivez jamais directement. Enregistrer les résultats de paiement avec `Seiger\sCommerce\Payment\PaymentFlow`:

```php
use Seiger\sCommerce\Payment\LedgerEntry;
use Seiger\sCommerce\Payment\PaymentFlow;

$flow = new PaymentFlow();

// Generic form: one call per money movement and status update.
$result = $flow->record($order, new LedgerEntry(
    kind: 'final',               // deposit | final | manual | refund
    status: 'captured',          // see the status table below
    amount: 49.90,               // positive; for refunds the amount returned
    currency: 'EUR',             // must equal $order->currency
    provider: 'mypsp-live',      // namespace of the PSP account and environment
    providerRef: 'pay_123',      // PSP id of this payment, refund or charge
    metadata: ['event_id' => 'evt_456'],
));

// Shortcuts.
$flow->recordAuthorized($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordCaptured($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordFailed($order, 'final', 49.90, 'EUR', 'mypsp-live', 'pay_123');
$flow->recordCanceled($order, 'mypsp-live', 'pay_123');
$flow->recordRefunded($order, 10.00, 'EUR', 'mypsp-live', 're_789', 'pay_123');
$flow->recordDisputed($order, 'mypsp-live', 'pay_123');

$summary = $flow->summary($order); // totals in minor units, projected payment status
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

Les lignes sont identifiées par `(provider, providerRef)`. Répéter un appel avec la même paire est sans danger :

- le même statut ne change rien et n'envoie aucun événement;
- un changement d'état autorisé met à jour la ligne existante;
- une modification qui n'est pas autorisée (par exemple un `failed` tardif après `captured`) est ignorée et enregistrée comme avertissement ;
- la même paire avec un autre ordre, type, montant, devise ou remboursement parent jette `LedgerConflictException`;
- une devise autre que la devise de l'ordre lance `InvalidArgumentException`.

| De → vers | `authorized` | `captured` | `failed`, `rejected`, `expired`, `canceled` | `refunded`, `partially_refunded` | `disputed` |
|---|---|---|---|---|---|
| `pending` | oui | oui | oui | lignes de remboursement uniquement | non |
| `authorized` | – | oui | oui | non | non |
| `captured` | non | – | non | formulaire du gestionnaire uniquement | oui |
| `disputed` | non | oui (litige gagné) | non | oui (litige perdu) | – |
| `failed`, `rejected`, `expired`, `canceled` | non | oui (succès tardif) | – | non | non |

Les lignes de remboursement commencent comme `pending` ou `refunded` et ne deviennent jamais `authorized` ou `captured`. `recordCanceled()` et `recordDisputed()` changent une ligne existante ; pour une référence inconnue, ils lancent `OutOfBoundsException`, donc retournent une erreur réessayeable au fournisseur.

Sans `providerRef`, chaque appel insère une nouvelle ligne. Utilisez-le uniquement pour les entrées manuelles.

### Choisir `provider` et `providerRef`

- `provider` est une clé minuscule pouvant contenir jusqu'à 32 caractères (`a-z`, `0-9`, `_ . : -`). Utilisez une clé par compte et environnement PSP, par exemple `mypsp-live` et `mypsp-test`, de sorte que les identifiants identiques dans test et live ne se heurtent jamais.
- `providerRef` est l'identifiant PSP du mouvement d'argent: l'intention de paiement, la charge ou l'identifiant de transaction, ou l'identifiant de remboursement. Réutilisez-le pour chaque mise à jour du statut de ce paiement. N'utilisez pas l'identifiant d'événement webhook : un paiement reçoit plusieurs événements. Conservez les identifiants d'événement dans `metadata` si vous en avez besoin.
- Pour un remboursement, passez le `providerRef` du paiement original comme `parentProviderRef`. Il doit appartenir au même ordre, à la même devise et au même fournisseur.

### Métadonnées

`metadata` est stocké comme un objet JSON d'au plus 64 KB. La clé `_ledger` est réservée : sCommerce y stocke le parent de remboursement, le contexte de portée de l'événement (source, acteur, corrélation, causalité, acteur d'intégration) et l'historique de statut. Les clés existantes sont conservées lorsqu'un état change.

Définissez `environment` (`live` ou `test`) sur l'environnement de l'événement PSP. Lorsqu'il est présent et diffère de [environnement de paiement](../events.md#contexte-de-commande-vérifié), `record()` lance `InvalidArgumentException`, donc un paiement test ne marque jamais une commande en direct payée.

### État du paiement de la commande

Après chaque changement, sCommerce recalcule `payment_status` à partir des lignes dans la devise de commande et enregistre l'ordre via le modèle, donc `sCommerce.OrderPaymentStatusChanged` est envoyé:

- l'argent capturé compte les lignes de paiement dans `captured`, `disputed`, `refunded` et `partially_refunded`;
- l'argent retourné compte les lignes `refund` et les lignes de paiement `refunded` héritées;
- tout paiement contesté rend la commande `disputed`;
- Les lignes d'une autre devise sont ignorées et enregistrées une fois.

Un paiement qu'un gestionnaire a marqué comme partiellement remboursé, sans montant retourné enregistré, indique que la commande est partiellement remboursée mais ne modifie pas les totaux.

Lorsque le coût de la commande change après le paiement (un gestionnaire modifie les produits, un supplément, un article pesé), le statut est recalculé une fois que la modification est engagée: un coût plus élevé rend une commande payée * partiellement payée *, et un coût inférieur le laisse * payé * avec un trop-payé que le panneau **Paiements** montre. La modification des produits dans le gestionnaire conserve les frais de livraison et tout autre montant ajouté au-dessus des produits. Le bon de commande n'accepte plus *Paiement partiel* comme choix de statut : le montant est enregistré avec **Paiement record** à la place (voir ci-dessous).

Le grand livre envoie `sCommerce.PaymentRecorded` et `sCommerce.PaymentStatusChanged` (voir [Événements](../events.md)).

## Webhooks

### URL de rappel

sCommerce reçoit les rappels du fournisseur sur une route intégrée :

```php
route('payment.callback', ['method' => 'mypsp']);                                  // /payment-callback/mypsp
route('payment.callback.identified', ['method' => 'mypsp', 'identifier' => 'eu']); // /payment-callback/mypsp/eu
```

Utilisez le URL identifié lorsque la même classe de paiement est configurée plusieurs fois avec des identifiants différents, par exemple pour deux comptes. Ce URL n'atteint que la ligne avec cet identifiant. Dans une méthode, `sCommerce::paymentCallbackUrl($this)` renvoie le bon URL à afficher dans ses paramètres ou à envoyer au fournisseur. Les routes n'ont pas de contrôle CSRF, la méthode doit donc authentifier chaque requête elle-même.

Les méthodes désactivées reçoivent toujours des rappels, car les fournisseurs continuent d'envoyer des notifications de remboursement et de litige pour les paiements antérieurs.

### Mise en œuvre `WebhookPaymentMethodInterface`

Mettre en œuvre `Seiger\sCommerce\Interfaces\WebhookPaymentMethodInterface`:

- `matchesWebhook(Request $request): bool` est utilisé lorsque le URL ne nomme pas la méthode. Gardez-le bon marché et sans effets secondaires.
- `handleWebhook(Request $request): Response` vérifie la demande, enregistre le résultat dans le grand livre et renvoie la réponse attendue par le fournisseur.

Le gestionnaire s'exécute à l'intérieur d'une portée d'événement avec la source `payment_callback`. Cet exemple complet gère un fournisseur qui signe le corps JSON avec HMAC-SHA256 :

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
        // Create the payment at the provider here and pass $data['identifier'] as order_key metadata.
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
                'label' => 'Keys',
                'fields' => [
                    'webhook_secret' => [
                        'type' => 'password',
                        'label' => 'Webhook secret',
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

        // The order key is the random identifier sCommerce issues for payment providers.
        $order = sOrder::query()->where('identifier', (string)($event['order_key'] ?? ''))->first();
        if (!$order) {
            return response('UNKNOWN ORDER', 200); // A retry cannot help.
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
            // Permanent: log for manual review and stop the provider from retrying.
            Log::channel('scommerce')->error('Example PSP webhook rejected', ['event_id' => $metadata['event_id'], 'error' => $e->getMessage()]);
            return response('REJECTED', 200);
        } catch (\OutOfBoundsException) {
            // The payment is not recorded yet: ask the provider to retry later.
            return response('RETRY', 503);
        }

        return response('OK', 200);
    }
}
```

### Idempotence et nouvelles tentatives

Les fournisseurs réessayent les rappels et peuvent les livrer hors service. Parce que `record()` est idempotent par `(provider, providerRef)`, un rappel répété ne change rien. Renvoie une réponse 2xx pour les doublons et pour les requêtes qu'un nouvel essai ne peut pas corriger. Renvoie une réponse 5xx uniquement pour les problèmes temporaires ; le répartiteur renvoie `500 CALLBACK ERROR` lorsque le gestionnaire lance.

N'écrivez jamais `s_orders.payment_status` ou d'autres colonnes de commande à partir d'un webhook : enregistrez le paiement et laissez sCommerce déterminer l'état de la commande.

### Anciens gestionnaires

Les classes qui définissent `handleWebhook()` sans paramètres, ou les matchers `canHandleWebhook()`, `matchWebhook()` ou `webhookMatches()`, continuent de fonctionner. sCommerce enregistre un avis de dépréciation une fois par demande. La détection intégrée des signatures Stripe, WayForPay et Portmone reste activée tandis que le paramètre `basic.legacy_webhook_signatures` est `1` (par défaut dans 1.x); il sera supprimé dans 2.0.

### Écouter les résultats

Utilisez `sCommerce.PaymentRecorded`, `sCommerce.PaymentStatusChanged` et `sCommerce.OrderPaymentStatusChanged` pour réagir aux paiements (voir [Événements](../events.md)).

## Opérations de paiement des gestionnaires

Depuis la version 1.4.0, le panneau **Paiements** de la commande affiche les écritures du registre. Les interfaces facultatives permettent d’ajouter les boutons **Encaisser**, **Rembourser** et **Annuler**. Implémentez uniquement les opérations prises en charge par le prestataire.

| Interface | Méthode | Bouton affiché pour |
|---|---|---|
| `CapturablePaymentMethodInterface` | `capture(sOrder, sOrderPayment, ?float $amount, string $idempotencyKey)` | `authorized` lignes; `$amount` est `null` pour l'autorisation complète |
| `RefundablePaymentMethodInterface` | `refund(sOrder, sOrderPayment, float $amount, string $reason, string $idempotencyKey)` | `captured` lignes avec de l'argent à rembourser |
| `CancelablePaymentMethodInterface` | `cancel(sOrder, sOrderPayment, string $reason, string $idempotencyKey)` | Lignes `pending` et `authorized` |

Les interfaces sont en `Seiger\sCommerce\Interfaces` et étendent `PaymentMethodInterface`. Chaque méthode renvoie un `Seiger\sCommerce\Payment\PaymentOperationResult` :

```php
new PaymentOperationResult(
    outcome: 'succeeded',      // succeeded | pending | failed
    providerRef: 're_789',     // provider id of the refund or capture
    message: '',               // safe to show to a manager
    metadata: [],              // stored with the ledger row
);
```

Un bouton apparaît uniquement lorsque la méthode implémente l'interface, la ligne est éligible et le gestionnaire a `exec_module` plus les permissions `scommerce_payment_capture`, `scommerce_payment_refund` ou `scommerce_payment_cancel`. Une migration crée ces autorisations et les accorde au rôle d'administrateur. Les lignes de méthodes sans les interfaces sont affichées en lecture seule.

```php
use Seiger\sCommerce\Interfaces\RefundablePaymentMethodInterface;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Models\sOrderPayment;
use Seiger\sCommerce\Payment\BasePaymentMethod;
use Seiger\sCommerce\Payment\PaymentOperationResult;

class MyPspPayment extends BasePaymentMethod implements RefundablePaymentMethodInterface
{
    // getName(), processPayment() and the other methods are omitted.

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
        ], ['idempotency_key' => $idempotencyKey]); // Same key, same refund at the provider.

        return match ($response->status) {
            'succeeded' => new PaymentOperationResult('succeeded', $response->id),
            'pending' => new PaymentOperationResult('pending', $response->id),
            default => new PaymentOperationResult('failed', $response->id, 'The provider declined the refund.'),
        };
    }
}
```

Comment sCommerce exécute une opération :

1. Il vérifie la session du gestionnaire, le jeton CSRF, les autorisations et un formulaire nonce lié à la commande, au paiement et à l'action.
2. Après avoir verrouillé la commande, sCommerce vérifie la ligne et réserve le montant. Le plafond correspond au montant encaissé moins les remboursements enregistrés, en attente ou en cours. L’opération figure dans `s_payment_operations` sous la clé `{action}/{orderId}/{paymentId}/{nonce}`, qui sert aussi de `$idempotencyKey`. Le verrou est levé avant l’appel au prestataire.
3. Il enregistre le résultat via `PaymentFlow`:
   - remboursement `succeeded`: une ligne `refund` avec le statut `refunded`, `providerRef`  l'identifiant de remboursement retourné et `parentProviderRef`  le paiement original. Un remboursement réussi doit retourner son ID de fournisseur;
   - remboursement `pending`: une ligne `refund` avec l'état `pending`; votre webhook enregistre plus tard `refunded` (ou `failed`) avec le même `providerRef`. Sans un `providerRef`, le montant reste réservé dans l'opération;
   - capture `succeeded` : la même ligne devient `captured`. Après une saisie partielle, son montant devient le montant saisi et le montant autorisé est conservé dans `metadata._ledger.authorized_amount`;
   - annuler `succeeded`: la ligne devient `canceled`;
   - une capture ou annulation `pending` et chaque résultat `failed` ne change aucune ligne du registre.
4. L'envoi du même formulaire renvoie à nouveau l'opération stockée et n'appelle pas le fournisseur. Le même nonce avec un autre montant ou une autre raison est refusé en tant que conflit.

Si l’appel au prestataire lève une exception, par exemple un délai dépassé après envoi, l’opération passe à `unknown`. sCommerce maintient la réservation sans relancer automatiquement l’appel. Implémentez `PaymentOperationLookupInterface::findPaymentOperation(PaymentOperationRequest $request)` pour interroger le prestataire par clé d’idempotence. Renvoyez le résultat ou `null` uniquement si le prestataire n’a certainement pas reçu la demande. Elle est alors renvoyée avec la même clé. Toutes les 15 minutes, la tâche masquée sTask **Rapprochement des paiements** vérifie les opérations inconnues et finalise celles en attente à partir du registre.

Une méthode qui a déjà son propre magasin d'opération durable (par exemple un package d'intégration financière) implémente `DelegatedPaymentOperationsInterface` à la place. sCommerce vérifie alors les gardes de gestionnaire et passe un `PaymentOperationRequest` à `runPaymentOperation()` sans créer une deuxième opération. La mise en œuvre doit dédupliquer par `idempotencyKey`, réserver le montant, récupérer les résultats incertains et enregistrer les faits financiers confirmés par `PaymentFlow` lui-même. `supportsPaymentOperation($action)` indique les boutons à afficher.

### Débit partiel des produits pesés

Pour les marchandises dont le prix final n'est connu qu'après pesée, autoriser une estimation à la caisse et saisir le montant réel. Lorsque `supportsPartialCapture()` renvoie `true`, le bouton **Capturer** obtient un champ de montant, prérempli avec l'autorisation plafonnée au solde actuel dû. Le montant doit être positif et non au-dessus de l'autorisation; `capture()` le reçoit alors comme `$amount`, et le fournisseur libère le reste de l'autorisation. Les méthodes qui renvoient `false` capturent uniquement l'autorisation complète. Si le coût pondéré est supérieur à l'autorisation, saisissez l'autorisation et récupérez le reste avec un lien de paiement (voir [Calendriers de paiement](#échéanciers-acompte-et-solde)).

Une capture rapportée en premier par le webhook du fournisseur est enregistrée de la même manière: `PaymentFlow::record()` avec l'état `captured`, `providerRef` de l'autorisation et un montant inférieur transforme la ligne `authorized` en une capture partielle. Une rediffusion ultérieure de l'autorisation originale est ignorée.

### Biens mesurés: plafond d'autorisation et quantités réelles

Les marchandises vendues en longueur ou en poids peuvent être coupées ou pesées au-dessus du montant commandé, dans les limites de la tolérance de la ligne (voir [Quantités mesurées](../measured-quantities.md#quantités-réelles)). `sOrder::authorizationCeiling()` renvoie le coût de la commande plus, pour chaque ligne mesurée avec une tolérance, le total de la ligne multiplié par la tolérance, arrondi à la moitié jusqu'à cent. Une méthode qui autorise et capture plus tard peut autoriser jusqu'à ce plafond; c'est opt-in, et les méthodes existantes conservent leurs montants. Lorsqu'une quantité réelle modifie le coût, saisissez le nouveau montant, récupérez la différence avec le dernier élément du calendrier de paiement ou remboursez un trop-payé.

### Enregistrement des paiements hors ligne

Le gestionnaire enregistre les espèces et les virements sans intervention du prestataire. Pour les méthodes hors ligne qui implémentent `OfflineSettlementPaymentMethodInterface`, comme **Espèces** et **Virement bancaire**, le panneau propose deux actions.

- **Enregistrer le paiement** inscrit la somme reçue dans la limite du solde dû, avec une référence ou une note facultative. L’état est `captured` et `provider` désigne la méthode. Le type est `deposit` si la somme tient dans l’acompte restant, sinon `final`.
- **Enregistrer le remboursement** consigne la somme rendue au client après une baisse du prix ou du poids, dans la limite des fonds reçus par cette méthode. La ligne est de type `refund` avec l’état `refunded`.

Ces deux actions exigent `scommerce_payment_record`. La référence dépend du nonce du formulaire. Un nouvel envoi ne crée pas de doublon et toute modification du montant est refusée. Le règlement automatique couvre ensuite uniquement le solde impayé.

`sCommerce::supportsIntegration('payment-capabilities')` rapports de soutien.

## Échéanciers (acompte et solde)

Par défaut, le coût total de la commande est facturé en une seule fois. Un écouteur de `sCommerce.ResolvePaymentSchedule` peut le diviser en plusieurs versements lorsque la commande est passée (paiement et commande rapide), avant que la commande ne soit d'abord enregistrée:

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolvePaymentSchedule', function (array $payload) {
    $order = $payload['order']; // unsaved sOrder
    if (!str_starts_with((string)($order->products[0]['sku'] ?? ''), 'SRV-')) {
        return;
    }

    $deposit = round($order->cost * 0.3, 2);
    $payload['schedule'] = [
        ['kind' => 'deposit', 'amount' => $deposit, 'due' => 'checkout', 'label' => 'Booking deposit'],
        ['kind' => 'final', 'amount' => round($order->cost - $deposit, 2), 'due' => 'on_status:8'],
    ];
});
```

| Clé | Valeurs |
|---|---|
| `kind` | `deposit` ou `final`; les types répétés sont autorisés |
| `amount` | positif; tous les montants doivent correspondre au coût de la commande (tolérance 0.01) |
| `due` | `checkout`: débité au moment de la commande; `manual`: payable par lien de paiement à tout moment; `on_status:<int>`: payable une fois que la commande a atteint ce statut |
| `label` | Texte facultatif pour les gestionnaires et les courriels |

sCommerce valide le planning et le stocke dans `payment_info.schedule` avec des identifiants d'élément stables. Un calendrier non valide échoue à la caisse avant que la commande ne soit enregistrée ou facturée; il ne revient jamais à facturer le coût total.

Le montant à facturer est toujours calculé sur le serveur et transmis à `processPayment()` et `payButton()` en tant que `payment_request` :

```php
[
    'kind' => 'deposit',
    'amount' => 30.0,
    'currency' => 'EUR',
    'orderIdentifier' => 'kq3...',   // s_orders.identifier
    'scheduleItem' => '1',
    'key' => 'installment/15/1/3000', // stable per order, item and amount
]
```

- Lors du paiement, seul un versement dû `checkout` est demandé. Lorsque le premier versement ouvert est dû plus tard, `processPayment()` n'est pas appelé.
- `sCheckout::payOrder()` nécessite l'identifiant `order` enregistré et sa capacité de propriétaire / invité autorisé. Il construit les données du fournisseur à partir du stockage; les champs financiers des clients sont éliminés. Voir [actions de paiement en ordre enregistré](../api.md#nouvelle-tentative-de-paiement-dune-commande-enregistrée).
- `sCommerce::payButton()` recharge et autorise toutes les formes de recherche, puis calcule les données dues à partir du registre. Les commandes payées / refusées ne produisent aucune action; les totaux des tableaux et les demandes de paiement sont ignorés.
- Les paiements reçus, autorisés et en attente sont affectés aux échéances dans l’ordre. Pour une échéance partiellement payée, seul le solde est demandé. Un remboursement ne rouvre pas une échéance. Un nouvel encaissement exige une demande explicite.
- Le dernier versement absorbe les changements de coûts effectués après le paiement: il s'agit du coût de la commande actuelle moins les versements précédents. Un supplément le soulève, un coût de pesée plus faible l'abaisse et les versements antérieurs restent comme convenu. Le panneau indique le montant ajusté.
- Pour les méthodes implémentant `InstallmentPaymentMethodInterface`, `payOrder()` calcule le prochain versement dû ou le repos non payé exact à partir du grand livre. Les méthodes de recouvrement du coût intégral ne peuvent pas être imputées sur les fonds reçus ou conservés; les montants partiels non connus des legs doivent être rapprochés. Le comportement `payButton()` est documenté séparément.

Les méthodes de paiement doivent déclarer qu'elles facturent `payment_request.amount` en mettant en œuvre le marqueur `InstallmentPaymentMethodInterface`, et enregistrer chaque paiement avec le `kind`. Les liens de paiement et de paiement refusent une commande planifiée pour d'autres méthodes. Les méthodes hors ligne (espèces, facture bancaire) acceptent les horaires.

`PaymentFlow::summary($order)` renvoie les totaux, `outstandingMinor()` (le solde dû), `overpaidMinor()` et `nextInstallment`; `PaymentSchedule::nextPayment($order, $summary)` renvoie le prochain paiement à demander avec ou sans échéancier. `sCommerce::supportsIntegration('payment-schedule')` rapports de soutien.

## Règlement hors ligne

Le paiement à la livraison et les virements bancaires peuvent être enregistrés comme étant automatiquement payés lorsque la commande atteint un statut. Dans les paramètres de la méthode **Espèces** ou **Paiement par virement**, sélectionnez des états dans **Marquer comme payé sur l'état de la commande**, par exemple * Livré*. Le paramètre est vide (off) par défaut.

Lorsque la commande utilisant cette méthode atteint l’un des états choisis, sCommerce enregistre le solde dû en un seul encaissement de type `final`.

- `provider` est le nom de la méthode (`cash`, `bank_invoice`) et `providerRef` est `settle/{orderId}/{status}`, donc répéter l'état n'enregistre jamais un deuxième paiement;
- `metadata` contient `source: offline_settlement` et `trigger_status`; les événements portent la source `offline_settlement`;
- seul le solde dû est enregistré, ainsi un dépôt payé en ligne est respecté;
- rien n'est enregistré lorsque l'argent a été remboursé, qu'une opération de paiement est inachevée ou que la commande est entièrement payée;
- Les paiements partiels saisis via **Enregistrer le paiement** sont également pris en compte.

Les commandes de test sont exclues. Le règlement a lieu une fois par opération après validation du changement d’état. La tâche **Rapprochement des paiements** reprend les règlements manqués, notamment après une erreur ou une modification directe en base. Activez cette option uniquement si aucun autre système, tel qu’un import ERP ou une intégration financière, n’enregistre les mêmes paiements.

Les méthodes hors ligne tierces optent en implémentant le marqueur `OfflineSettlementPaymentMethodInterface` et un paramètre `settle_on_statuses` ; la caractéristique `OfflineSettlementSettings` fournit le champ de paramètres. `sCommerce::supportsIntegration('offline-settlement')` signale le soutien.

## Consigne des emballages réutilisables

Depuis 1.4.0, un produit peut transporter un dépôt de contenant consigné, par example une bouteille d'eau. Le dépôt n'est pas un escompte et ne fait pas partie du prix des marchandises: il est facturé en plus du prix et est en dehors de VAT. Lorsque le client remet des conteneurs vides en échange, les unités échangées ne portent aucun nouveau dépôt; le prix de la marchandise ne change pas.

| Fonctionnement | Montant |
|---|---|
| Eau 18.9 l, VAT inclus | 120 |
| Dépôt bouteille | 250 |
| À payer au premier achat | 370 |
| Pour payer sur le prochain achat avec un échange de bouteille | 120 |
| Remboursement lorsque la bouteille est retournée pour de bon | 250 |

### Mise en place

- Allumez **Consigne des emballages réutilisables** dans **Paramètres  Produit** (`product.container_deposit_on`, désactivé par défaut). Pendant qu'il est éteint, les produits n'ont pas de champ de dépôt, l'onglet **Conteneurs** et les termes du conteneur remboursable sont cachés, aucun dépôt n'est facturé et `scommerce/container-exchange` répond `404`. Les retours des dépôts déjà sur les commandes restent possibles à partir de la commande.
- Entrez **Dépôt conteneur** sur le produit (`s_products.deposit`, dans la devise du produit). Un écouteur `sCommerce.ResolveProductDeposit` peut retourner un autre montant ; voir [Événements](../events.md#scommerceresolveproductdeposit).
- Entrez **Termes du conteneur consignés** dans **Paramètres  Produit** : le libellé du contrat qui définit les contenants comme pouvant être retournés, par exemple la clause de votre offre publique. En Ukraine, cette formulation soutient l'exclusion du dépôt de la base VAT en vertu de l'art. 189.2 du code des impôts. Il est copié sur chaque ligne de dépôt et chaque retour de conteneur, de sorte que les modifications ultérieures du paramètre ne modifient pas les enregistrements existants.

### Commande et échange

Le client déclare le nombre de conteneurs vides qu’il remet. Une telle déclaration renonce au dépôt avant que quiconque n'ait vu les conteneurs, il faut donc **Les clients déclarent les conteneurs échangés** (`product.container_exchange_on`, désactivé par défaut); sinon l'itinéraire répond `404`, `setContainerExchange()` échoue et les échanges déclarés sont ignorés. Postez `productId`, `optionId` et `quantity` à `scommerce/container-exchange` (route `sCommerce.containerExchange`) ou appelez `sCart::setContainerExchange($productId, $optionId, $count)`; les commandes rapides acceptent `exchange`. Le nombre est plafonné à la quantité de ligne. sCommerce ne conserve aucun solde de conteneurs par client: lorsque le coursier trouve un numéro différent, le gestionnaire change **Conteneurs échangés** sur la ligne de commande, et le dépôt et le coût de la commande sont recalculés.

Lignes de panier et lignes de commande avec un magasin de dépôt:

| Clé | Signification |
|---|---|
| `deposit_unit` | dépôt par unité |
| `exchange_quantity` | unités échangées contre des conteneurs vides |
| `deposit_quantity` | Unités avec un nouveau dépôt |
| `deposit_amount` | `deposit_unit × deposit_quantity` |
| `deposit_returnable` | toujours `true`: le conteneur est consigné |
| `deposit_terms` | les conditions de retour du conteneur au moment de la commande |
| `deposit_returned_quantity` | conteneurs retournés de cette ligne plus tard |

Le mini-cart a `totalGoods`, `totalDeposit` et `totalSum` (biens plus dépôts, ce que le client paie). L'ordre `cost` comprend les dépôts. La page de commande du gestionnaire et le document d'impression les affichent sous la forme **Y compris dépôt conteneur**, et le document d'impression ajoute les termes de conteneur consignés.

### Retour des emballages

Chaque retour est une ligne en `s_container_returns` (`sContainerReturn`): produit, quantité, dépôt par unité, montant, devise, règlement, les commandes impliquées, le client, le gestionnaire et les termes de conteneur consignés. Un formulaire remis à nouveau enregistre une fois.

- **D'une commande :** le panneau **Paiements** de la commande offre **Conteneurs de retour** pour les lignes dont le dépôt a été payé. Le dépôt et le coût de l'ordre sont abaissés, et l'argent quitte son registre sous la forme d'une ligne `refund` avec le fournisseur `container_deposit`, de sorte que l'ordre reste payé pour ses marchandises.
- **Sans commande :** l'onglet **Conteneurs** du module enregistre un retour pour un client (nom, numéro de téléphone ou de compte) et un produit avec un dépôt, ou tout montant de dépôt.
- **Remboursement en espèces:** l'argent est versé. Pour un retour sans commande, la ligne `s_container_returns` est le seul enregistrement; le registre des paiements de commande a besoin d'une commande.
- **Crédit pour une commande :** entrer l'ID de commande. Le montant y est enregistré comme un paiement `manual` auprès du prestataire `container_deposit`, à concurrence du solde dû de la commande et dans sa devise. Un retour d'un autre ordre déplace l'argent: un `refund` sur l'ordre source et un paiement sur l'ordre cible.

Les retours nécessitent l'autorisation `scommerce_payment_record`. `sCommerce::supportsIntegration('container-deposit')` signale le soutien.

## Tester les méthodes de paiement

### Test unitaire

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
- Stocker les clés API dans les informations d'identification (chiffrées dans la base de données)
- Ne jamais exposer les clés secrètes dans le code frontal
- Valider les signatures webhook
- Utiliser HTTPS pour toutes les demandes liées au paiement

### 2. **Gestion des erreurs**
- Toujours attraper et consigner les exceptions
- Fournir des messages d'erreur conviviaux
- Retourne les réponses d'erreur structurées

```php
try {
    // Payment processing
} catch (\Exception $e) {
    \Log::error('Payment error', [
        'error' => $e->getMessage(),
        'data' => $data,
    ]);

    return [
        'success' => false,
        'message' => 'Payment processing failed. Please try again.',
    ];
}
```

### 3. **Journalisation**
- Enregistrer toutes les tentatives de paiement
- Inclure les identifiants de commande et de transaction
- Log webhook événements

### 4. **Essais**
- Utiliser le mode test pour le développement
- Tester avec les numéros de carte de test du fournisseur
- Test de manipulation du crochet
- Scénarios d'erreur de test

### 5. **Modes**
- Modes de test et de production
- Utilisez différentes touches API pour chaque mode
- Indicateur de mode d'affichage dans le panneau d'administration

## Motifs communs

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

### Formulaires de paiement intégrés (bande, etc.)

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
- [Commander API](../api.md) - Paiement et paiement API documentation
- [Gestion des commandes](../../admin/index.md) - Travailler avec les commandes
- [Guide de test](index.md) - Bonnes pratiques de test de paiement

## Paiement sur la page de remerciement

`sCommerce::payButton($lookup)` et les appels directs à `payButton()` rechargent la commande. Un `int`, une chaîne ou un tableau servent uniquement à la recherche. Les montants, la devise, le propriétaire, la méthode, les URL et `payment_request` fournis par l’appelant ne font pas foi. Si `user_id > 0`, le propriétaire doit être connecté à la boutique. Une session administrateur ne suffit pas. Pour un invité, il faut la clé opaque `order` dans la requête ou une preuve fournie par la session de commande. `$order->toArray()` seul ne donne aucun accès.

Après une commande classique ou rapide d’un invité, la session conserve jusqu’à 20 empreintes de clés. L’affichage les consulte sans en créer. Une clé `order` erronée bloque l’accès même avec une preuve de session. L’ID numérique permet donc de retrouver sa propre commande dans la même session. Une autre session exige la clé opaque.

Aucune action de paiement ne s’affiche en cas de paiement reçu, remboursé, contesté ou en attente de vérification. Seules les méthodes compatibles reçoivent le solde. Rapprochez les montants partiels inconnus. La facture utilise la devise de la commande. Pour une commande impayée, affichez un lien enregistré, un formulaire POST local protégé par CSRF ou des instructions. L’affichage ne doit ni créer ni interroger un paiement, ni traiter un rappel, rediriger le client ou modifier les données financières.

Utilisez `PaymentView::order()` et `PaymentView::data()` dans les passerelles personnalisées. Le contrôleur doit vérifier l’accès **avant** d’afficher le numéro, les articles ou les coordonnées. `payButton()` ne protège pas le reste de la page. Excluez du cache partagé les données et liens de paiement ainsi que les jetons CSRF.

## Solde à encaisser et commandes clôturées

`PaymentFlow::summary()` distingue le bilan des paiements du montant à encaisser.

- `outstandingMinor()` soustrait les encaissements nets du coût de la commande. Un remboursement peut augmenter ce solde même après clôture.
- `collectibleMinor()` vaut zéro pour une commande annulée, retournée, marquée comme supprimée ou supprimée logiquement. Les autres commandes, même terminées, conservent leur solde dû.
- `receivableMinor()` déduit aussi les paiements autorisés et en attente, tous modes confondus. Le gestionnaire propose ce montant par défaut et le serveur l’impose comme plafond.

Lorsque l’encaissement est bloqué, aucun nouvel encaissement, débit, lien, règlement automatique hors ligne ou paiement par avoir de consigne n’est possible. Les remboursements et annulations d’autorisation restent soumis aux droits et plafonds existants. Le débit ne peut dépasser ni l’autorisation ni le solde exigible. Un prestataire sans débit partiel ne peut débiter une autorisation supérieure au solde.

Après remboursement intégral d’une commande annulée, le montant à encaisser reste nul. Pour une commande active, le gestionnaire peut enregistrer explicitement une nouvelle entrée après remboursement partiel. Un trop-perçu ramène le montant dû à zéro. La réouverture tient compte des paiements nets sans modifier le registre. Les automatismes et les liens ne reprélèvent pas les sommes remboursées. Le total de plusieurs prestataires ne détermine ni les identifiants ni le destinataire du remboursement.

Avant d’enregistrer ou de débiter un paiement, le serveur recharge la commande sous verrou. Une requête répétée peut renvoyer le résultat enregistré. Après clôture, le rapprochement peut inscrire un débit antérieur confirmé. Une réponse vide du prestataire n’autorise pas une nouvelle tentative. Les notifications tardives sont comptabilisées sans rouvrir l’encaissement.
