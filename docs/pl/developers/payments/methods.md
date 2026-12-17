---
id: methods
title: Wbudowane metody płatności
sidebar_position: 2
---

# Gotówka i przelewy bankowe

W menedżerze otwórz ustawienia płatności, włącz metodę i wprowadź jej tytuł i instrukcje. Edycja metod płatności wymaga `scommerce_payments_manage`. Jeśli używasz kilku kont, nadaj każdej instancji osobny identyfikator.

Obie metody przyjmują zamówienie bez kontaktu z bankiem. Sukces `processPayment()` pozwala kontynuować realizację zamówienia. Wpłatę zarejestruj dopiero po otrzymaniu pieniędzy. Żadna z metod nie obsługuje powiadomień od operatora płatności.

## Gotówka

Użyj `CashPayment`, gdy kurier lub kasjer zbiera pieniądze. Wpisz instrukcje odbioru lub dostawy w `info`. Metoda zwraca pusty ciąg z `payButton()`. Wyświetlaj instrukcje w trakcie realizacji zamówienia, jeśli klient ich potrzebuje.

## Płatność przelewem

Wprowadź dane bankowe w ustawieniach `BankInvoicePayment`. Przed ich opublikowaniem należy sprawdzić konto i odniesienie do płatności.

| Pole | Wartość |
| --- | --- |
| `account_holder` | Odbiorca |
| `bank_name` | Nazwa banku |
| `account_number` | Numer rachunku |
| `bank_code` | Kod bankowy |
| `tax_id` | Identyfikator podatkowy |
| `info` | Instrukcje płatności |

### Wyświetlanie instrukcji po zamówieniu

Przed wyświetleniem szczegółów sprawdź uprawnienia do zamówienia. Na stronie z podziękowaniem wywołaj `sCommerce::payButton($lookup)`. Metoda sprawdza zapisane zamówienie, wybrane konto i kwotę do zapłaty. Jeśli płatność jest niedostępna, zwraca pusty ciąg znaków. Wyklucz stronę ze współdzielonej pamięci podręcznej.

Pierwszy dostępny szablon wygrywa. Skopiuj szablon dostawcy do pierwszej ścieżki, aby go dostosować.

1. `views/payment/bank_invoice.blade.php`
2. `core/custom/packages/seiger/views/sCommercePro/Payment/bank_invoice.blade.php`
3. `core/vendor/seiger/scommerce/views/payment/bank_invoice.blade.php`

Szablon otrzymuje powyższe pola oraz `title`, `order_id`, `cost`, `currency` i `payment_terms` (domyślnie 7 dni). Przy płatności w ratach wyświetla bieżącą ratę w zapisanej walucie. Używaj składni Blade z automatycznym kodowaniem znaków specjalnych dla wszystkich wartości.

```blade
<h3>{{ $title }}</h3>
<p>{{ $account_holder }} · {{ $account_number }}</p>
<p>#{{ $order_id }} · {{ $cost }} {{ $currency }}</p>
<p>{{ $info }}</p>
```

Jeśli brakuje danych, sprawdź najpierw dostęp, instancję płatności i saldo. Następnie sprawdź ścieżki szablonu i dziennik renderingu. Wyświetlanie instrukcji nie generuje PDF ani nie potwierdza transferu.

## Rejestracja wpłaty

Porównaj kwotę, walutę i numer zamówienia z potwierdzeniem lub wyciągiem bankowym. Zarejestruj wpłatę w zamówieniu, korzystając z uprawnienia `scommerce_payment_record`. Do raportów używaj rejestru płatności. Nie umieszczaj danych płatności na stronach publicznych ani w logach.

Automatyczne księgowanie jest domyślnie wyłączone. Dla `settle_on_statuses` wybierz tylko statusy potwierdzające wpływ środków. W przypadku rzeczywistego zamówienia zadanie w tle może uzupełnić pominiętą wpłatę. Przed ręcznym dodaniem wpłaty sprawdź istniejące wpisy.

- [Metody płatności, rejestr i rozrachunek offline](index.md)
- [Zwroty środków](refunds.md)
- [Zarządzanie zamówieniami](../../admin/index.md)
- [Żądania dotyczące sklepu](../api.md)
