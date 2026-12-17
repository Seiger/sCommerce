---
id: import-export
title: Importation et exportation CSV
sidebar_position: 11
---

# Importation et exportation CSV

Ouvrez **Intégrations → CSV importation/exportation**. Exportez un nouveau fichier pour l'utiliser comme modèle. Les colonnes sont séparées par un point-virgule; les entrées de la liste de catégorie utilisent `||`.

## Champs de catégorie

| Champ | Un seul site | Multisite |
| --- | --- | --- |
| `category` — catégorie primaire | `2` | `default:2\|\|shop:234` |
| `categories` — catégories supplémentaires | `240\|\|238` | `240\|\|238` |

`category` contient une catégorie primaire ID pour un seul site. En mode multisite, il contient des paires de `domain:id` : utilisez les touches de domaine configurées dans sMultisite et les identifiants de ressources de catégorie existants.

`categories` contient des ID supplémentaires. Toutes les catégories primaires de domaines sont exclues de cette liste. L'éditeur de produits exclut également ses catégories principales de la sélection supplémentaire et met à jour la sélection lorsqu'une catégorie primaire change.

## Fichiers plus anciens

La colonne autonome `parent` a été supprimée. Avant d'importer un ancien fichier, déplacez l'ancienne liste de catégories vers `categories` et l'ancienne ID primaire vers `category`. Les champs d'importation `category_<domain>` et `parent_<domain>` spécifiques au domaine restent pris en charge.

Tant l'importation en streaming que l'importation à travers une table temporaire préservent les champs de domaine et les positions de produits existantes dans les catégories.

- [Catégories de produits](./products.md)
- [Guide d’administration](./index.md)
