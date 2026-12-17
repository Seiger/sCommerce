---
id: management
title: Gestion
sidebar_position: 10
---

Dès l’installation, vous pouvez utiliser le module sous **Administration → Modules → Commerce**.

Pour épingler un raccourci dans le menu principal du panneau d’administration, utilisez l’onglet de configuration, réservé aux administrateurs.

À l’ouverture du module, la boutique affiche une série d’onglets.

Chaque onglet décrit ci-dessous possède ses propres fonctions et son niveau d’accès.

## Produits

L’onglet **Produits** répertorie tous les produits et services de la boutique. Chaque ligne affiche une image, le nom du produit avec un lien vers sa page en boutique, des informations complémentaires et des boutons de gestion.

Le formulaire de recherche et les filtres permettent de retrouver rapidement un produit. Vous pouvez trier chaque colonne du tableau par ordre croissant ou décroissant. Choisissez les colonnes à afficher dans l’onglet **Paramètres**.

Si le nombre de produits dépasse la limite par page, la liste se répartit automatiquement sur plusieurs pages et les commandes de pagination apparaissent en bas. Le nombre de produits par page dans le gestionnaire n’affecte pas celui de la boutique.

## Attributs

L’onglet **Attributs** répertorie tous les attributs disponibles pour configurer les produits. Chaque ligne affiche le nom de l’attribut, des informations complémentaires et les boutons de gestion.

La page propose un formulaire de recherche des attributs. Vous pouvez trier chaque colonne du tableau par ordre croissant ou décroissant.

Si le nombre d’attributs dépasse la limite par page, la liste se répartit automatiquement sur plusieurs pages et les commandes de pagination apparaissent en bas.

## Paramètres

L’onglet **Paramètres** regroupe tous les réglages de la boutique. Il est réservé aux administrateurs du site.

Vous pouvez y définir l’affichage de la boutique dans le menu principal de l’administration, choisir les onglets visibles dans le module et activer ou désactiver des fonctionnalités supplémentaires.

Vous pouvez aussi afficher ou masquer certains champs des produits et des commandes et en renommer d’autres pour clarifier leur rôle auprès du gestionnaire.

## Devises

L’onglet **Devises** sert à gérer les taux de change entre les devises de la boutique. Les administrateurs définissent la liste des devises disponibles dans l’onglet **Paramètres**, indépendamment de la gestion des taux.

Tous les taux de change sont enregistrés sous forme de tableau dans le fichier de configuration `core/custom/config/seiger/settings/sCommerceCurrencies.php`. Les autres modules et les fonctions personnalisées peuvent ainsi consulter et modifier rapidement les mêmes données.

Les administrateurs actualisent les taux par rapport à la devise de base de la boutique pour conserver des prix cohérents et exacts dans toutes les devises. Une automatisation reste envisageable à l’avenir. Pour l’instant, la mise à jour est manuelle afin de maîtriser la précision et la fiabilité des taux.

## Onglet personnalisé

Pour ajouter un onglet à l’administration de sCommerce, utilisez l’événement `sCommerceManagerAddTabEvent`. Ajoutez le code suivant dans un fichier de plugin existant ou créez-en un, par exemple `core/custom/packages/main/plugins/SeigerPlugin.php`.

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
            $result['view'] = sCommerce::tabRender('mypage', 'Main::seigerplugin.mypageTab', $params['dataInput'] ?? [], 'Ma page', 'fa fa-keyboard', 'Texte affiché au survol');
            break;
    }

    return $result;
});

...
```

Le plugin doit renvoyer un tableau avec les clés **handler** et **view**. La clé **handler** doit référencer le fichier qui traite les requêtes de la page personnalisée. Voici un exemple de ce fichier.

Les vues intégrées s’ouvrent par GET. Toutes les pages tierces et les opérations d’écriture exigent une requête POST avec `_token` dans le corps ou l’en-tête `X-CSRF-TOKEN`. Pour les onglets personnalisés, utilisez `sCommerce::tabRender()`. Le code de traitement doit vérifier les droits de l’utilisateur. Après l’enregistrement, redirigez-le vers une vue intégrée.

```php
<?php

use Seiger\sCommerce\Facades\sCommerce;

switch (request()->input('get')) { // identifiant de l’onglet actif
    case 'mypage':
        $sCommerceExternalHandlerHandled = true;
        $tabs = ['products', 'attributes']; // onglets à afficher avec cet onglet

        ...

        $data['items'] = $items; // données à transmettre à la vue
        break;
    case 'mypageSave': // si les données doivent être enregistrées
        ...

        $back = request()->input('back', '&get=products');
        return \Seiger\sCommerce\Services\ManagerUrl::redirect($back);
}
```

La clé **view** doit contenir le rendu de la page. Utilisez la méthode `sCommerce::tabRender()` en lui passant les arguments indiqués dans l’exemple suivant.

```php
'mypage', // Identifiant de l’onglet
'Main::seigerplugin.mypageTab', // Modèle de l’onglet
$params['dataInput'] ?? [], // Données d’entrée de l’onglet
'Ma page', // Nom de l’onglet
'fa fa-keyboard', // Icône de l’onglet
'Texte affiché au survol' // Texte d’aide de l’onglet
```
