---
id: methods
title: Wbudowane metody płatności
sidebar_position: 2
---

# Gotówka i przelewy bankowe

W panelu administracyjnym otwórz ustawienia płatności, włącz metodę i wpisz jej nazwę oraz instrukcje. Edycja wymaga uprawnienia `scommerce_payments_manage`. Jeśli masz kilka rachunków, nadaj każdej skonfigurowanej instancji osobny identyfikator.

Obie metody przyjmują zamówienie bez kontaktu z bankiem. Pomyślna odpowiedź `processPayment()` pozwala kontynuować składanie zamówienia. Zarejestruj wpłatę dopiero po otrzymaniu pieniędzy. Obie metody działają bez wywołań zwrotnych operatora.

## Gotówka

Użyj `CashPayment`, gdy pieniądze przyjmuje kurier lub kasjer. Wpisz warunki odbioru osobistego lub dostawy w `info`. Metoda `payButton()` zwraca pusty ciąg znaków. W razie potrzeby wyświetl instrukcje klientowi przy składaniu zamówienia.

## Przelew na konto

Wprowadź dane bankowe w ustawieniach `BankInvoicePayment`. Przed publikacją sprawdź numer rachunku i tytuł przelewu.

| Pole | Wartość |
| --- | --- |
| `account_holder` | Odbiorca |
| `bank_name` | Nazwa banku |
| `account_number` | Numer rachunku |
| `bank_code` | Kod banku |
| `tax_id` | Identyfikator podatkowy |
| `info` | Instrukcje płatności |

### Wyświetlanie instrukcji po złożeniu zamówienia

Przed wyświetleniem jakichkolwiek danych sprawdź prawo dostępu do zamówienia. Na stronie z podziękowaniem wywołaj `sCommerce::payButton($lookup)`. Metoda sprawdza zapisane zamówienie, wybrany rachunek i kwotę pozostałą do zapłaty. Jeśli płatność jest niedostępna, zwraca pusty ciąg znaków. Wyklucz stronę ze wspólnej pamięci podręcznej.

System używa pierwszego dostępnego szablonu. Aby dostosować go do projektu, skopiuj szablon pakietu pod pierwszą z poniższych ścieżek.

1. `views/payment/bank_invoice.blade.php`
2. `core/custom/packages/seiger/views/sCommercePro/Payment/bank_invoice.blade.php`
3. `core/vendor/seiger/scommerce/views/payment/bank_invoice.blade.php`

Szablon otrzymuje powyższe pola oraz `title`, `order_id`, `cost`, `currency` i `payment_terms` (domyślnie 7 dni). Przy płatności według harmonogramu pokazuje bieżącą ratę w walucie zamówienia. Dla wszystkich wartości używaj składni Blade z automatycznym kodowaniem znaków specjalnych.

```blade
<h3>{{ $title }}</h3>
<p>{{ $account_holder }} · {{ $account_number }}</p>
<p>#{{ $order_id }} · {{ $cost }} {{ $currency }}</p>
<p>{{ $info }}</p>
```

Jeśli brakuje danych do przelewu, sprawdź dostęp, instancję metody płatności i pozostałą należność. Następnie sprawdź ścieżki do szablonów i dziennik błędów renderowania. Wyświetlenie instrukcji nie tworzy pliku PDF ani nie potwierdza przelewu.

## Rejestracja wpłaty

Porównaj kwotę, walutę i numer zamówienia z potwierdzeniem lub wyciągiem bankowym. Zarejestruj wpłatę w zamówieniu, korzystając z uprawnienia `scommerce_payment_record`. Do raportów używaj rejestru płatności. Nie umieszczaj danych płatności na stronach publicznych ani w logach.

Automatyczne księgowanie jest domyślnie wyłączone. Dla `settle_on_statuses` wybierz tylko statusy potwierdzające wpływ środków. W przypadku rzeczywistego zamówienia zadanie w tle może uzupełnić pominiętą wpłatę. Przed ręcznym dodaniem wpłaty sprawdź istniejące wpisy.

- [Metody płatności, rejestr i rozliczenia offline](index.md)
- [Zwroty środków](refunds.md)
- [Zarządzanie zamówieniami](../../admin/index.md)
- [Żądania sklepu](../api.md)
