# Preisermittlung

`sPriceResolver` liefert einheitliche Felder für die Preisanzeige auf allen sCommerce-Oberflächen. Über die Ereignisse `sCommerce.ResolveProductPriceMode` und `sCommerce.ResolveProductPrice` können Sie Preise projektspezifisch anpassen.

Vorrang hat der jeweils anwendbare persönliche oder kumulative Preis von sPricing. Danach folgen Aktionspreis und Basispreis. Als alter Preis erscheint der Preis, auf den der Rabatt tatsächlich gewährt wurde.

## Ereignisse

Die vollständige Schnittstellenbeschreibung und Beispiele finden Sie unter [sCommerce-Ereignisse](developers/events.md).

- `sCommerce.CheckoutValidationRules` übergibt das Array der Checkout-Regeln als Referenz (`data`, `rules`). Sie können Regeln hinzufügen, ersetzen oder entfernen.
- `sCommerce.ResolveProductPriceMode` legt den Preismodus für das Produkt fest (`product`, `optionId`, `priceMode`). Die erste nicht leere Zeichenfolge bestimmt, ob `auto` oder `wholesale` gilt.
- `sCommerce.ResolveProductPrice` bestimmt den Produktpreis (`product`, `optionId`, `priceMode`, `currency`, `pricing`). Die erste Antwort in Form einer Zahl oder eines Arrays überschreibt den Preis. sPricing reagiert auf dieses Ereignis.
