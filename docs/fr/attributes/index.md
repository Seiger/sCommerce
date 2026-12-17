---
id: attributes
title: Attributs
sidebar_position: 5
---
Les attributs vous permettent d'étendre les capacités de vos produits.

Lors de la configuration de l'attribut (piste commune **Administration → Modules → Commerce → Attributs**) lors de l'ajout ou de l'édition, la page de configuration de l'attribut est disponible pour vous.

## Liens

- [Attribut personnalisé](custom.md)

## Visibilité

Le champ Visibilité contrôle la disponibilité de cet Attribut dans sCommerce. Si la case à cocher est désactivée, l'affichage de cet Attribut sera désactivé partout sauf la page avec la liste générale des Attributs.

## Comme un filtre

La case à cocher En tant que filtre contrôle la disponibilité de cet Attribut en tant que filtre produit du catalogue des produits sCommerce sur la façade. Si la case à cocher est activée, cet Attribut peut être utilisé pour filtrer les produits du catalogue.

Des types d'entrée limités sont disponibles pour un filtre.

## Position

Le champ Position est responsable du tri de la liste des attributs lors de l'édition d'un Produit. De plus, ce champ peut être utilisé pour le tri lors de la sortie des caractéristiques du produit sur la façade, ou pour la formation d'une liste de filtres.

## Clé

Le champ Clé est la clé unique pour le nom d'attribut. Si l'Attribut est utilisé comme filtre, alors la clé s'affiche dans l'url de la page de filtrage du produit.

La clé doit avoir une valeur unique. Seuls les caractères, chiffres et tirets latins minuscules sont pris en charge.

## Catégories

Les restrictions relatives à cet Attribut sont remplies dans le champ Catégories. Cet Attribut sera affiché pour tous les Produits inclus dans la catégorie avec cet Attribut.

Si la catégorie sélectionnée contient des pièces jointes, l'attribut sera disponible pour tous les produits inclus dans la catégorie enfant.

## Type d'entrée

Dans le champ Type d'entrée, le type d'entrée de données disponible pour cet Attribut est configuré.

Si le type personnalisé est sélectionné, vous devez également configurer le [vue pour le champ](custom.md).

## Texte d’aide

Dans le champ Aide texte, vous pouvez écrire un texte qui servira d'indice lors du remplissage de l'Attribut tout en éditant le Produit.

## Nom de l'attribut

Dans le champ Nom de l'attribut, vous devez écrire le nom de l'attribut. Ce nom sera affiché dans la liste des attributs dans le panneau d'administration, et peut également être affiché sur la façade lors de l'affichage de la valeur de cet Attribut.

## Description

Dans le champ Description, vous pouvez écrire un texte qui peut être affiché sur la façade lors de l'affichage de la valeur de cet Attribut.

## TYPE_ATTR_*

- `TYPE_ATTR_NUMBER`
- `TYPE_ATTR_CHECKBOX`
- `TYPE_ATTR_SELECT`
- `TYPE_ATTR_MULTISELECT`
- `TYPE_ATTR_TEXT`
- `TYPE_ATTR_COLOR`
- `TYPE_ATTR_CUSTOM`
- `TYPE_ATTR_PRICE_RANGE`
