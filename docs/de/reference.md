# Preisermittlung

`sPriceResolver` bietet konsistente Anzeigefelder für alle sCommerce-Oberflächen. Bestehende Ereignisse `sCommerce.ResolveProductPriceMode` und `sCommerce.ResolveProductPrice` bleiben für Projektüberschreibungen unterstützt.

Priorität: anwendbarer persönlicher oder kumulativer Preis sPricing, dann Werbepreis, dann Basispreis. Der alte Preis ist der Preis, von dem der effektive Rabatt gewährt wurde.

## Ereignisse

Vollständige Verträge und Beispiele: [sCommerce Ereignisse](developers/events.md).

- `sCommerce.CheckoutValidationRules` — Checkout-Regeln per Referenz (`data`, `rules`); Regeln hinzufügen, ersetzen oder entfernen.
- `sCommerce.ResolveProductPriceMode` — Produktpreismodus (`product`, `optionId`, `priceMode`); der erste nicht leere String wählt `auto` oder `wholesale`.
- `sCommerce.ResolveProductPrice` — Produktpreise (`product`, `optionId`, `priceMode`, `currency`, `pricing`); die erste numerische oder Array-Antwort überschreibt den Preis. sPricing hört sich dieses Ereignis an.
