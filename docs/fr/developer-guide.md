# Prix dynamiques

`sPriceResolver` est la source unique de `price`, `oldPrice`, `priceAsFloat` et `oldPriceAsFloat` pour le modèle produit, la vitrine, le panier et le checkout.

Lorsque sPricing est disponible, il reçoit le contexte de l'utilisateur courant. Sinon, sCommerce conserve la règle historique `price_special` / `price_regular`.

Les données produit et page mises en cache restent neutres. Le resolver applique le prix utilisateur dans la requête, ce qui évite toute fuite de prix dans le cache partagé.

## CSRF pour les requêtes de la vitrine

Les requêtes POST vers `scommerce/add-to-cart`, `remove-from-cart`, `set-order-data`,
`process-order`, `pay-order/{method?}`, `quick-order`, `wishlist`, `vat-display`
et `container-exchange` exigent le jeton CSRF courant de la session Evo.
Cela concerne les visiteurs et les clients connectés, avec ou sans suffixe URL.
Les routes d'intégration séparées `/api/v1/*` conservent leur propre authentification.

Envoyez `csrf_token()` dans `_token` du corps formulaire/JSON ou dans l'en-tête
`X-CSRF-TOKEN`, avec le cookie de session. Le jeton du corps est prioritaire.
Les paramètres URL, un cookie contenant seulement un jeton et `X-Requested-With`
ne suffisent pas. Un jeton absent ou invalide renvoie un JSON HTTP `403` avec
`success: false` et `error_code: csrf_token_mismatch` avant l'exécution du traitement.
Rechargez la page après un changement de jeton ; ne rejouez pas automatiquement
les opérations refusées.

```blade
<meta name="csrf-token" content="{{ csrf_token() }}">
<form method="post" action="{{ route('sCommerce.processOrder') }}">
    @csrf
    <button type="submit">Passer la commande</button>
</form>
```

```javascript
fetch('/scommerce/set-order-data', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    },
    body: JSON.stringify({email: 'customer@example.com'})
});
```

Les scripts du panier et `callApi()` envoient le jeton meta ou celui rendu dans
leur vue Blade. Générez les fragments HTML/scripts contenant un jeton par session
et excluez-les du cache partagé des pages/CDN. Les formulaires et scripts de
commande personnalisés doivent aussi envoyer le jeton. Les routes
`payment-callback/*` restent hors de ce middleware ; le moyen de paiement
authentifie le callback.
