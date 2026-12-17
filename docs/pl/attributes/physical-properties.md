# Masa i wymiary produktu

Edytuj pomiary na karcie **Atrybuty** formularza produktu. Każde pole pokazuje swoją jednostkę. Wprowadź nieujemną liczbę całkowitą. Puste pole oznacza zero.

| Atrybut | Jednostka | Przykład |
| --- | --- | --- |
| `weight` | gramy | 1000 dla 1 kg |
| `width`, `height`, `length` | milimetry | 255 dla 25,5 cm |
| `volume` | mililitry | 500 dla 0,5 l |

## Odczyt i zapis

Przekaż modelowi produktu wartości w jednostkach, w których mają być zapisane.

```php
$product->setPhysicalValue('weight', 1000)->save();
$measurements = $product->physicalValues();
$weight = $product->attribute('weight');
```

`physicalValues()` zwraca wszystkie pięć parametrów. Brakującej wartości odpowiada zero, a błędna wartość powoduje wyjątek. Do wyświetlania użyj `attribute('weight')`. W polu `value` znajdziesz zapisaną wartość, a etykietę z jednostką, np. `1kg`, w polu `label`. Bezpośredni odczyt `$product->weight` nie pobiera wartości atrybutu.

Koszyk i formularz szybkiego zamówienia pobierają dane pozycji za pomocą `physicalPayload()`. Jeśli metoda nie może odczytać któregoś pomiaru, zapisuje błąd w dzienniku i pomija ten pomiar, aby klient mógł dokończyć zamówienie.

## Aktualizacja istniejącego sklepu

Migracja tworzy brakujące atrybuty liczbowe (typ `0`), tłumaczenia i powiązania z kategorią `0`. W nowych instalacjach pomiary są przechowywane wyłącznie w atrybutach. Podczas aktualizacji migracja zachowuje stare kolumny i dane. Powtarzające się aliasy lub nieobsługiwane typy zatrzymują migrację. Wycofanie migracji zachowuje dane atrybutów.

Podczas zapisywania produktu każda dodatnia liczba całkowita ze starej kolumny zastępuje wartość odpowiedniego atrybutu. W tej samej transakcji system zeruje kolumnę. Przy kolejnych zapisach pomija zero. Ponieważ jednostka starszej wartości ułamkowej jest nieznana, wartość pozostaje w formularzu do czasu ręcznego wprowadzenia nowej.

Panel administracyjny zapisuje produkt przed skopiowaniem jego atrybutów. Import CSV przekształca stare klucze w atrybuty. Zbiorcze operacje SQL, `insert`, `upsert` i `query()->update()` pomijają mechanizm zapisu modelu. W zewnętrznych importerach zapisuj atrybuty jawnie. Przy zastępowaniu całego zestawu atrybutów uwzględnij też parametry fizyczne.

## Istniejące atrybuty typu lista

Migracja zachowuje listy (typ `3`), identyfikatory opcji, powiązania i opcje wybrane dla produktów. Pole `alias` opcji zawiera pomiar w jednostkach używanych do zapisu, a pole `base` zawiera etykietę. Przykładowo opcja o aliasie `1000` może mieć etykietę `1kg`. Identyfikator i etykieta opcji nie określają wartości pomiaru.

Przy zapisie system ponownie wykorzystuje opcję o pasującym aliasie. Jeśli jej nie ma, sCommerce tworzy opcję z etykietą, np. `250g`, `25.5cm` lub `500ml`. Atrybut pozostaje listą.
