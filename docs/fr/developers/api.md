---
id: api
title: Intégration API
sidebar_position: 7
---

## Paquet sCommerce API

sCommerce n’enregistre plus lui-même les fournisseurs de routes `sApi`. Le paquet distinct `seiger/scommerce-api` fournit les points d’accès pour échanger les catégories, produits, commandes, paiements, statuts et taux de change.

Si le projet nécessite une intégration par API, installez `seiger/sapi` et `seiger/scommerce-api`. Le paquet `scommerce-api` gère les métadonnées `extra.sapi.route_providers` et peut ainsi exposer les points d’accès `/api/v1/*` sans conflit avec le paquet de la boutique.

## Requêtes liées à la session de la boutique

Les requêtes POST vers `scommerce/add-to-cart`, `remove-from-cart`, `set-order-data`,
`process-order`, `pay-order/{method?}`, `quick-order`, `wishlist`, `vat-display`
et `container-exchange` exigent le jeton CSRF courant de la session Evo.
Cette règle s’applique aux invités et aux clients connectés, avec ou sans suffixe d’URL conviviale.
Ces routes de la boutique sont liées à la session. Les routes d’intégration distinctes `/api/v1/*` ont leur propre mécanisme d’autorisation.

Envoyez `csrf_token()` dans le champ `_token` du formulaire ou du corps JSON, ou dans l’en-tête
`X-CSRF-TOKEN`, avec le cookie de session. Le jeton du corps est prioritaire.
Les paramètres URL, un cookie contenant seulement un jeton et `X-Requested-With`
ne suffisent pas. Un jeton absent ou invalide renvoie un JSON HTTP `403` avec
`success: false` et `error_code: csrf_token_mismatch` avant l’exécution du traitement.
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

### Langue des requêtes de la boutique

Avec **sLang**, le préfixe de l’URL (`/en/...`) détermine la langue de la page. Les routes `scommerce/*` n’ont pas de préfixe. sCommerce vérifie d’abord l’en-tête `X-sCommerce-Locale`. S’il est vide ou si la langue indiquée ne figure pas parmi les langues de la boutique, sCommerce vérifie le préfixe dans `Referer` sur le même hôte. À défaut de langue correspondante, la langue par défaut s’applique. Ce choix détermine le champ `lang` de la commande, les noms des produits dans la réponse du panier et les liens générés.

Pour les requêtes de même origine, le navigateur transmet généralement le chemin dans `Referer`. Si `Referrer-Policy` masque le chemin (`no-referrer`, `origin`, `strict-origin`), ajoutez l’en-tête dans votre script Blade personnalisé.

```blade
<script>
    const headers = {'X-sCommerce-Locale': @json(evo()->getLocale())};
</script>
```

Sans sLang, l’en-tête est ignoré.

## Téléversements CSV

L’import CSV exige sTask 2.3.3 ou plus récent. Les nouveaux CSV vont dans `storage/uploads`.
Le répertoire `storage/stask/uploads` est obsolète pour les nouveaux téléversements, mais reste autorisé
pour les anciens fichiers explicitement enregistrés. Les autres workers migrent séparément.
Transmettez l’`upload_id` de la réponse de téléversement à l’action `import`.
Il appartient au gestionnaire connecté, au worker et à une seule tâche. Un chemin
ou `filename` n’autorise pas l’import. Le lancement et le téléversement exigent
une session du gestionnaire et le droit `stask`. Téléversez à nouveau les anciens fichiers
non enregistrés ou enregistrez-les dans du code serveur de confiance via `TaskUploadStorage::register()`.

```php
$task = $worker->createTask('import', ['upload_id' => $uploadResponse['upload_id']]);
```

L’enregistrement du téléversement est valable sept jours. Utilisez un fichier CSV ordinaire dans
l’un des deux répertoires. Le worker refuse les liens symboliques et les fichiers
modifiés. Il lit le fichier via un flux ouvert et vérifié.

sTask accepte les fichiers jusqu’à 100 Mio. Avant l’import dans sCommerce,
divisez les fichiers de plus de 50 Mio ou de plus de 1 000 000 d’enregistrements
hors en-tête. Les sauts de ligne entre guillemets font partie du même enregistrement.
Les options sont vérifiées avant la mise en file puis à l’exécution.

Mettez à jour sTask et sCommerce ensemble. Conservez l’en-tête dans chaque partie.

- Pour les deux actions, utilisez un caractère ASCII imprimable ou une tabulation
  pour `delimiter` (par défaut `;`), un caractère ASCII visible pour `enclosure`
  (par défaut `"`) et une barre oblique inverse (par défaut) ou une chaîne vide
  pour `escape`. Les caractères doivent être distincts.
- Pour `import`, fournissez `upload_id`. `batch_size` est un entier de 1 à 1000
  (100 par défaut). Laissez `use_temp_table` désactivé.
- Pour `export`, `add_bom` est activé par défaut. Les options booléennes acceptent
  `true`, `false`, `1`, `0` ou leur équivalent sous forme de chaîne.

## Personnalisation dans le projet

Vous pouvez toujours enregistrer les points d’accès propres au projet via `core/custom/composer.json` dans la section `extra.sapi.route_providers`. Pour une même clé `{version}/{endpoint}`, sApi privilégie les descripteurs personnalisés lors de la détection des routes.

## Nouvelle tentative de paiement d’une commande enregistrée

`POST /scommerce/pay-order/{method?}` exige le jeton CSRF de la session et la clé opaque `order` de la commande. Son ID numérique ne suffit pas. Si `user_id > 0`, le propriétaire doit être connecté à la boutique. Pour un invité, la clé donne accès à sa commande. Si la commande est introuvable, supprimée, ambiguë ou inaccessible, le serveur renvoie `404` avant tout appel au prestataire.

Le mode de paiement provient de `payment_info.method`. Si l’URL ou le champ `payment_method` du corps de la requête désigne une autre instance configurée, le serveur renvoie `409`. La passerelle reçoit la commande enregistrée avec les valeurs de `order`, `payment`, `payment_method` et `checkout_context` établies côté serveur. Les tentatives de modification de `cost`, `products`, `currency`, `payment_info`, `payment_request`, du propriétaire, du téléphone, des métadonnées ou des indicateurs de test et de production n’affectent pas les données de paiement. Aucun champ arbitraire du client n’est transmis à `processPayment()`.

Les opérations payées, remboursées, contestées ou non confirmées ne déclenchent aucun nouveau paiement. Si des fonds sont déjà reçus ou réservés, le montant total n’est pas demandé à nouveau. Seuls les modes qui implémentent `InstallmentPaymentMethodInterface` autorisent les paiements partiels. Le registre détermine la prochaine échéance et le solde exact. Les anciens paiements partiels ou autorisations de montant inconnu nécessitent un rapprochement. Un solde indisponible donne `409` et un échéancier non pris en charge donne `422`. La réponse HTTP conserve le code de refus ou le code `503` de la passerelle. En cas d’échec, elle contient uniquement les champs d’erreur, sans association interne ni URL.

La passerelle verrouille la ligne, vérifie à nouveau la commande et réutilise la tentative. Avant l’appel externe, enregistrez une réservation durable ou utilisez l’idempotence documentée par le prestataire. `payOrder()` ne place pas l’appel bancaire dans une transaction susceptible d’annuler la réservation. Les résultats hors ligne `true` et `false` sont convertis en tableaux.
