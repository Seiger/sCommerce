---
id: import-export
title: Importation et exportation CSV
sidebar_position: 11
---

# Importation et exportation CSV

Ouvrez **Intégrations → Import/export CSV**. Exportez un nouveau fichier comme modèle. Un point-virgule sépare les colonnes et `||` sépare les éléments de la liste des catégories.

## Champs de catégorie

| Champ | Un seul site | Plusieurs domaines |
| --- | --- | --- |
| `category` — catégorie principale | `2` | `default:2\|\|shop:234` |
| `categories` — catégories supplémentaires | `240\|\|238` | `240\|\|238` |

Pour un seul site, `category` contient l’ID de la catégorie principale. En mode multidomaine, ce champ contient des paires `domain:id`. Utilisez les clés de domaine définies dans sMultisite et les ID des ressources de catégorie existantes.

`categories` contient les ID des catégories supplémentaires. Cette liste exclut les catégories principales de tous les domaines. L’éditeur de produits applique la même exclusion et actualise la sélection dès qu’une catégorie principale change.

## Fichiers plus anciens

La colonne distincte `parent` a été supprimée. Avant d’importer un ancien fichier, déplacez la liste des catégories dans `categories` et l’ID de la catégorie principale dans `category`. Les champs par domaine `category_<domain>` et les anciens champs `parent_<domain>` restent pris en charge.

L’import classique et l’import par table temporaire préservent les affectations par domaine et les positions existantes des produits dans les catégories.

- [Catégories de produits](./products.md)
- [Guide d’administration](./index.md)
