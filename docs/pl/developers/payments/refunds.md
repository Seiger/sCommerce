# Zwrot, skonfigurowane konta i zewnętrzne zapisy

> Wersja 1.5.0 jest planowana i nieopublikowana. Patrz [Polityka wydania API](../../developer-guide.md).

Od 1.5.0, płatność rejestrowa jest właścicielem skonfigurowanej instancji płatności niezależnie od bieżącego `payment_info.method` zamówienia. Każdy wiersz menedżera wykorzystuje możliwości przechwytywania/refundowania/anulowania tej instancji i flagę częściowego przejęcia.

## Powiązanie pierwotnej płatności

Kod zaufanego dostawcy dostarcza oba pola tożsamości z rzeczywistego obiektu metody:

```php
$result = $flow->record($order, new LedgerEntry(
    'final', 'captured', 100.00, $order->currency,
    $providerNamespace, $providerPaymentId,
    methodKey: $method->getIdentifier(),
    methodId: $method->getId(),
));
```

Metody `recordAuthorized()`, `recordFailed()`, `recordCaptured()` i `recordRefunded()` przyjmują nazwane parametry `methodKey` i `methodId`. Nowe powiązanie wymaga obu wartości z tego samego wpisu konfiguracji. Nigdy nie pobieraj ich od klienta. Wpis `_ledger` w metadanych nie tworzy ani nie zmienia powiązania.

Powiadomienia mogą pomijać oba pola, aby zachować wcześniejsze powiązanie. Zwroty dziedziczą je po płatności nawet po usunięciu metody. Brak, zastąpienie lub niejednoznaczność instancji blokuje automatyczne operacje u operatora, ale nadal można księgować zdarzenia. Nowy wpis o tym samym kluczu nie przejmuje starych płatności. Dla innego konta sprzedawcy utwórz osobny wpis. Używaj stałej przestrzeni nazw konta i środowiska do 32 znaków oraz rzeczywistego ID operacji jako `providerRef`.

Dla starszej płatności bez powiązania musi istnieć dokładnie jeden wpis operatora, wliczając nieaktywne. Pierwsza dozwolona operacja utrwala powiązanie. W razie wątpliwości ponownie zarejestruj pierwotną operację ze sprawdzonymi wartościami bez zmiany kwot i historii. Operatorzy z przestrzenią nazw wymagają jawnego powiązania. Ponowienia i odzyskiwanie używają pierwotnego konta nawet po zmianie metody w zamówieniu.

## Możliwości i uprawnienia

Każda operacja w panelu wymaga `exec_module`. Pozostałe uprawnienia sprawdzaj osobno.

| Metoda | Operacja | Uprawnienie |
| --- | --- | --- |
| Interfejsy wbudowane | Pobranie, zwrot lub anulowanie przez pierwotną instancję | Odpowiednio `scommerce_payment_capture`, `scommerce_payment_refund`, `scommerce_payment_cancel` |
| `OfflineSettlementPaymentMethodInterface` | Wpłata i zwrot na poziomie zamówienia, limit osobno dla każdej instancji | `scommerce_payment_record` |
| `DelegatedPaymentOperationsInterface` | Własny trwały rejestr bez powtórnego wykonania przez sCommerce. Zwrot wymaga zgłoszenia rezerwacji | Uprawnienie do danej operacji |
| Metoda niedostępna, nieobsługiwana lub niejednoznaczna | Bez automatycznej operacji. Zapis zewnętrzny wymaga znanego limitu | Oba uprawnienia z kolejnego wiersza |
| Zewnętrzny zapis w PHP | Księgowanie i audyt bez wywołania operatora | `scommerce_payment_refund` **i** `scommerce_payment_external_refund` |

Migracja `2026_12_10_000000_add_external_refund_permission.php` nadaje nowe prawo tylko roli administratora 1. Innym rolom nadaj je jawnie. Integracja musi zapewnić autoryzowaną sesję CMS. API ustala na jej podstawie tożsamość osoby wykonującej operację. Nie ma do tego przycisku ani akcji HTTP.

Limit uwzględnia pierwotną wpłatę, zwroty potwierdzone i oczekujące, aktywne rezerwacje i saldo netto zamówienia. Karta podarunkowa i płatnicza zachowują odrębne konta i limity. Dozwolone zwroty pozostają dostępne po zamknięciu.

## Delegowane magazyny danych

Zaimplementuj też `PaymentRefundReservationInterface::reservedRefundMinor($payment, $exceptKey = null)`. Zwróć w całkowitych jednostkach podrzędnych trwałe rezerwacje lokalne **nieujęte w rejestrze** dla tej płatności. Pomiń już zapisane zwroty, także oczekujące. Odczyt jest lokalny, bez zapisu i połączeń sieciowych. Brak interfejsu, kwota ujemna lub błąd blokują nowe zwroty i zewnętrzne wpisy zależne od salda.

Eliminuj duplikaty i ponownie sprawdzaj oraz rezerwuj kwotę pod tą samą blokadą wiersza zamówienia. Wyjaśnij niepewny wynik przed kolejnym wywołaniem operatora. Zapisz `operation_key` z `$request->idempotencyKey` oraz `reason` w metadanych zwrotu. Ponowienie zwraca potwierdzony wynik. Zmiana kwoty lub powodu powoduje konflikt. Własny proces wznawia operacje oczekujące. Wbudowane uzgadnianie ich nie wykonuje.

## Zapis już zakończonej refundacji zewnętrznej

```php
$outcome = (new OrderPaymentAction())->recordExternalRefund(
    $order,
    $parentPayment,
    retryKey: 'erp/refund/return-123',
    amount: 20.00,
    refundRef: 'actual-provider-refund-id',
    reason: 'Confirmed refund in provider dashboard; return 123',
);
```

Serwerowe API PHP ufa potwierdzeniu uprawnionego wywołującego i nie kontaktuje się z operatorem. Użyj stałego klucza ponowienia i rzeczywistego ID zwrotu z webhooka. Nie używaj ID płatności, ID zdarzenia ani nowego numeru lokalnego. Gdy brak stałego ID zwrotu, adapter i obsługa powiadomień muszą wyznaczać ten sam identyfikator operacji.

Blokada zamówienia obejmuje sprawdzenie limitu, zaksięgowanie i audyt `external_refund` z wykonawcą, powodem, ID zwrotu oraz wierszami płatności i zwrotu. Błąd audytu wycofuje wpis. Ponowienie zwraca ten sam wynik. Zmiana kwoty, identyfikatora lub powodu powoduje konflikt. Webhook z `(provider, refundRef)` jest liczony tylko raz niezależnie od kolejności. Rezerwacja oczekującego zwrotu jest rozliczana raz. Uzgadnianie nie wywołuje operatora.

System korzysta z istniejących tabel bez automatycznego uzupełniania historii. Sprawdź powiązanie kont, ponowienia i uprawnienia dla każdej płatności we własnych integracjach i szablonach. Operatora przetestuj osobno.
