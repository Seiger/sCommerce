# Prix dynamiques

`sPriceResolver` fournit les valeurs de `price`, `oldPrice`, `priceAsFloat` et `oldPriceAsFloat` au modèle de produit, au catalogue, au panier et au passage de commande.

Si la classe sPricing est disponible, le résolveur lui transmet le contexte de l’utilisateur actuel. Si le paquet est absent ou ne renvoie aucun prix applicable, sCommerce utilise la règle historique `price_special` / `price_regular` pour préserver la compatibilité avec les boutiques existantes.

Les pages et les modèles mis en cache contiennent des données de produit indépendantes de l’utilisateur. Le résolveur applique le tarif personnalisé uniquement à la requête en cours. Le cache partagé ne peut donc pas divulguer le tarif d’un client à un autre.

## Restauration sécurisée des onglets d’administration

`sCommerce::moduleUrl()` retourne le chemin du module sans jeton CSRF. Pour les liens absolus dans le courriel, utilisez `\Seiger\sCommerce\Services\ManagerUrl::base(true)`. Le serveur web doit router `<manager>/modules/<id>` vers `<manager>/index.php`.

Après la mise à jour, ouvrez le module depuis le menu et actualisez les favoris contenant `a=112`. Lors de la restauration d’un onglet, sCommerce retire de son URL le paramètre `_token` ajouté par le gestionnaire. Rouvrez manuellement les onglets tiers, car le gestionnaire ne répète pas automatiquement les requêtes POST.

Les vues intégrées s’ouvrent par GET. Toutes les pages tierces et les opérations d’écriture exigent une requête POST avec `_token` dans le corps ou l’en-tête `X-CSRF-TOKEN`. Pour les onglets personnalisés, utilisez `sCommerce::tabRender()`. Le code de traitement doit vérifier les droits de l’utilisateur. Après l’enregistrement, redirigez-le vers une vue intégrée.

## Autorisations des actions du gestionnaire

| Autorisation | Actions |
| --- | --- |
| `scommerce_orders_edit` | Modification des commandes et des statuts, renouvellement des commandes, expéditions et quantités réelles |
| `scommerce_catalog_edit` | Produits, attributs, contenu, tri, duplication et suppression dans le catalogue |
| `scommerce_reviews_edit` | Modification et suppression des avis |
| `scommerce_payments_manage` | Paramètres de paiement, identifiants, tests de connexion et enregistrement des méthodes |
| `scommerce_deliveries_manage` | Paramètres de livraison, prix et enregistrement des méthodes |
| `scommerce_currencies_manage` | Taux de change |

Après la mise à jour des fichiers, lancez les migrations du paquet (`php artisan migrate` dans le répertoire core du CMS). La nouvelle migration attribue les six autorisations au seul rôle administrateur d’ID 1. Attribuez explicitement les droits nécessaires aux autres rôles, puis déconnectez-vous et reconnectez-vous au gestionnaire pour actualiser la session. L’accès au module ne donne pas automatiquement le droit d’écriture.

Chaque action intégrée exige `exec_module` et une session validée dans le gestionnaire. Les utilisateurs du module peuvent consulter les commandes enregistrées, le catalogue et les avis. Les boutons d’enregistrement, de création, de duplication et de suppression dépendent de l’autorisation correspondante. Les onglets de configuration et les formulaires d’identification exigent le droit d’administration associé. La suppression des commandes et les paramètres globaux exigent toujours `settings`. Les actions financières conservent les autorisations capture/refund/cancel/record. Modifier manuellement le statut de paiement dans le formulaire de commande exige `scommerce_payment_record`, ainsi que refund ou capture pour les états de remboursement ou d’autorisation concernés et cancel pour réinitialiser ou refuser un paiement. L’ancien et le nouveau statut sont vérifiés pour éviter de supprimer des données de paiement protégées.

Les modifications exigent une véritable requête POST avec un jeton dans le corps ou l’en-tête `X-CSRF-TOKEN`. Un jeton dans l’URL seule ne suffit pas. Convertissez vos liens de suppression et de duplication en requêtes POST et ajoutez le jeton au corps de vos formulaires. L’interface du paquet est déjà à jour. Le test de connexion au prestataire de paiement utilise aussi POST. Consulter les listes des modes de paiement et de livraison n’enregistre plus les modes. Le bouton **Enregistrer les méthodes disponibles** lance une action distincte soumise à autorisation.

La politique par défaut de la galerie produit exige aussi `scommerce_catalog_edit` pour écrire et conserve les droits du CMS sur les documents et les fichiers. Les politiques personnalisées assurent leurs propres contrôles. Le CMS contrôle toujours l’accès au module via ModuleAccess. Les onglets et traitements tiers du gestionnaire doivent vérifier leurs propres autorisations et la protection CSRF. Les modifications dans la copie de travail du paquet ne lancent pas les migrations du site et ne mettent pas à jour les copies installées.

## Enregistrement des détails et liens entre les commandes

Le [formulaire de commande](./user-guide.md) envoie `orderSave`, qui exige le droit `scommerce_orders_edit`. Dans un formulaire personnalisé, envoyez uniquement les modifications appliquées via `details[delivery]`, `details[fields]` et `details[payment]`. Ce dernier groupe exige aussi `scommerce_payment_record`. La présence simultanée d’un tableau `details` non vide et du champ `payment_status` à la racine entraîne une réponse 422.

Pour une correction manuelle, envoyez dans `details[payment]` le montant `total` en devise cible et `amount_reason`. Pour changer le statut, envoyez `status` et `status_reason`. Chaque motif doit contenir du texte. Une modification manuelle du statut ne crée aucune écriture dans le [journal des paiements](./developers/payments/index.md).

La confirmation ouvre un brouillon. Seul `orderRepeatSave` crée la copie. La première entrée de son historique contient l’identifiant de la commande d’origine dans `repeated_from`. À l’ouverture de l’original, `OrderDetails::copyEvents()` utilise ce champ pour retrouver les copies, même anciennes. Ces liens ne nécessitent aucune écriture dans l’historique de l’original.

## Enregistrement des avis dans le gestionnaire

`ReviewActionController` vérifie POST, CSRF et `scommerce_reviews_edit`, puis transmet le corps à `ReviewWriter`. Champs autorisés : `product`, `parent`, `rating`, `published`, `name`, `title`, `message`, `pros`, `cons`, `image`. Les clés inconnues et nouvelles colonnes de base ne deviennent pas modifiables automatiquement. Les valeurs `user`, `lang`, `created_at`, `updated_at` et `id` du payload sont ignorées ; un `i` validé désigne l’avis. Un ID positif inconnu renvoie 404 sans créer de nouvel avis.

La note est un entier de 1 à 5, la visibilité 0/1. Nom, titre, avantages et inconvénients sont des textes UTF-8 de 255 caractères au maximum ; le message conserve la limite MEDIUMTEXT. `product=0` permet un avis général ; les ID positifs doivent exister. `parent=0` indique un avis indépendant. Les ancêtres doivent concerner le même produit et la même langue, sans cycle et sur 100 niveaux maximum. Un avis avec des réponses ne peut être supprimé ni déplacé sans modifier d’abord les liens des réponses.

Les nouveaux avis reçoivent `user=0`, les horodatages serveur et la langue `base` ; une réponse hérite de la langue du parent validé. Les auteurs, langues et dates de création existants sont conservés. La date du formulaire est en lecture seule. Le champ `image` peut conserver sa valeur ou être vidé. Aucun autre chemin ni URL arbitraire n’est accepté. Seule la référence est supprimée, le fichier reste intact.

La validation précède toute écriture. L’enregistrement ou la suppression de l’avis et la modification de sa contribution aux votes se font dans une même transaction avec verrouillage des produits et des avis. Modifier le texte ou enregistrer à nouveau l’avis n’ajoute pas de vote. Un échec du modèle, d’un écouteur ou de l’écriture de l’agrégat annule les deux opérations. Avec l’initialisation standard du CMS, les données visibles en cache sont actualisées après validation de la transaction. Aucune nouvelle migration ni dépendance Composer n’est requise. Les formulaires personnalisés du gestionnaire doivent respecter la même liste de champs.

## Recherche de produits et pertinence

`sProduct::search()` lie les phrases et mots recherchés dans `points` et WHERE. Les champs sont fixes : SKU, titre, titre long, introduction et contenu de la traduction sélectionnée. La grammaire de requête protège les identifiants, y compris les préfixes de table avec tiret. Les valeurs saisies ne deviennent pas de la syntaxe SQL.

Une phrase normalisée complète rapporte 10 points par champ ; chaque mot trouvé ajoute 1 point par champ. `focused` exige la phrase dans un champ ; `all_words` exige tous les mots, éventuellement répartis entre les champs ; `blurred` et les modes inconnus acceptent un mot quelconque. Les répétitions conservent leur poids. La pagination suit le classement.

`%` et `_` conservent leur fonction de jokers LIKE. Sans `search`, aucun score n’est ajouté. Une valeur vide ou composée uniquement de balisage ajoute le score de phrase vide sans filtrage par mots. Les mots courts non vides restent pris en charge. La casse et les accents dépendent de la collation de la base.

Le gestionnaire et l’API publique utilisent cette portée de requête en conservant leurs règles de visibilité et de tri secondaire. Un contrôleur de site peut appliquer un seuil de longueur ou des conditions AJAX différents. La matrice de régression se trouve dans `tests/standalone/scommerce-product-search.php`. Les instructions et limites des tests figurent dans `tests/standalone/README.product-search.md`.

## Recherche d’attributs

`sAttribute::lang($locale)->search()` recherche dans `pagetitle`, `longtitle`, `introtext` et `content` de la traduction choisie, avec repli sur base. La grammaire de requête protège les colonnes corrélées, y compris les préfixes de table avec tiret ; langue et motifs restent des valeurs liées.

Après la normalisation existante du balisage et de la ponctuation, seuls les mots de plus de deux caractères Unicode restent. Un mot quelconque peut correspondre à un champ quelconque ; chaque mot ajoute un point par champ correspondant, répétitions comprises. Aucun bonus de phrase ni mode de recherche des produits ne s’applique. `%` et `_` conservent leur fonction de jokers LIKE dans les mots retenus ; les alias sont exclus. Sans search, aucun score ; une valeur présente sans mot retenu ajoute zéro point sans filtrage.

Le gestionnaire conserve son tri secondaire, sa pagination et les attributs non publiés ; `active()` les exclut explicitement. Tests distincts du modèle, des traductions et du gestionnaire, avec leurs limites : `tests/standalone/README.attribute-search.md`.

## Langue dans les requêtes CSV

CSV lie les valeurs de langue dans WHERE et le tri CASE. Les sources d’alias existantes préfèrent `en` à la langue configurée ; les lectures SEO préfèrent `base` à la langue par défaut. Le SEO importé pour la langue par défaut est associé à base et peut réutiliser une ancienne ligne de cette langue. Les langues cibles explicites restent liées. Les filtres de ressource, type et domaine sont conservés.

La normalisation de configuration et les parseurs d’en-têtes indexés gardent leur comportement ; les valeurs liées ne valident pas les codes de langue. Les réglages globaux relèvent de CMS/sLang ; l’import CSV n’écrit pas `s_lang_default`. Fixtures distinctes de configuration, en-têtes et SQL, PHP 8.4/8.5/8.6 et limites : `tests/standalone/README.csv-languages.md`.

## Requêtes de commande répétées

Pendant la période de transition, `process-order` et `quick-order` acceptent l’en-tête facultatif `Idempotency-Key` ou le champ `idempotency_key` du formulaire ou du corps JSON. Exécutez la migration des soumissions de commande avant d’activer les clés. Chaque clé aléatoire identifie un achat. Réutilisez-la pour toutes les tentatives de cet achat et générez une nouvelle clé pour l’achat suivant. Sans clé, le comportement historique reste inchangé, sans protection persistante contre les doublons. La fonction `callApi` accepte la clé en cinquième argument. La fonction `createCheckoutKey()` génère un UUID.

Une requête avec clé réserve un enregistrement unique en base pour la combinaison session, utilisateur et site. La commande y est associée dans la transaction qui l’enregistre. Une nouvelle tentative renvoie le résultat enregistré et la version actuelle de la commande limitée aux données accessibles au client, sans nouvel appel à la passerelle ni nouvel envoi de notifications. Les tentatives inachevées ou ambiguës exigent un rapprochement et ne sont pas relancées automatiquement. Si le prestataire a renvoyé une erreur, la tentative suivante renvoie cette erreur et la même commande. La protection CSRF reste obligatoire. La transmission des notifications et des événements reste sans garantie de livraison. La clé identifie toujours la tentative initiale même si les données de session changent.

Déploiement, cycle des clés, statuts HTTP et limites des tests PHP 8.4/8.5/8.6 et parallèles : `tests/standalone/README.checkout-submissions.md`.

## Données de livraison

Les mises à jour partielles de l’adresse suivent les règles du mode sélectionné, même si son nom n’est pas retransmis. Un changement de mode efface l’adresse et le prix précédents. Seuls les champs d’adresse scalaires ou null explicitement validés sont conservés. Une règle array n’autorise pas de sous-champs inconnus. Les jokers à portée limitée et les anciens champs racine explicites sont acceptés. Les branches inactives et les jokers couvrant toute la section delivery sont exclus. Quels que soient les ajouts aux règles, le prix, le suivi, l’ID d’expédition, le statut et l’état du prestataire restent définis côté serveur.

Avant sauvegarde, sCommerce valide la livraison après le recalcul du panier côté serveur et recalcule son coût. Pickup accepte l’ancienne chaîne d’adresse ou l’indice d’un lieu configuré du widget. Le gestionnaire échappe libellés et valeurs et affiche les anciennes données imbriquées comme texte. Aucune migration nécessaire. Les formats d’adresse et la logique du prix restent sous la responsabilité du prestataire.

Fixtures, PHP 8.4/8.5/8.6, compatibilité et limites : `tests/standalone/README.delivery-input.md`.

## Fichiers de langue locaux

L’enregistrement du module utilise la langue personnelle du gestionnaire dans la session ou, à défaut, la langue globale du cache généré. `LanguageFile` accepte un identifiant de locale unique et un fichier lisible dont le chemin canonique reste dans le répertoire des langues ; les locales invalides ou absentes utilisent `en`. Le cache est lu comme du texte. Google Merchant Feed applique le même contrôle aux fichiers des pays. Les espaces de traduction du CMS et les surcharges du projet sont conservés. Tests de régression et limites : `tests/standalone/README.language-files.md`.

## Diagnostic des paiements dans le gestionnaire

Une erreur de découverte ou d’affichage ignore le candidat ou la ligne concernée et laisse le traitement des autres méthodes continuer. Les avertissements du canal existant `scommerce` contiennent uniquement l’étape, le nom de classe configuré et le type d’exception, sans message, objet/trace d’exception, identifiants, paramètres ni données de requête. Une panne du journal ne bloque pas les autres méthodes. Les configurations enregistrées et la requête de pagination sont conservées ; la découverte parcourt toujours la classmap Composer. Tests et limites : `tests/standalone/README.payment-manager-diagnostics.md`.

## Découverte automatique des méthodes

La découverte des paiements et livraisons lit les déclarations PHP de la classmap Composer optimisée existante sans exécuter les fichiers non pertinents. Les imports de namespaces, alias et héritages indirects de classes/interfaces déterminent les candidats ; Reflection confirme ensuite l’interface et exclut les classes abstraites. Les méthodes tierces restent découvertes automatiquement, sans nouveau registre. Les configurations enregistrées et identifiants d’instance sont conservés ; un SDK de livraison indisponible ne bloque plus les autres lignes. Les alias/déclarations créés uniquement à l’exécution nécessitent une classe déjà chargée, leur héritage ne pouvant être déduit statiquement en toute sécurité. L’extension PHP tokenizer est requise. Tests et limites : `tests/standalone/README.method-discovery.md`.

## Messages de commande enregistrée

Les parcours classique et rapide renvoient la traduction de la clé existante `sCommerce::order.success` depuis `lang/<locale>/order.php` dans les six langues du paquet. La langue actuelle, la langue de repli configurée et les traductions personnalisées du projet par espace de noms ou JSON sont prioritaires. En l’absence de texte utilisable, l’anglais s’applique même sans langue de repli dans le CMS. Les paramètres globaux restent inchangés. Le message ne confirme pas le paiement. Si la réponse enregistrée d’une ancienne commande réussie contient une clé brute, sa restitution traduit la clé sans modifier le reçu ni répéter les opérations. Les messages textuels et les réponses d’erreur enregistrés sont conservés. Aucune migration n’est nécessaire. Voir `tests/standalone/README.order-messages.md` pour les tests et leurs limites.

## Filtrer les commandes par instance de paiement

Les options, la sélection et SQL utilisent la valeur complète `key` de `getIdentifier()` (nom et identifiant pour BasePaymentMethod), séparant les instances de même nom. Les paramètres du prestataire ne peuvent pas remplacer `key` dans `getPayments()` ou `getPayment()`. Les nouvelles URL utilisent `payment_method[]=card_A&payment_method[]=card_B` pour conserver les valeurs ; les anciennes clés scalaires et URL CSV intégrées telles que `payment_method=cash,bank_invoice` restent valides. Un nom de base ne sélectionne pas d’instances arbitraires. Modifier/réinitialiser le menu conserve les autres filtres et réinitialise la pagination. Le format des clés enregistrées reste inchangé ; aucune migration nécessaire. Tests et limites : `tests/standalone/README.order-payment-filter.md`.

## Miniatures des produits dans le gestionnaire

Les deux variantes du bloc « Top produits » du tableau de bord et la liste des produits utilisent `ManagerProductImage::url()`. La liste utilise les dimensions par défaut de sGallery (240×120). Le tableau de bord demande des images de 128×112. Si la couverture manque, une image de remplacement s’affiche.

Avec sGallery 1.8.1 sans `spatie/image`, le navigateur reçoit l’image d’origine. Pour générer des miniatures, activez GD et EXIF et installez `spatie/image` 3.x dans le projet. Avec sGallery 1.9.0, GD suffit pour redimensionner les fichiers PNG locaux. En version 1.9.0, le navigateur charge directement les images matricielles distantes. En version 1.8.1 avec `spatie/image`, le serveur les traite.

Pour les fichiers SVG distants, sCommerce conserve l’URL HTTP(S) complète, y compris les paramètres de requête. Cela empêche sGallery 1.5.2 d’ajouter l’URL du site devant l’URL distante. Blade échappe la valeur de l’attribut `src`. Aucune migration n’est nécessaire. Le fichier `tests/standalone/README.manager-product-images.md` décrit les tests à la racine du site et dans un sous-répertoire sous PHP 8.4, 8.5 et 8.6, ainsi que leurs limites.

## Versions des API

Au 17 décembre 2026, la dernière version publiée est la **1.4.2** (`242cf995`). **La version 1.5.0 est prévue, mais pas encore publiée**. Le registre recense 112 déclarations d’API portant la mention `@since 1.5.0`. Aucune ne figure dans les 38 tags de version vérifiés. Les descriptions du comportement de la version 1.5.0 concernent la version en développement.

`@since` indique la première version contenant la déclaration API, et non la dernière modification de son implémentation. Les événements typés de commande et de paiement ainsi que les interfaces webhook sont apparus en **1.3.15** ; les stocks, expéditions, quantités mesurées, contexte de commande et fractionnement des lignes du panier en **1.4.0** ; l’adaptateur facultatif de politique de galerie en **1.4.2**. Les correctifs ultérieurs ne changent pas ces versions d’introduction.

L’équipe prévoit la suppression trois versions mineures après l’annonce de la dépréciation. `@todo [remove@1.5] Remove in sCommerce v1.5` est une échéance convenue. Les versions explicites `@deprecated` et les échéances de suppression sont conservées. La première apparition d’un commentaire dans Git ne détermine pas la date d’annonce convenue.

Les téléversements CSV nécessitent **sTask 2.3.3 ou ultérieur**, avec `TaskUploadStorage` et les preuves de téléversement côté serveur ; 2.3.2 ne contient pas ce service. Composer impose `^2.3.3`. Les API de fichiers et du builder utilisées existent dans **sGallery 1.5.0** ; la politique facultative est enregistrée uniquement si son service d’accès existe. Les preuves par déclaration, tags et commits, les versions corrigées et les mentions prévues figurent dans [version-history.json](https://github.com/Seiger/sCommerce/blob/1.x/docs/version-history.json).
