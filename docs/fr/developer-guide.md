# Prix dynamiques

`sPriceResolver` est la source unique de `price`, `oldPrice`, `priceAsFloat` et `oldPriceAsFloat` pour le modèle produit, la vitrine, le panier et le checkout.

Lorsque sPricing est disponible, il reçoit le contexte de l'utilisateur courant. Sinon, sCommerce conserve la règle historique `price_special` / `price_regular`.

Les données produit et page mises en cache restent neutres. Le resolver applique le prix utilisateur dans la requête, ce qui évite toute fuite de prix dans le cache partagé.

## Module du gestionnaire

`sCommerce::moduleUrl()` fournit le chemin sans jeton CSRF. Le serveur doit acheminer `<manager>/modules/<id>` vers `<manager>/index.php`. Les vues intégrées utilisent GET. Les modifications et les pages tierces exigent POST avec `_token` dans le corps ou le champ HTTP `X-CSRF-TOKEN`. Utilisez `sCommerce::tabRender()` pour les onglets tiers.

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

- Pour les deux actions, utilisez un caractère ASCII imprimable ou une tabulation
  pour `delimiter` (par défaut `;`), un caractère ASCII visible pour `enclosure`
  (par défaut `"`) et une barre oblique inverse (par défaut) ou une chaîne vide
  pour `escape`. Les caractères doivent être distincts.
- Pour `import`, fournissez `upload_id`. `batch_size` est un entier de 1 à 1000
  (100 par défaut). Laissez `use_temp_table` désactivé.
- Pour `export`, `add_bom` est activé par défaut. Les options booléennes acceptent
  `true`, `false`, `1`, `0` ou leur équivalent sous forme de chaîne.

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

## Relancer le paiement d’une commande enregistrée

`POST /scommerce/pay-order/{method?}` exige un jeton CSRF et `order`, l’identifiant
opaque de la commande, plutôt que son ID numérique. Une commande liée à un compte
exige la session web de son propriétaire ; pour un invité, l’identifiant secret
autorise l’accès. Une commande inconnue ou appartenant à un autre client renvoie
`404` avant tout appel de paiement. La méthode doit correspondre exactement à
`payment_info.method`, y compris l’instance configurée.

La passerelle reçoit les montants, produits, devise, coordonnées et contexte
test/live enregistrés. Les champs du client ne remplacent pas ces valeurs.
Un paiement reçu, remboursé, contesté ou en cours de vérification ne déclenche
aucun nouvel encaissement. Les paiements partiels exigent
`InstallmentPaymentMethodInterface` et le solde calculé depuis le ledger.
Les montants partiels anciens inconnus nécessitent un rapprochement.
Les codes de refus `404`/`409`/`422` et les erreurs `503` restent dans le statut
HTTP ; les erreurs n’exposent aucun lien de paiement interne. La passerelle gère
le verrouillage, la nouvelle vérification et la réservation durable avant création,
ou utilise l’idempotence documentée du prestataire.

## Affichage du paiement sur la page de confirmation

`payButton()` recharge les données enregistrées. IDs, clés et tableaux sont seulement
des indications de recherche. Une commande liée à un compte exige son propriétaire
web ; une session manager seule ne suffit pas. Un invité doit fournir la véritable
clé `order` dans la requête ou un reçu de sa session checkout. Un tableau chargé
par le contrôleur ne confère aucun accès. Checkout et commande rapide conservent
au plus 20 empreintes de clés ; l’affichage les lit sans en créer. Une clé
explicitement incorrecte est refusée même en présence d’un reçu de session.

Les paiements reçus, remboursés ou contestés n’affichent aucune action de paiement.
Montant et devise viennent de la commande ou du ledger. L’affichage ne doit appeler
aucune API de paiement, traiter aucun callback, rediriger ni modifier les finances.
Les passerelles utilisent `PaymentView::order()` et `PaymentView::data()`.
Les contrôleurs autorisent séparément les détails avant leur affichage ; liens
de paiement et fragments CSRF ne doivent pas être mis en cache entre visiteurs.


## Autorisations des actions du manager

| Autorisation | Actions |
| --- | --- |
| `scommerce_orders_edit` | Commandes, statuts, répétitions, expéditions et quantités réelles |
| `scommerce_catalog_edit` | Produits, attributs, contenu, tri, duplication et suppression du catalogue |
| `scommerce_reviews_edit` | Modification et suppression des avis |
| `scommerce_payments_manage` | Paramètres de paiement, identifiants, tests de connexion et enregistrement des méthodes |
| `scommerce_deliveries_manage` | Paramètres de livraison, prix et enregistrement des méthodes |
| `scommerce_currencies_manage` | Taux de change |

Exécutez les migrations du paquet avec `php artisan migrate` dans le core du CMS. Seul le rôle administrateur 1 reçoit automatiquement les six nouvelles autorisations. Attribuez explicitement les droits nécessaires aux autres rôles, puis reconnectez-vous au manager pour actualiser la session.

Chaque action exige une session manager validée et `exec_module`. Les commandes existantes, le catalogue et les avis restent consultables ; les commandes de modification suivent leurs autorisations. Les vues de configuration exigent le droit de gestion correspondant. La suppression des commandes et les paramètres globaux nécessitent toujours `settings`. Les actions financières conservent leurs droits capture/refund/cancel/record. Une modification manuelle du statut de paiement exige record, plus refund/capture pour les états de remboursement/autorisation concernés et cancel pour réinitialiser ou refuser le paiement ; les deux états sont vérifiés.

Les modifications exigent un POST réel avec un jeton CSRF dans le corps ou l’en-tête `X-CSRF-TOKEN` ; un jeton présent uniquement dans l’URL ne suffit pas. Adaptez vos liens de suppression/duplication et vos formulaires. Les tests de connexion utilisent également POST. La consultation des listes de paiement/livraison n’enregistre plus les méthodes : utilisez **Enregistrer les méthodes disponibles**.

La politique de galerie par défaut exige également `scommerce_catalog_edit` pour écrire, en conservant les droits fichiers du CMS. Les politiques personnalisées et handlers externes doivent effectuer leurs propres contrôles. CMS ModuleAccess reste requis. Modifier le checkout du paquet ne migre aucun site automatiquement.


## Enregistrement des avis dans le manager

`ReviewActionController` vérifie POST, CSRF et `scommerce_reviews_edit`, puis transmet le corps à `ReviewWriter`. Champs autorisés : `product`, `parent`, `rating`, `published`, `name`, `title`, `message`, `pros`, `cons`, `image`. Les clés inconnues et nouvelles colonnes de base ne deviennent pas modifiables automatiquement. Les valeurs `user`, `lang`, `created_at`, `updated_at` et `id` du payload sont ignorées ; un `i` validé désigne l’avis. Un ID positif absent renvoie 404.

La note est un entier de 1 à 5, la visibilité 0/1. Nom, titre, avantages et inconvénients sont des textes UTF-8 de 255 caractères au maximum ; le message conserve la limite MEDIUMTEXT. `product=0` permet un avis général ; les ID positifs doivent exister. `parent=0` indique un avis indépendant. Les ancêtres doivent concerner le même produit et la même langue, sans cycle et sur 100 niveaux maximum. Un avis avec des réponses ne peut être supprimé ni déplacé sans modifier d’abord les liens des réponses.

Les nouveaux avis reçoivent `user=0`, les horodatages serveur et la langue `base` ; une réponse hérite de la langue du parent validé. Les auteurs, langues et dates de création existants sont conservés. La date du formulaire est en lecture seule. La photo peut être conservée ou retirée ; aucun nouveau chemin/URL arbitraire n’est accepté. Seule la référence est effacée.

La validation précède les écritures. L’avis et sa contribution aux votes sont enregistrés ou annulés ensemble sous verrouillage transactionnel. Modifier le texte ou répéter l’enregistrement n’ajoute pas de vote. Le cache est invalidé après commit dans le bootstrap CMS normal. Aucune nouvelle migration ou dépendance Composer n’est requise ; les formulaires personnalisés doivent respecter les mêmes champs.

## Recherche de produits et pertinence

`sProduct::search()` lie les phrases et mots recherchés dans `points` et WHERE. Les champs sont fixes : SKU, titre, titre long, introduction et contenu de la traduction sélectionnée. La grammaire de requête protège les identifiants, y compris les préfixes de table avec tiret. Les valeurs saisies ne deviennent pas de la syntaxe SQL.

Une phrase normalisée complète rapporte 10 points par champ ; chaque mot trouvé ajoute 1 point par champ. `focused` exige la phrase dans un champ ; `all_words` exige tous les mots, éventuellement répartis entre les champs ; `blurred` et les modes inconnus acceptent un mot quelconque. Les répétitions conservent leur poids. La pagination suit le classement.

`%` et `_` conservent leur fonction de jokers LIKE. Sans `search`, aucun score n’est ajouté. Une valeur vide ou composée uniquement de balisage ajoute le score de phrase vide sans filtrage par mots. Les mots courts non vides restent pris en charge. La casse et les accents dépendent de la collation de la base.

Le manager et la boutique partagent ce scope avec leurs propres règles de visibilité et de tri secondaire. Un contrôleur de projet peut appliquer des seuils de longueur et des conditions AJAX différents. Test dédié : `tests/standalone/scommerce-product-search.php` ; commandes et limites : `tests/standalone/README.product-search.md`.

## Recherche d’attributs

`sAttribute::lang($locale)->search()` recherche dans `pagetitle`, `longtitle`, `introtext` et `content` de la traduction choisie, avec repli sur base. La grammaire de requête protège les colonnes corrélées, y compris les préfixes de table avec tiret ; langue et motifs restent des valeurs liées.

Après la normalisation existante du balisage et de la ponctuation, seuls les mots de plus de deux caractères Unicode restent. Un mot quelconque peut correspondre à un champ quelconque ; chaque mot ajoute un point par champ correspondant, répétitions comprises. Aucun bonus de phrase ni mode de recherche des produits ne s’applique. `%` et `_` conservent leur fonction de jokers LIKE dans les mots retenus ; les alias sont exclus. Sans search, aucun score ; une valeur présente sans mot retenu ajoute zéro point sans filtrage.

Le manager conserve son tri secondaire, sa pagination et les attributs non publiés ; `active()` les exclut explicitement. Tests distincts du modèle, des traductions et du manager, avec leurs limites : `tests/standalone/README.attribute-search.md`.

## Langue dans les requêtes CSV

CSV lie les valeurs de langue dans WHERE et le tri CASE. Les sources d’alias existantes préfèrent `en` à la langue configurée ; les lectures SEO préfèrent `base` à la langue par défaut. Le SEO importé pour la langue par défaut est associé à base et peut réutiliser une ancienne ligne de cette langue. Les langues cibles explicites restent liées. Les filtres de ressource, type et domaine sont conservés.

La normalisation de configuration et les parseurs d’en-têtes indexés gardent leur comportement ; les valeurs liées ne valident pas les codes de langue. Les réglages globaux relèvent de CMS/sLang ; l’import CSV n’écrit pas `s_lang_default`. Fixtures distinctes de configuration, en-têtes et SQL, PHP 8.4/8.5/8.6 et limites : `tests/standalone/README.csv-languages.md`.

## Requêtes checkout répétées

Pendant la transition, `process-order` et `quick-order` acceptent le header facultatif `Idempotency-Key` ou le champ form/JSON `idempotency_key`. Exécutez la migration checkout submissions avant activation. Une clé aléatoire désigne un achat : conservez-la pour les répétitions et utilisez une nouvelle clé pour un nouvel achat. Sans clé, le comportement historique reste sans protection durable contre les doublons. `callApi` accepte la clé en cinquième argument ; `createCheckoutKey()` génère un UUID.

La requête réserve un reçu unique session/utilisateur/site en base et lie la commande dans sa transaction de sauvegarde. Les répétitions renvoient le résultat conservé et la commande actuelle destinée au client, sans nouvel appel au prestataire ni notification. Les tentatives ouvertes ou ambiguës nécessitent une vérification et ne redémarrent jamais automatiquement. Un échec du prestataire renvoie le même échec et la même commande. CSRF reste obligatoire ; messages et événements restent best effort. La clé conserve le sens de la tentative initiale même si la session change.

Déploiement, cycle des clés, statuts HTTP et limites des tests PHP 8.4/8.5/8.6 et parallèles : `tests/standalone/README.checkout-submissions.md`.

## Données de livraison

Les mises à jour partielles utilisent les règles du mode sélectionné même sans renvoyer son nom. Changer de mode supprime l’ancienne adresse et le prix. Seuls les champs scalaires/null explicitement validés sont conservés ; un conteneur array n’autorise pas les enfants inconnus. Les jokers limités et les anciens champs racine explicites restent possibles, contrairement aux modes inactifs et aux jokers delivery globaux. Prix, suivi, identifiants d’expédition, statut et état du prestataire restent côté serveur.

Avant sauvegarde, checkout valide la livraison après le rafraîchissement autoritatif du panier et recalcule son coût. Pickup accepte l’ancienne chaîne d’adresse ou l’indice d’un lieu configuré du widget. Le manager échappe libellés et valeurs et affiche les anciennes données imbriquées comme texte. Aucune migration nécessaire. Les formats d’adresse et la logique du prix restent sous la responsabilité du prestataire.

Fixtures, PHP 8.4/8.5/8.6, compatibilité et limites : `tests/standalone/README.delivery-input.md`.

## Fichiers de langue locaux

L’enregistrement du module utilise la langue personnelle du gestionnaire dans la session ou, à défaut, la langue globale du cache généré. `LanguageFile` accepte un identifiant de locale unique et un fichier lisible dont le chemin canonique reste dans le répertoire des langues ; les locales invalides ou absentes utilisent `en`. Le cache est lu comme du texte. Google Merchant Feed applique le même contrôle aux fichiers des pays. Les espaces de traduction du CMS et les surcharges du projet sont conservés. Tests de régression et limites : `tests/standalone/README.language-files.md`.

## Diagnostic Payments dans le gestionnaire

Une erreur de découverte ou d’affichage ignore le candidat ou la ligne concernée et laisse le traitement des autres méthodes continuer. Les avertissements du canal existant `scommerce` contiennent uniquement l’étape, le nom de classe configuré et le type d’exception, sans message, objet/trace d’exception, identifiants, paramètres ni données de requête. Une panne du journal ne bloque pas les autres méthodes. Les configurations enregistrées et la requête de pagination sont conservées ; la découverte parcourt toujours la classmap Composer. Tests et limites : `tests/standalone/README.payment-manager-diagnostics.md`.

## Découverte automatique des méthodes

La découverte des paiements et livraisons lit les déclarations PHP de la classmap Composer optimisée existante sans exécuter les fichiers non pertinents. Les imports de namespaces, alias et héritages indirects de classes/interfaces déterminent les candidats ; Reflection confirme ensuite l’interface et exclut les classes abstraites. Les méthodes tierces restent découvertes automatiquement, sans nouveau registre. Les configurations enregistrées et identifiants d’instance sont conservés ; un SDK de livraison indisponible ne bloque plus les autres lignes. Les alias/déclarations créés uniquement à l’exécution nécessitent une classe déjà chargée, leur héritage ne pouvant être déduit statiquement en toute sécurité. PHP tokenizer est requis. Tests et limites : `tests/standalone/README.method-discovery.md`.

## Messages de commande enregistrée

La commande standard et rapide renvoie la traduction de la clé existante `sCommerce::order.success` depuis `lang/<locale>/order.php` dans les six langues du paquet. Les traductions courantes/de repli configurées et les surcharges namespace/JSON du projet sont prioritaires ; en l’absence de texte utilisable, l’anglais est employé, même sans langue de repli du CMS. Les réglages globaux restent inchangés et le message ne confirme pas le paiement. Une clé brute dans une ancienne réponse réussie rejouée est traduite sans modifier le résultat enregistré ni répéter les effets ; les messages textuels et réponses d’erreur enregistrés sont conservés. Aucune migration nécessaire. Tests et limites : `tests/standalone/README.order-messages.md`.

## Filtrer les commandes par instance de paiement

Les options, la sélection et SQL utilisent la valeur complète `key` de `getIdentifier()` (nom et identifiant pour BasePaymentMethod), séparant les instances de même nom. Les paramètres du prestataire ne peuvent pas remplacer `key` dans `getPayments()` ou `getPayment()`. Les nouvelles URL utilisent `payment_method[]=card_A&payment_method[]=card_B` pour conserver les valeurs ; les anciennes clés scalaires et URL CSV intégrées telles que `payment_method=cash,bank_invoice` restent valides. Un nom de base ne sélectionne pas d’instances arbitraires. Modifier/réinitialiser le menu conserve les autres filtres et réinitialise la pagination. Le format des clés enregistrées reste inchangé ; aucune migration nécessaire. Tests et limites : `tests/standalone/README.order-payment-filter.md`.


## Miniatures des produits dans le gestionnaire

Les deux variantes Top products du tableau de bord et la liste des produits utilisent `ManagerProductImage::url()`. Les couvertures locales et les images matricielles distantes conservent le redimensionnement et les images de remplacement de sGallery. Les URL SVG HTTP(S) restent des sources img externes avec leurs paramètres de requête. Cela corrige le préfixe incorrect de l’URL du site reproduit avec sGallery 1.5.2. Blade échappe l’attribut URL. Aucune migration n’est nécessaire. Vérifications à la racine et dans un sous-répertoire, traitement réel par sGallery/GD, PHP 8.4/8.5/8.6 et limites : `tests/standalone/README.manager-product-images.md`.


## Versions des API

Le dernier tag de version vérifié le 10 décembre 2026 est **1.4.2** (`242cf995`). **1.5.0 est prévue et non publiée**. Les mentions `@since 1.5.0` conservées désignent des déclarations API absentes des 38 tags vérifiés. Les comportements attribués à 1.5.0 décrivent la version en développement.

`@since` indique la première version contenant la déclaration API, et non la dernière modification de son implémentation. Les événements typés de commande et de paiement ainsi que les interfaces webhook sont apparus en **1.3.15** ; les stocks, expéditions, quantités mesurées, contexte checkout et divisions de lignes du panier en **1.4.0** ; l’adaptateur facultatif de politique de galerie en **1.4.2**. Les correctifs ultérieurs ne changent pas ces versions d’introduction.

L’équipe prévoit la suppression trois versions mineures après l’annonce de la dépréciation. `@todo [remove@1.5] Remove in sCommerce v1.5` est une échéance convenue. Les versions explicites `@deprecated` et les échéances de suppression sont conservées. La première apparition d’un commentaire dans Git ne détermine pas la date d’annonce convenue.

Les téléversements CSV nécessitent **sTask 2.3.3 ou ultérieur**, avec `TaskUploadStorage` et les preuves de téléversement côté serveur ; 2.3.2 ne contient pas ce service. Composer impose `^2.3.3`. Les API de fichiers et du builder utilisées existent dans **sGallery 1.5.0** ; la politique facultative est enregistrée uniquement si son service d’accès existe. Les preuves par déclaration, tags et commits, les versions corrigées et les mentions prévues figurent dans [version-history.json](../version-history.json).
