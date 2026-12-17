---
id: currencies
title: Devises
sidebar_position: 8
---

La liste des devises disponibles de ce magasin, ainsi que leur taux de change, est configurée dans l'onglet Paramètres.

## Devises disponibles

La liste des devises disponibles est présentée selon la norme ISO 4217.

Pour afficher la liste complète des devises disponibles dans votre contrôleur, appelez simplement la méthode `sCommerce::getCurrencies()`. Cela retournera la liste complète disponible pour ISO 4217.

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

Les données monétaires comprennent :
- Nom de la monnaie
- code alphanumérique de la monnaie
- code monnaie numérique
- un symbole international
- le nombre de décimales
- pays de distribution

## Prix du produit et monnaie

Vous avez la possibilité de fixer le prix du produit en fonction de la devise sélectionnée. La devise pour tous les prix des produits est sélectionnée pour le champ Prix. Si vous utilisez plus d'une devise dans votre magasin, vous devez vous assurer qu'une des devises disponibles pour le site est ajoutée à la session utilisateur, dont la liste est configurée dans l'onglet **Administration → Modules → Commerce → Paramètres**.

Vous pouvez utiliser le contrôleur de base de votre site pour définir la monnaie de l'utilisateur par défaut.

```php
if (!isset($_SESSION['currency'])) {
    $_SESSION['currency'] = 'USD';
}
```

Si cela n'est pas fait, la monnaie par défaut de l'utilisateur sera la monnaie sélectionnée comme **Monnaie principale** dans la configuration du magasin.

S'il est nécessaire d'afficher le prix du produit indépendamment de la sélection de devises de l'utilisateur, utilisez la fonction suivante:

```php
echo $product->priceTo('EUR');
```

La méthode `priceTo('XXX')` affichera le prix du produit converti en monnaie sélectionnée sous la forme d'une chaîne formatée selon la configuration sCommerce.

Si vous voulez obtenir seulement un numéro non formaté avec le prix dans la devise sélectionnée, utilisez la méthode `priceToNumber('XXX')`.

## Taux de change

Dans les paramètres, choisissez les devises disponibles et la devise principale. L’onglet Devises apparaît dès que plusieurs devises sont actives. Le sens A → B a son propre coefficient, par exemple 50.55 ou 0.012345. Saisissez le taux inverse séparément. Les taux ne sont pas récupérés automatiquement. Ils sont enregistrés dans `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Une paire absente utilise le taux 1. Une valeur nulle saisie explicitement ne garantit pas une conversion à 1:1. Réglez la précision d’affichage des prix indépendamment de celle des taux.


## Sélecteur de devise de la boutique

Activer les devises dans les paramètres Commerce et configurer les taux de conversion pour les paires que vous utilisez. Un taux d'absence par défaut est `1`. `getCurrencies()` retourne le répertoire des devises; le commutateur doit utiliser la liste de la boutique `basic.available_currencies`.

Ajoutez cette route POST à votre projet. `/shop/currency` est un itinéraire de projet; sCommerce ne l'enregistre pas. L'intergiciel `web` fournit la protection de formulaire CSRF. Enregistrez le choix dans `$_SESSION`. sCommerce lit cette valeur.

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

Ajoutez le commutateur à votre modèle Blade :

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

    <button type="submit">Change currency</button>
</form>
```

L'itinéraire valide le code sélectionné par rapport aux devises activées par la boutique, le stocke pour la session en cours et redirige. sCommerce lit la session d'abord, puis le cookie `currency`, et utilise autrement `basic.main_currency`. Cet exemple ne crée pas de cookie persistant.

Gardez la redirection : `currentCurrency()` cache la monnaie pour la requête en cours. La demande suivante affiche les prix et recalcule les totaux du panier dans la devise sélectionnée. Pour une implémentation AJAX, rechargez la page après avoir réussi à écrire au lieu de rendre les prix dans la même demande. Placez la commutation de monnaie avant le départ; il ne change pas la monnaie d'une commande existante.
