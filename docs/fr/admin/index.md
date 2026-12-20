---
id: admin
title: Guide d’administration
sidebar_position: 3
---

# Guide d’administration

sCommerce fournit un catalogue de produits, un panier et des outils de passage et de gestion des commandes pour Evolution CMS. L’interface et les onglets disponibles dépendent des paramètres de la boutique et des intégrations installées.

![Tableau de bord](https://github.com/user-attachments/assets/a03e4564-c087-4839-887f-b9c6106e85b8)
![Liste des commandes](https://github.com/user-attachments/assets/16031ada-cd5d-4c38-abf4-66d6031c666d)
![Détails de la commande](../assets/order-details.png)

## Fonctionnalités

- Panier, passage de commande, achat en un clic, liste de souhaits et favoris.
- Produits simples et groupés ; attributs, plages de prix, galeries, avis et notes.
- Catégorie principale, catégories supplémentaires, position des produits dans chaque catégorie, filtrage et tri.
- Statuts des commandes, actions groupées, export, suivi des paiements, conversion des devises et copie de commandes.
- Paiement en espèces ou par virement, livraison par coursier et retrait sur place. Les extensions permettent d’ajouter d’autres prestataires.
- Import et export CSV des produits avec leurs traductions, champs SEO, galeries, attributs et catégories par domaine.
- Flux XML Google Merchant ; tâches en arrière-plan et cache du catalogue via sTask.
- Statistiques du tableau de bord et historique des indicateurs relatifs aux produits et aux avis.
- Devises multiples, taux décimaux manuels et tarification contextuelle optionnelle via sPricing.

## Catégorie principale et catégories supplémentaires

Le champ Catégorie définit la catégorie principale. Le champ Catégories supplémentaires exclut la catégorie principale et se met à jour dès qu’elle change. En mode multidomaine, chaque domaine a sa propre catégorie principale.

Saisissez le nom du produit dans l’onglet de contenu de la langue correspondante. Indiquez la référence SKU, l’alias, la disponibilité, le prix et la devise. Sélectionnez une catégorie principale et, si nécessaire, des catégories supplémentaires. Ajoutez les images via sGallery, publiez le produit et vérifiez sa page dans la boutique.

## Taux de change

Dans les paramètres, choisissez les devises disponibles et la devise principale. L’onglet Devises apparaît dès que plusieurs devises sont actives. Le sens A → B a son propre coefficient, par exemple 50.55 ou 0.012345. Saisissez le taux inverse séparément. Les taux ne sont pas récupérés automatiquement. Ils sont enregistrés dans `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Une paire absente utilise le taux 1. Une valeur nulle saisie explicitement ne garantit pas une conversion à 1:1. Réglez la précision d’affichage des prix indépendamment de celle des taux.

## Importation et exportation CSV

Dans Intégrations → Import/export CSV, exportez un modèle à jour. Le point-virgule sépare les colonnes et || sépare les éléments de la liste de catégories. Pour un seul site, category contient l’ID de la catégorie principale. categories contient les ID supplémentaires, sauf les catégories principales de tous les domaines. En mode multidomaine, category utilise le format domain:id, par exemple default:2||shop:234. La colonne categories reste une liste d’ID supplémentaires. L’import accepte toujours `parent_<domain>`. La colonne parent distincte a été supprimée. L’import classique et l’import par table temporaire préservent les affectations par domaine et la position des produits dans les catégories. Dans les anciens fichiers, déplacez la liste vers categories et l’ID principal vers category.

## Guides

- [Guide d’administration](./management.md)
- [Modifier une commande, changer sa devise ou la copier](../user-guide.md)
- [Catégorie principale et catégories supplémentaires](./products.md)
- [Importation et exportation CSV](./import-export.md)
- [Taux de change](../developers/currencies.md)
- [Paiement](../developers/payments/methods.md)

Le guide d’intégration de l’API présente sApi et le paquet distinct sCommerce API. Le projet ou les paquets d’intégration ajoutent l’authentification et le profil du client, les passerelles de paiement externes et les prestataires de livraison.
