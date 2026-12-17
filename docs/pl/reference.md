# Zasady ustalania cen

`sPriceResolver` zwraca spójny zestaw pól do wyświetlania ceny w całym sCommerce. Zdarzenia `sCommerce.ResolveProductPriceMode` i `sCommerce.ResolveProductPrice` pozwalają zmienić sposób ustalania cen w projekcie.

W pierwszej kolejności obowiązuje cena indywidualna lub cena z rabatem naliczonym od łącznej wartości zakupów w sPricing, jeśli klientowi taka cena przysługuje. Kolejne w hierarchii są cena promocyjna i cena bazowa. Jako poprzednią cenę system wyświetla kwotę, od której faktycznie naliczył rabat.

## Zdarzenia

Pełny opis i przykłady znajdziesz w rozdziale [Zdarzenia sCommerce](developers/events.md).

- `sCommerce.CheckoutValidationRules` — tablica reguł walidacji przy składaniu zamówienia, przekazywana przez referencję (`data`, `rules`). Możesz dodawać, zastępować i usuwać reguły.
- `sCommerce.ResolveProductPriceMode` — tryb ustalania ceny produktu (`product`, `optionId`, `priceMode`). Pierwszy niepusty ciąg znaków określa tryb `auto` lub `wholesale`.
- `sCommerce.ResolveProductPrice` — cena produktu (`product`, `optionId`, `priceMode`, `currency`, `pricing`). Pierwsza odpowiedź w postaci liczby lub tablicy nadpisuje cenę. To zdarzenie obsługuje sPricing.
