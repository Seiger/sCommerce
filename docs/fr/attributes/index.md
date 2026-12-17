---
id: attributes
title: Attributs
sidebar_position: 5
---
Les attributs permettent d’ajouter des caractéristiques aux produits.

Dans **Administration → Modules → Commerce → Attributs**, ajoutez ou modifiez un attribut pour ouvrir sa page de configuration.

## Liens

- [Attribut personnalisé](custom.md)

## Visibilité

Le champ **Visibilité** contrôle l’affichage de l’attribut dans sCommerce. Si vous décochez cette case, l’attribut reste visible uniquement dans la liste générale des attributs.

## Utiliser comme filtre

Cochez **Utiliser comme filtre** pour permettre aux visiteurs de filtrer les produits du catalogue sCommerce selon cet attribut.

Seuls certains types de saisie permettent le filtrage.

## Position

Le champ **Position** détermine l’ordre des attributs dans le formulaire de modification du produit. Il peut aussi servir à trier les caractéristiques du produit en boutique ou à ordonner la liste des filtres.

## Clé

Le champ **Clé** identifie l’attribut de façon unique. Si l’attribut sert de filtre, sa clé apparaît dans l’URL de la page de filtrage des produits.

La clé doit être unique et ne peut contenir que des lettres latines minuscules, des chiffres et des traits d’union.

## Catégories

Le champ **Catégories** limite l’attribut aux catégories sélectionnées. Il s’affiche pour tous les produits qui en font partie.

Si la catégorie sélectionnée contient des sous-catégories, l’attribut est aussi disponible pour tous leurs produits.

## Type de saisie

Choisissez dans **Type de saisie** la manière de renseigner l’attribut.

Si vous sélectionnez **Personnalisé**, configurez également la [vue du champ](custom.md).

## Texte d’aide

Dans **Texte d’aide**, saisissez les indications à afficher lors de la saisie de cet attribut dans le formulaire du produit.

## Nom de l’attribut

Renseignez le champ **Nom de l’attribut**. Ce nom apparaît dans la liste des attributs du panneau d’administration et peut accompagner la valeur de l’attribut en boutique.

## Description

Vous pouvez saisir une **Description** à afficher en boutique avec la valeur de l’attribut.

## TYPE_ATTR_*

- `TYPE_ATTR_NUMBER`
- `TYPE_ATTR_CHECKBOX`
- `TYPE_ATTR_SELECT`
- `TYPE_ATTR_MULTISELECT`
- `TYPE_ATTR_TEXT`
- `TYPE_ATTR_COLOR`
- `TYPE_ATTR_CUSTOM`
- `TYPE_ATTR_PRICE_RANGE`
