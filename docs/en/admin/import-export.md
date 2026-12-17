---
id: import-export
title: CSV import and export
sidebar_position: 11
---

# CSV import and export

Open **Integrations → CSV import/export** and export a fresh file as a template. A semicolon separates columns and `||` separates entries in a category list.

## Category fields

| Field | Single site | Multisite |
| --- | --- | --- |
| `category` — primary category | `2` | `default:2\|\|shop:234` |
| `categories` — additional categories | `240\|\|238` | `240\|\|238` |

For a single site, `category` contains the ID of the primary category. In multisite mode, enter `domain:id` pairs using the domain keys configured in sMultisite and the resource IDs of existing categories.

The `categories` field lists additional IDs. It excludes the primary categories of all domains. The product editor applies the same rule and updates the list whenever a primary category changes.

## Older files

The standalone `parent` column has been removed. Before importing an old file, move the former category list to `categories` and the former primary ID to `category`. Domain-specific `category_<domain>` and legacy `parent_<domain>` import fields remain supported.

Both streaming import and import through a temporary table preserve domain scopes and existing product positions in categories.

- [Product categories](./products.md)
- [Admin guide](./index.md)
