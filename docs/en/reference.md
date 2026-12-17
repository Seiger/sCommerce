# Pricing reference

`sPriceResolver` returns the same price display fields throughout sCommerce. Projects can override pricing through `sCommerce.ResolveProductPriceMode` and `sCommerce.ResolveProductPrice`.

sCommerce first uses any applicable personal or cumulative price from sPricing, then the promotional price, then the base price. The old price shows the amount to which the discount was actually applied.

## Events

See [sCommerce events](developers/events.md) for the full contracts and examples.

- `sCommerce.CheckoutValidationRules` — The checkout rules array is passed by reference (`data`, `rules`). You can add, replace or remove rules.
- `sCommerce.ResolveProductPriceMode` — Product price mode (`product`, `optionId`, `priceMode`). The first non-empty string selects `auto` or `wholesale`.
- `sCommerce.ResolveProductPrice` — Product pricing (`product`, `optionId`, `priceMode`, `currency`, `pricing`). The first numeric or array response overrides the price. sPricing listens to this event.
