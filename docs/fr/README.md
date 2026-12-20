---
id: intro
title: sCommerce
slug: /
sidebar_position: 1
---

# sCommerce pour Evolution CMS

sCommerce fournit un catalogue de produits, un panier et des outils de passage et de gestion des commandes pour Evolution CMS. L’interface et les onglets disponibles dépendent des paramètres de la boutique et des intégrations installées.

## Captures d’écran

![Tableau de bord](https://github.com/user-attachments/assets/a03e4564-c087-4839-887f-b9c6106e85b8)
![Liste des commandes](https://github.com/user-attachments/assets/16031ada-cd5d-4c38-abf4-66d6031c666d)
![Détails de la commande](./assets/order-details.png)
![Liste des produits](https://github.com/user-attachments/assets/8dd1127c-5055-4795-954c-95eb75eadf31)
![Produits par catégorie](https://github.com/user-attachments/assets/c6d9a6e3-aad4-4efd-b775-0ee626a4714c)
![Paramètres de sCommerce](https://github.com/user-attachments/assets/3c2283bf-a2b8-4af1-a01b-97e88b0ecc21)

## Fonctionnalités actuelles

- Panier, passage de commande, achat en un clic, liste de souhaits et favoris.
- Produits simples et groupés ; attributs, plages de prix, galeries, avis et notes.
- Catégorie principale, catégories supplémentaires, position des produits dans chaque catégorie, filtrage et tri.
- Statuts des commandes, actions groupées, export, suivi des paiements, conversion des devises et copie de commandes.
- Paiement en espèces ou par virement, livraison par coursier et retrait sur place. Les extensions permettent d’ajouter d’autres prestataires.
- Import et export CSV des produits avec leurs traductions, champs SEO, galeries, attributs et catégories par domaine.
- Flux XML Google Merchant ; tâches en arrière-plan et cache du catalogue via sTask.
- Statistiques du tableau de bord et historique des indicateurs relatifs aux produits et aux avis.
- Devises multiples, taux décimaux manuels et tarification contextuelle optionnelle via sPricing.

## Intégrations

- [sLang](https://github.com/Seiger/sLang)
- [sGallery](https://github.com/Seiger/sGallery)
- [sMultisite](https://github.com/Seiger/sMultisite)
- [sApi](https://github.com/Seiger/sApi)
- [sTask](https://github.com/Seiger/sTask)
- [sSeo](https://github.com/Seiger/sSeo)
- sPricing

Le guide d’intégration de l’API présente sApi et le paquet distinct sCommerce API. Le projet ou les paquets d’intégration ajoutent l’authentification et le profil du client, les passerelles de paiement externes et les prestataires de livraison.

## Prérequis

- PHP **8.4+**
- Evolution CMS **3.5.8+**
- Composer
- sGallery, sTask (dépendances Composer)

## Installation

Exécutez ces commandes dans le projet Evolution CMS installé. Vérifiez les fichiers publiés avant de remplacer les personnalisations locales. N’utilisez `--force` qu’en cas de nécessité.

```bash
cd core
php artisan package:installrequire seiger/scommerce "*"
php artisan vendor:publish --provider="Seiger\sCommerce\sCommerceServiceProvider"
php artisan migrate
```

## Guides

- [Premiers pas](./getting-started.md)
- [Guide d’administration](./admin/index.md)
- [Modifier une commande, changer sa devise ou la copier](./user-guide.md)
- [Guide du développeur](./developers/index.md)
- [Événements de validation de la commande](developers/events.md#scommercecheckoutvalidationrules)
- [API / sApi](./developers/api.md)
- [Importation et exportation CSV](./admin/import-export.md)
- [Stockage du poids et des dimensions dans les attributs](./attributes/physical-properties.md)

Licence : GPL-3.0-or-later. Développé et maintenu par [Seiger IT](https://seigerit.com/).
