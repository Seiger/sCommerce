# Zasady ustalania cen

`sPriceResolver` zapewnia spójne pola wyświetlania dla wszystkich powierzchni sCommerce. Istniejące zdarzenia `sCommerce.ResolveProductPriceMode` i `sCommerce.ResolveProductPrice` pozostają obsługiwane dla obejścia projektu.

Priorytet: obowiązująca cena osobista lub skumulowana sPricing, a następnie cena promocyjna, a następnie cena podstawowa. Stara cena jest ceną, od której przyznano skuteczne dyskonto.

## Zdarzenia

Pełne kontrakty i przykłady: [Zdarzenia sCommerce](developers/events.md).

- `sCommerce.CheckoutValidationRules` — Reguły składania zamówienia przez odniesienie (`data`, `rules`); dodanie, zastąpienie lub usunięcie zasad.
- `sCommerce.ResolveProductPriceMode` – tryb cen produktu (`product`, `optionId`, `priceMode`); pierwszy ciąg niepusty wybiera `auto` lub `wholesale`.
- `sCommerce.ResolveProductPrice` — Ceny produktów (`product`, `optionId`, `priceMode`, `currency`, `pricing`); pierwsza odpowiedź numeryczna lub tablica nadwyżkuje cenę. sPricing słucha tego wydarzenia.
