---
id: settings
title: Paramètres
sidebar_position: 7
---

## Racine du catalogue

`sCommerce::config('basic.catalog_root')`

Ce paramètre indique l’ID de la page qui sert de catégorie racine au catalogue de produits sCommerce. Sa valeur provient de `basic.catalog_root` dans le fichier `core/custom/config/seiger/settings/sCommerce.php`. L’enregistrement des paramètres dans le gestionnaire n’écrit plus l’ancienne clé `scom_catalog_root` dans `system_settings`.

### Définir la racine du catalogue

Dans **Commerce → Paramètres**, saisissez l’ID d’une catégorie active dans **Racine du catalogue** et enregistrez. Associez les produits à cette catégorie ou à ses sous-catégories. Changer la racine peut modifier la liste des produits visibles sur le site.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$products = sCommerce::getCategoryProducts(24, $catalogRoot);
```

## Sauvegarde des paramètres dans le panneau d’administration

`sCommerceController::updateFileConfigs()` et `updateCurrenciesConfigs()` enregistrent des tableaux PHP dans `core/custom/config/seiger/settings/sCommerce.php` et `sCommerceCurrencies.php`. Les valeurs admises sont les tableaux imbriqués, les chaînes, les booléens, les entiers, les nombres à virgule flottante finis et null. Les objets, les ressources et les imbrications dépassant 32 niveaux sont rejetés. Les clés personnalisées des sections prises en charge restent des données littérales. Les autres sections de la requête sont ignorées. Une requête sans paramètre reconnu ne remplace pas le fichier.

Le contenu complet est d’abord écrit dans un fichier temporaire du répertoire des paramètres, puis renommé à l’emplacement cible. Si l’écriture ou le remplacement échoue, une exception est levée et le fichier précédent est conservé. L’utilisateur sous lequel PHP s’exécute doit pouvoir créer et renommer des fichiers dans ce répertoire. Sur les systèmes de fichiers POSIX, les nouveaux fichiers utilisent le mode `0640`. Les droits de lecture et d’écriture existants plus restrictifs sont préservés. Les liens symboliques comme destination sont refusés.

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
