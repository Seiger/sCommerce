---
id: currencies
title: Devises
sidebar_position: 8
---

La liste des devises disponibles de ce magasin, ainsi que leur taux de change, est configurée dans l’onglet Paramètres.

## Devises disponibles

La liste des devises disponibles est présentée selon la norme ISO 4217.

Pour obtenir la liste complète des devises de la norme ISO 4217, appelez `sCommerce::getCurrencies()` dans votre contrôleur.

```php
use Seiger\sCommerce\Facades\sCommerce;
...

$currencies = sCommerce::getCurrencies();
dd($currencies);
...

Illuminate\Support\Collection {#1351 ▼
  #items: array:158 [▼
    0 => array:6 [▼
      "name" => "UAE Dirham"
      "alpha" => "AED"
      "numeric" => "784"
      "symbol" => "د.إ"
      "exp" => 2
      "country" => "AE"
    ]
    1 => array:6 [▶]
    ...
    157 => array:6 [▶]
  ]
  #escapeWhenCastingToString: false
}
```

Chaque devise est décrite par les données suivantes.
- Nom de la devise
- Code alphanumérique
- Code numérique
- Symbole international
- Nombre de décimales
- Pays d’utilisation

## Prix du produit et devise

Vous pouvez définir le prix du produit dans la devise de votre choix. Sélectionnez la devise de tous les prix du produit dans le champ **Prix**. Si la boutique utilise plusieurs devises, veillez à enregistrer dans la session de l’utilisateur l’une des devises disponibles sur le site. Configurez leur liste sous **Administration → Modules → Commerce → Paramètres**.

Le contrôleur de base du site peut définir la devise par défaut de l’utilisateur.

```php
if (!isset($_SESSION['currency'])) {
    $_SESSION['currency'] = 'USD';
}
```

Sinon, la boutique utilise la devise définie comme **Devise principale** dans les paramètres.

Pour afficher le prix du produit indépendamment de la devise choisie par l’utilisateur, utilisez la fonction suivante.

```php
echo $product->priceTo('EUR');
```

La méthode `priceTo('XXX')` affiche le prix du produit converti dans la devise choisie sous forme de chaîne formatée selon les paramètres de sCommerce.

Pour obtenir le prix dans la devise choisie sous forme de nombre sans mise en forme, utilisez `priceToNumber('XXX')`.

## Taux de change

Dans les paramètres, choisissez les devises disponibles et la devise principale. L’onglet Devises apparaît dès que plusieurs devises sont actives. Le sens A → B a son propre coefficient, par exemple 50.55 ou 0.012345. Saisissez le taux inverse séparément. Les taux ne sont pas récupérés automatiquement. Ils sont enregistrés dans `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Une paire absente utilise le taux 1. Une valeur nulle saisie explicitement ne garantit pas une conversion à 1:1. Réglez la précision d’affichage des prix indépendamment de celle des taux.

## Sélecteur de devise de la boutique

Activez les devises dans les paramètres de Commerce et définissez les taux des paires nécessaires. Si un taux manque, la valeur `1` s’applique. La méthode `getCurrencies()` renvoie le répertoire des devises. Pour le sélecteur, utilisez la liste de la boutique `basic.available_currencies`.

Ajoutez cette route POST au fichier de routes chargé par le fournisseur de services du projet. Il appartient au projet d’enregistrer `/shop/currency`, car sCommerce ne le fait pas. Le middleware `web` protège le formulaire contre les attaques CSRF. Enregistrez le choix dans `$_SESSION`, d’où sCommerce le lit.

```php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Seiger\sCommerce\Facades\sCommerce;

Route::middleware('web')->post('/shop/currency', function (Request $request) {
    $data = $request->validate([
        'currency' => ['required', 'string'],
    ]);

    $currency = strtoupper(trim($data['currency']));
    $allowed = (array) sCommerce::config('basic.available_currencies', []);

    abort_unless(in_array($currency, $allowed, true), 422);

    $_SESSION['currency'] = $currency;

    return back();
})->name('shop.currency');
```

Ajoutez le sélecteur au modèle Blade.

```blade
<form method="POST" action="{{ route('shop.currency') }}">
    @csrf

    <select name="currency" onchange="this.form.submit()">
        @foreach((array) sCommerce::config('basic.available_currencies', []) as $code)
            <option value="{{ $code }}"
                @selected(sCommerce::currentCurrency() === $code)>
                {{ $code }}
            </option>
        @endforeach
    </select>

    <button type="submit">Changer de devise</button>
</form>
```

La route vérifie que le code correspond à une devise activée dans la boutique, l’enregistre dans la session en cours et redirige le visiteur vers la page précédente. sCommerce consulte d’abord la session, puis le cookie `currency`. En l’absence de choix, il utilise `basic.main_currency`. Cet exemple ne crée pas de cookie persistant.

Conservez la redirection, car `currentCurrency()` met la devise en cache pour la durée de la requête. La requête suivante affiche les prix et recalcule les totaux du panier dans la devise choisie. Avec AJAX, rechargez la page après l’enregistrement réussi, sans générer les prix dans la même requête. Placez le sélecteur avant le passage de commande. Il ne change pas la devise d’une commande déjà créée.

## Devise d’une commande enregistrée

Le sélecteur de la boutique agit sur la session en cours. Dans les [détails de la commande](../user-guide.md), le gestionnaire peut changer la devise après un paiement. `OrderCurrency::options()` inclut la devise actuelle et celles de `basic.available_currencies`. La conversion de UAH en USD exige un taux `UAH_USD` fini et strictement positif. Ni le taux inverse ni la valeur par défaut de 1 ne remplacent un taux manquant.

Dans `details[payment]`, envoyez la devise initiale `source_currency`, la devise cible `currency` et le taux `rate` de l’aperçu. Le serveur vérifie le taux en vigueur. Si le taux ou la devise initiale a changé, rechargez la commande après la réponse 409. Une devise indisponible ou un taux manquant entraîne une réponse 422.

`OrderCurrency::convert()` convertit les prix enregistrés, les frais de livraison, les remises, les taxes, les totaux et les échéances de paiement. Les prix unitaires sont arrondis à cinq décimales et le total à deux. Les champs `payment_link` et `payment_url` sont supprimés de `payment_info`. Cette suppression ne révoque pas le lien chez le prestataire. Le [journal des paiements](./payments/index.md) explique le traitement des versements antérieurs.
