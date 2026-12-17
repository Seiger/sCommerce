# Masa i wymiary produktu

Edytuj pomiary na karcie **Atrybuty** formularza produktu. Każde pole pokazuje swoją jednostkę. Wprowadź nieujemną liczbę całkowitą. Puste pole oznacza zero.

| Atrybut | Jednostka | Przykład |
| --- | --- | --- |
| `weight` | gramy | 1000 dla 1 kg |
| `width`, `height`, `length` | milimetrów | 255 dla 25.5 cm |
| `volume` | mililitry | 500 dla 0.5 l |

## Odczyt i zapis wymiarów

Użyj modelu produktu, aby zapisać wartość w swoim magazynie.

```php
$product->setPhysicalValue('weight', 1000)->save();
$measurements = $product->physicalValues();
$weight = $product->attribute('weight');
```

`physicalValues()` zwraca wszystkie pięć pomiarów. Brakujące wartości domyślne do zera. Nieczytelna wartość powoduje wyjątek. Dla wyświetlacza `attribute('weight')` podaje wartość zapisaną w `value` i sformatowaną etykietę, taką jak `1kg` w `label`. Dostęp do `$product->weight` bezpośrednio nie odczytuje atrybutu.

Koszyk i szybki zamówienie używać `physicalPayload()` dla danych linii. Zapisuje i pomija nieczytelne pomiary, więc kasowanie może być kontynuowane.

## Uaktualnij istniejący sklep

Migracja tworzy brakujące atrybuty liczbowe (typ `0`), tłumaczenia i linki do kategorii `0`. Świeże instalacje przechowują pomiary tylko w atrybutach. W przypadku aktualizacji migracja pozostawia istniejące kolumny produktów i ich wartości. Duplikaty aliasów lub nieobsługiwanych typów zatrzymują migrację. Włączanie go z powrotem zachowuje dane atrybutów.

Kiedy zapisujesz produkt, każda dodatnia liczba całkowita w starszej kolumnie zastępuje odpowiedni atrybut. Ta sama transakcja resetuje tę kolumnę do zera. Kolejne zapiski ignorują zera. Ułamkowa wartość spuścizna nie ma niezawodnej jednostki, więc formularz zachowuje ją dostępną do ręcznej korekcji do momentu wprowadzenia wymiany.

Menadżer zapisuje produkt źródłowy przed kopiowaniem jego atrybutów. CSV importuje dotychczasowe klucze map do atrybutów. Importerzy zewnętrzni, którzy korzystają z luzem SQL, `insert`, `upsert` lub `query()->update()` ominą logika oszczędzania modelu. Zapisz atrybuty wyraźnie i załącz pomiary podczas wymiany pełnego zestawu atrybutów.

## Istniejące atrybuty listy

Migracja zachowuje atrybuty listy (typ `3`), ID opcji, linki i wybór produktów. Opcja `alias` posiada pomiar w swoim urządzeniu pamięciowym, a `base` posiada etykietę wyświetlacza. Na przykład opcja z aliasem `1000` może wyświetlić `1kg`. Opcja ID i etykieta nie określają pomiaru.

Zapisywanie pomiaru ponownie umożliwia użycie pasującego aliasu. Jeśli nie istnieje, sCommerce tworzy jeden z etykietą jednostkową, taką jak `250g`, `25.5cm` lub `500ml`. Atrybut zachowuje swój typ listy.
