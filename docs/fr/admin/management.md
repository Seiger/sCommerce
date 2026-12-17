---
id: management
title: Gestion
sidebar_position: 10
---

Après l'installation du module, vous pouvez l'utiliser immédiatement. Chemin vers le module dans le panneau administrateur **Administration → Modules → Commerce**.

Vous pouvez également fixer un accès rapide au module via le menu principal du panneau Admin. Cela peut être fait sur l'onglet configuration (seulement disponible pour le rôle d'administrateur).

Lorsque vous passez au milieu du module de stockage, une liste d'onglets sera présentée à votre attention.

Chaque onglet a sa propre fonctionnalité et son propre niveau d'accès. Considérons chaque onglet plus en détail.

## Produits

L'onglet Produits affiche une liste complète des produits et services fournis par votre magasin. La liste est présentée sous la forme d'une image du produit, son nom, qui à son tour est un hyperlien vers la page produit vers la façade, ainsi que des informations supplémentaires et des boutons de gestion de produit.

La page comprend également un formulaire de recherche de produit et des filtres pour une recherche rapide de l'article requis. Pour faciliter la gestion, vous pouvez trier les produits par tous les champs de la table de présentation comme dans l'avant et l'envers. Les champs de la table de présentation du produit sont personnalisables dans l'onglet Paramètres.

Si votre magasin a plus de produits que vous avez choisi d'afficher sur la page, d'autres produits se déplaceront automatiquement vers une autre page, et la pagination apparaîtra en bas. Notez que le choix de produits virtuels sur la page de liste de produits backend n'affecte pas l'affichage du nombre de produits frontend.

## Attributs

L'onglet Attributs affiche une liste complète d'attributs disponibles pour personnaliser vos produits. La liste est présentée sous la forme d'un titre et d'informations supplémentaires, ainsi que de boutons de contrôle.

Il y a aussi un formulaire de recherche d'attributs sur la page. Pour faciliter la gestion, vous pouvez trier les attributs par tous les champs de la table de présentation à la fois vers l'avant et vers l'envers.

Si votre magasin a plus d'attributs que vous choisissez d'afficher sur la page, d'autres attributs se déplaceront automatiquement vers une autre page et la pagination apparaîtra en bas.



## Paramètres

Dans l'onglet Paramètres, vous gérez tous les paramètres de votre magasin. Notez que cet onglet n'est disponible qu'aux utilisateurs ayant le rôle d'administrateur du site.

Dans cet onglet, vous pouvez contrôler comment le magasin est affiché dans le menu principal du panneau d'administration ainsi que d'autres onglets affichés dans le module de magasin. Et vous avez aussi une option de marche/arrêt de fonctionnalité supplémentaire du magasin.

Vous pouvez également cacher ou afficher certains champs dans un produit ou une commande, ainsi renommer certains champs afin que le gestionnaire de magasin ait une idée plus claire de la fonctionnalité d'un champ particulier.

## Devises

L'onglet Devises fournit des outils pour gérer les taux de change entre les devises utilisées dans votre magasin. Contrairement à d'autres onglets, la liste des devises disponibles n'est pas configurée directement ici, mais elle est enregistrée sur l'onglet Paramètres. Cela permet aux administrateurs de définir quelles devises sont disponibles pour être utilisées dans le magasin tout en maintenant la flexibilité dans la gestion de leurs taux de change.

Toutes les valeurs de taux de change sont stockées dans un fichier de configuration situé à `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Les données sont enregistrées sous forme de tableau, assurant un accès rapide et une modification facile au besoin. Cette approche permet au système de maintenir la cohérence tout en simplifiant l'intégration avec d'autres modules ou fonctionnalités personnalisées.

L'onglet est conçu pour aider les administrateurs à mettre à jour facilement les taux de change par rapport à la monnaie de base du magasin. Cela garantit que tous les prix affichés aux clients sont exacts et cohérents, même lorsqu'il s'agit de plusieurs devises. Bien que l'automatisation des mises à jour des taux de change puisse être intégrée à l'avenir, la conception actuelle priorise le contrôle manuel pour la précision et la fiabilité.

## Onglet personnalisé

Vous avez la possibilité d'élargir les capacités de la partie administrative du module sCommerce en utilisant l'événement `sCommerceManagerAddTabEvent`. Pour ce faire, utilisez votre propre fichier de plugin, ou créez un nouveau (par exemple `core/custom/packages/main/plugins/SeigerPlugin.php`) et ajoutez le contenu suivant.

```php
<?php

use Illuminate\Support\Facades\Event;
use Seiger\sCommerce\Facades\sCommerce;
...

Event::listen('evolution.sCommerceManagerAddTabEvent', function($params) {
    $result['handler'] = MODX_BASE_PATH . 'core/custom/packages/main/src/Controllers/SeigerPluginCommerceHandler.php';
    $result['view'] = '';

    switch ($params['currentTab'] ?? '') {
        case 'content' :
            $result['view'] = sCommerce::tabRender('mypage', 'Main::seigerplugin.mypageTab', $params['dataInput'] ?? [], 'My Page', 'fa fa-keyboard', 'The text that is displayed when hovering');
            break;
    }

    return $result;
});

...
```

Par conséquent, un tableau avec deux touches **gestionnaire** et **vue** doit être retourné. La clé **gestionnaire** doit contenir une référence au fichier du gestionnaire pour votre page personnalisée. Voir le fichier de gestionnaire d'exemples.

Les vues intégrées acceptent GET. Toutes les pages d'extension et d'écriture nécessitent POST avec `_token` dans le corps de la requête ou l'en-tête `X-CSRF-TOKEN`. Utilisez `sCommerce::tabRender()` pour ouvrir les onglets personnalisés. Vérifiez les permissions dans le gestionnaire et rediriger vers une vue intégrée après l'enregistrement.

```php
<?php

use Seiger\sCommerce\Facades\sCommerce;

switch (request()->input('get')) { // current tab id
    case 'mypage':
        $sCommerceExternalHandlerHandled = true;
        $tabs = ['products', 'attributes']; // tabs that should be displayed when this tab is shown

        ...

        $data['items'] = $items; // data to be passed to the view
        break;
    case 'mypageSave': // if the data needs to be saved
        ...

        $back = request()->input('back', '&get=products');
        return \Seiger\sCommerce\Services\ManagerUrl::redirect($back);
}
```

La clé **vue** doit contenir le rendu de votre page. C'est assez facile à réaliser si vous utilisez la méthode `sCommerce::tabRender()`. Les données suivantes sont passées comme arguments, comme dans l'exemple:

```php
'mypage', // The ID of the tab
'Main::seigerplugin.mypageTab', // The template for the tab
$params['dataInput'] ?? [], // The input data for the tab
'My Page', // The name of the tab
'fa fa-keyboard', // The icon for the tab
'The text that is displayed when hovering' // The help text for the tab
```
