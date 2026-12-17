---
id: api
title: Intégration API
sidebar_position: 7
---

## Paquet sCommerce API

sCommerce n'enregistre plus les fournisseurs d'itinéraires `sApi`. Les paramètres d'échange de données pour les catégories, les produits, les ordres, les paiements, les états et les taux de change sont fournis par le paquet `seiger/scommerce-api` distinct.

Installez `seiger/sapi` et `seiger/scommerce-api` dans le projet lorsque l'intégration API est nécessaire. Le paquet `scommerce-api` possède les métadonnées `extra.sapi.route_providers`, de sorte qu'il peut exposer les paramètres de `/api/v1/*` sans conflit avec le paquet de stockage.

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

### Langue des requêtes de la boutique

Avec **sLang**, la langue provient du préfixe URL (`/en/...`), mais les routes `scommerce/*` n'ont pas de préfixe. Ces itinéraires prennent donc la langue de la page qui a envoyé la demande : d'abord à partir de l'en-tête `X-sCommerce-Locale`, sinon à partir du préfixe de langue d'un même hôte `Referer`. La valeur doit être l'un des langages front-end de sLang ; tout le reste est ignoré et la langue par défaut est utilisée. La commande `lang`, titres de produit dans les réponses de panier et généré des liens puis suivre cette langue.

Les navigateurs envoient un `Referer` d'origine identique avec le chemin par défaut. Si votre site définit un `Referrer-Policy` qui supprime le chemin (`no-referrer`, `origin`, `strict-origin`), envoyez l'en-tête des scripts personnalisés rendus par Blade:

```blade
<script>
    const headers = {'X-sCommerce-Locale': @json(evo()->getLocale())};
</script>
```

Sans sLang, l'en-tête est ignoré.

## Téléversements CSV

L'import CSV exige sTask 2.3.3 ou plus récent. Les nouveaux CSV vont dans `storage/uploads`.
`storage/stask/uploads` est deprecated pour les téléversements, mais reste autorisé
pour les anciens fichiers explicitement enregistrés. Les autres workers migrent séparément.
Transmettez l'`upload_id` de la réponse de téléversement à l'action `import`.
Il appartient au gestionnaire connecté, au worker et à une seule tâche. Un chemin
ou `filename` n'autorise pas l'import. Le lancement et le téléversement exigent
une session manager et le droit `stask`. Téléversez à nouveau les fichiers anciens
non enregistrés ou adoptez-les avec du code serveur fiable via `TaskUploadStorage::register()`.

```php
$task = $worker->createTask('import', ['upload_id' => $uploadResponse['upload_id']]);
```

Les justificatifs expirent après sept jours. Utilisez un fichier CSV ordinaire dans
l’un des deux répertoires. Le worker refuse les liens symboliques et les fichiers
modifiés. Il lit le flux ouvert vérifié. Mettez les deux paquets à jour ensemble.

sTask accepte les fichiers jusqu’à 100 Mio. Avant l’import dans sCommerce,
divisez les fichiers de plus de 50 Mio ou de plus de 1 000 000 d’enregistrements
hors en-tête. Les sauts de ligne entre guillemets font partie du même enregistrement.
Les options sont vérifiées avant la mise en file puis à l’exécution.

Mettez à jour sTask et sCommerce ensemble. Répétez l’en-tête dans chaque fichier. Il ne compte pas dans la limite des enregistrements.

- Pour les deux actions, utilisez un caractère ASCII imprimable ou une tabulation
  pour `delimiter` (par défaut `;`), un caractère ASCII visible pour `enclosure`
  (par défaut `"`) et une barre oblique inverse (par défaut) ou une chaîne vide
  pour `escape`. Les caractères doivent être distincts.
- Pour `import`, fournissez `upload_id`. `batch_size` est un entier de 1 à 1000
  (100 par défaut). Laissez `use_temp_table` désactivé.
- Pour `export`, `add_bom` est activé par défaut. Les options booléennes acceptent
  `true`, `false`, `1`, `0` ou leur équivalent sous forme de chaîne.

## Personnalisation dans le projet

Les paramètres spécifiques au projet peuvent encore être enregistrés par `core/custom/composer.json` sous `extra.sapi.route_providers`. La découverte sApi donne la priorité aux descripteurs personnalisés par rapport aux descripteurs fournisseurs pour la même clé `{version}/{endpoint}`.

## Nouvelle tentative de paiement d’une commande enregistrée

`POST /scommerce/pay-order/{method?}` exige le jeton CSRF de la session et la clé opaque `order` de la commande. Son ID numérique ne suffit pas. Si `user_id > 0`, le propriétaire doit être connecté à la boutique. Pour un invité, la clé donne accès à sa commande. Si la commande est introuvable, supprimée, ambiguë ou inaccessible, le serveur renvoie `404` avant tout appel au prestataire.

L’instance enregistrée dans `payment_info.method` fait foi. Toute différence dans l’URL ou dans `payment_method` entraîne une réponse `409`. Le serveur prépare `order`, `payment`, `payment_method` et `checkout_context` à partir de la commande enregistrée. Le client ne peut remplacer ni `cost`, `products`, `currency`, `payment_info` ou `payment_request`, ni le propriétaire, les coordonnées ou le mode de test. Les champs arbitraires de la requête ne parviennent pas à `processPayment()`.

Les paiements reçus, remboursés, contestés ou en attente de vérification ne déclenchent aucun nouvel encaissement. Une somme reçue ou réservée bloque un nouveau paiement intégral. Seules les méthodes implémentant `InstallmentPaymentMethodInterface` peuvent prélever le solde ou l’échéance exigible. Rapprochez les anciens paiements partiels et autorisations de montant inconnu. Le serveur renvoie `409` si rien n’est dû et `422` si l’échéancier est incompatible. Les codes d’erreur, y compris `503`, sont conservés. La réponse d’erreur exclut les associations internes et les URL.

La passerelle verrouille la ligne, vérifie à nouveau la commande et réutilise la tentative. Avant l’appel externe, enregistrez une réservation durable ou utilisez l’idempotence documentée par le prestataire. `payOrder()` ne place pas l’appel bancaire dans une transaction susceptible d’annuler la réservation. Les résultats hors ligne `true` et `false` sont convertis en tableaux.
