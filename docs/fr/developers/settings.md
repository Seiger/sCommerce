---
id: settings
title: Paramètres
sidebar_position: 7
---

## Racine du catalogue

`sCommerce::config('basic.catalog_root')`

La racine du catalogue est lue depuis `basic.catalog_root` dans `core/custom/config/seiger/settings/sCommerce.php`. Les paramètres du gestionnaire d'enregistrement n'écrivent pas la clé `scom_catalog_root` de `system_settings`.

### Définir la racine du catalogue

Dans **Commerce → Paramètres**, entrez la ID d'une catégorie active dans **Racine du catalogue** et enregistrez. Affecter les produits à cette catégorie ou à ses descendants. Changer la racine peut changer quels produits apparaissent sur le site.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$products = sCommerce::getCategoryProducts(24, $catalogRoot);
```

## Sauvegarde des paramètres dans le panneau d’administration

`sCommerceController::updateFileConfigs()` et `updateCurrenciesConfigs()` conservent le format de configuration PHP-array existant dans `core/custom/config/seiger/settings/sCommerce.php` et `sCommerceCurrencies.php`. Les valeurs peuvent être imbriquées des tableaux, des cordes, des booléens, des entiers, des flotteurs finis ou des null; les objets, les ressources et la nidification sont refusés plus profondément que les niveaux 32. Les touches personnalisées dans les sections de paramètres supportés restent des données littérales. Les sections de requête non liées sont ignorées, et une requête sans paramètres reconnus ne remplace pas le fichier.

Chaque sauvegarde écrit un fichier temporaire complet dans le répertoire des paramètres, puis le renomme sur la destination. Une écriture ou un remplacement échoué soulève une exception et conserve le fichier précédent. L'utilisateur PHP a besoin d'une autorisation pour créer et renommer des fichiers dans ce répertoire. Sur les systèmes de fichiers POSIX, les nouveaux fichiers utilisent le mode `0640`; les autorisations de lecture/écriture plus strictes sont conservées. Les cibles Symlink sont refusées.

### Lecture des paramètres

```php
$basicConfig = sCommerce::config('basic');
$catalogRoot = sCommerce::config('basic.catalog_root');
$friendlyUrlSuffix = sCommerce::config('basic.friendlyUrlSuffix');
```

### Exemple de configuration

```php
return [
    'basic' => [
        'catalog_root' => 10,
        'friendlyUrlSuffix' => '.html',
    ],
];
```
