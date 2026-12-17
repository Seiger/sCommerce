---
id: intro
title: sCommerce
slug: /
sidebar_position: 1
---

# sCommerce pour Evolution CMS

sCommerce fournit un catalogue, un panier, la validation de commande et la gestion des commandes pour Evolution CMS. Les onglets dépendent de la configuration et des intégrations installées.

## Captures d’écran

![Tableau de bord](https://github.com/user-attachments/assets/a03e4564-c087-4839-887f-b9c6106e85b8)
![Liste des commandes](https://github.com/user-attachments/assets/16031ada-cd5d-4c38-abf4-66d6031c666d)
![Liste des produits](https://github.com/user-attachments/assets/8dd1127c-5055-4795-954c-95eb75eadf31)
![Produits par catégorie](https://github.com/user-attachments/assets/c6d9a6e3-aad4-4efd-b775-0ee626a4714c)
![Paramètres de sCommerce](https://github.com/user-attachments/assets/3c2283bf-a2b8-4af1-a01b-97e88b0ecc21)

## Fonctionnalités actuelles

- Panier, passage de commande, achat en un clic, liste de souhaits et favoris.
- Produits simples et groupés ; attributs, plages de prix, galeries, avis et notes.
- Catégories principales et supplémentaires, positions, filtres et tri.
- Commandes, statuts, actions groupées, export, répétition et enregistrement des paiements.
- Paiement en espèces ou par virement, livraison par coursier et retrait sur place. Les extensions permettent d’ajouter d’autres prestataires.
- Import/export CSV des traductions, champs SEO, galeries, attributs et catégories multisites.
- Flux XML Google Merchant ; tâches de fond et cache via sTask.
- Statistiques du tableau de bord et historique des produits et avis.
- Devises multiples, taux décimaux manuels et tarification contextuelle optionnelle via sPricing.

## Intégrations

- [sLang](https://github.com/Seiger/sLang)
- [sGallery](https://github.com/Seiger/sGallery)
- [sMultisite](https://github.com/Seiger/sMultisite)
- [sApi](https://github.com/Seiger/sApi)
- [sTask](https://github.com/Seiger/sTask)
- [sSeo](https://github.com/Seiger/sSeo)
- sPricing

Consulter le guide API pour sApi et le paquet sCommerce API séparé. Authentification, profil client et prestataires de paiement/livraison relèvent du projet ou des extensions.

## Prérequis

- PHP **8.4+**
- Evolution CMS **3.5.8+**
- Composer
- sGallery, sTask (dépendances Composer)

## Installation

Exécutez ces commandes à la racine du projet Evolution CMS installé. Vérifiez les fichiers à publier avant de remplacer les personnalisations du projet. N’utilisez `--force` qu’après cette vérification.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Guides

- [Premiers pas](./getting-started.md)
- [Guide d’administration](./admin/index.md)
- [Guide du développeur](./developers/index.md)
- [Événements de validation de la vérification](developers/events.md#scommercecheckoutvalidationrules)
- [API / sApi](./developers/api.md)
- [CSV importation et exportation](./admin/import-export.md)
- [Poids et dimensions du produit](./attributes/physical-properties.md)

Licence : GPL-3.0-or-later. Développé et maintenu par [Seiger IT](https://seigerit.com/).
