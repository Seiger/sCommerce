# Product weight and dimensions

Edit measurements on the **Attributes** tab of the product form. Each field shows
its unit. Enter a non-negative whole number. An empty field means zero.

| Attribute | Unit | Example |
| --- | --- | --- |
| `weight` | grams | 1000 for 1 kg |
| `width`, `height`, `length` | millimetres | 255 for 25.5 cm |
| `volume` | millilitres | 500 for 0.5 l |

## Read and write measurements

Use the product model to save a value in its storage unit.

```php
$product->setPhysicalValue('weight', 1000)->save();
$measurements = $product->physicalValues();
$weight = $product->attribute('weight');
```

`physicalValues()` returns all five measurements. Missing values default to zero.
An unreadable value raises an exception. For display, `attribute('weight')`
provides the stored value in `value` and a formatted label such as `1kg` in `label`.
Accessing `$product->weight` directly does not read the attribute.

The cart and quick checkout use `physicalPayload()` for line data. It logs and
omits unreadable measurements so checkout can continue.

## Upgrade an existing store

The migration creates missing numeric attributes (type `0`), translations and
links to category `0`. Fresh installations store measurements only in attributes.
On upgrades, the migration leaves existing product columns and their values in
place. Duplicate aliases or unsupported types stop the migration. Rolling it
back preserves attribute data.

When you save a product, each positive whole number in a legacy column replaces
the corresponding attribute. The same transaction resets that column to zero.
Subsequent saves ignore zeroes. A fractional legacy value has no reliable unit,
so the form keeps it available for manual correction until you enter a replacement.

The manager saves the source product before copying its attributes. CSV imports
map legacy keys to attributes. External importers that use bulk SQL, `insert`,
`upsert` or `query()->update()` bypass the model's save logic. Write the attributes
explicitly and include the measurements when replacing the full attribute set.

## Existing list attributes

The migration preserves list attributes (type `3`), option IDs, links and product
selections. The option's `alias` holds the measurement in its storage unit and
`base` holds the display label. For example, an option with alias `1000` can
display `1kg`. The option ID and label do not determine the measurement.

Saving a measurement reuses an option with the matching alias. If none exists,
sCommerce creates one with a unit label such as `250g`, `25.5cm` or `500ml`.
The attribute keeps its list type.
