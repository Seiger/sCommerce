# Zwroty, skonfigurowane konta i wpisy zewnętrzne

> Wersja 1.5.0 jest w planach. Jeszcze się nie ukazała. Zobacz [zasady oznaczania wersji API](../../developer-guide.md).

Od wersji 1.5.0 każdy wpis płatności ma własną skonfigurowaną instancję metody, niezależnie od bieżącej wartości `payment_info.method` zamówienia. Dostępne operacje i obsługę częściowego pobrania środków system ustala osobno dla każdego wpisu.

## Powiązanie pierwotnej płatności

Zaufany kod operatora przekazuje oba pola z rzeczywistego obiektu metody płatności.

```php
$result = $flow->record($order, new LedgerEntry(
    'final', 'captured', 100.00, $order->currency,
    $providerNamespace, $providerPaymentId,
    methodKey: $method->getIdentifier(),
    methodId: $method->getId(),
));
```

Skrócone metody `recordAuthorized()`, `recordFailed()`, `recordCaptured()` i `recordRefunded()` przyjmują te same opcjonalne parametry nazwane `methodKey` i `methodId`. Nowe powiązanie wymaga obu wartości wskazujących ten sam rekord konfiguracji. Nigdy nie pobieraj ich z żądania klienta. Dowolna wartość `_ledger` w metadanych nie może utworzyć ani zastąpić powiązania.

Wywołanie zwrotne może pominąć oba pola, zachowując istniejące powiązanie. Zwrot dziedziczy parę pierwotnej płatności nawet po usunięciu metody. Operacje finansowe nadal można rejestrować, ale brak, zastąpienie lub niejednoznaczność instancji blokuje automatyczne działania. Ponowne utworzenie tego samego klucza z nowym identyfikatorem nie przekierowuje starej płatności. Dla innego konta sprzedawcy utwórz nowy rekord ustawień. Nie zmieniaj przeznaczenia starego identyfikatora. Operator musi używać stałej przestrzeni nazw konta i środowiska o długości do 32 znaków oraz rzeczywistego identyfikatora operacji finansowej jako `providerRef`.

Dla starszej płatności bez pary system rozpoznaje metodę tylko wtedy, gdy istnieje dokładnie jeden rekord konfiguracji operatora, wliczając rekordy nieaktywne. Pierwsza dozwolona operacja utrwala zweryfikowaną instancję. Niejednoznaczne wpisy wymagają uzgodnienia z zaufanym źródłem. Ponownie zarejestruj tę samą pierwotną operację ze sprawdzoną parą. System nie odgaduje ani masowo nie nadpisuje kwot i historii. Operator z przestrzenią nazw wymaga jawnego powiązania. Zapis operacji zachowuje parę, dzięki czemu ponowienia i uzgadnianie korzystają z tego samego konta nawet po zmianie metody w zamówieniu.

## Możliwości i uprawnienia

Każda operacja płatnicza w panelu wymaga `exec_module`. Możliwości można łączyć niezależnie.

| Metoda | Operacje płatnicze i ewidencja | Wymagane uprawnienie |
| --- | --- | --- |
| Wbudowane interfejsy pobrania, zwrotu i anulowania | Tylko obsługiwane operacje przez instancję pierwotnej płatności | Odpowiednio `scommerce_payment_capture`, `scommerce_payment_refund`, `scommerce_payment_cancel` |
| `OfflineSettlementPaymentMethodInterface` | Rejestracja wpłaty i zwrotu na poziomie zamówienia. Limit zwrotu uwzględnia tylko tę skonfigurowaną instancję | `scommerce_payment_record` |
| `DelegatedPaymentOperationsInterface` | Własny trwały magazyn operacji, bez drugiego magazynu wykonującego operacje w sCommerce. Nowe zwroty wymagają też opisanego niżej odczytu lokalnych rezerwacji | Odpowiednie uprawnienie do pobrania, zwrotu lub anulowania |
| Automatyczna metoda nieobsługiwana, niedostępna lub niejednoznaczna | Bez automatycznego wywołania operatora. Zewnętrzne API PHP może zapisać potwierdzoną operację, jeśli da się określić jej limit | Uprawnienia do zwrotu i zapisu zewnętrznego |
| Zapis zewnętrzny w PHP dla kwalifikującej się pierwotnej płatności | Wyłącznie atomowy zapis w ewidencji i audyt, bez zwrotu, pobrania, anulowania ani odpytywania operatora | `scommerce_payment_refund` **i** `scommerce_payment_external_refund` |

Migracja `2026_12_10_000000_add_external_refund_permission.php` automatycznie przyznaje nowe uprawnienie tylko roli administratora o identyfikatorze 1. Uruchom migracje pakietu i w razie potrzeby jawnie przyznaj to uprawnienie innym upoważnionym rolom. API ustala autora na podstawie użytkownika zalogowanego w panelu CMS. Nie można podać innego identyfikatora autora. Nie ma nowego przycisku w panelu ani akcji HTTP do zapisu zewnętrznego. Integracja serwerowa sama zapewnia autoryzowany kontekst CMS.

Limit zależy od kwoty pierwotnej płatności pomniejszonej o zwroty wykonane i oczekujące oraz aktywne rezerwacje systemowe. Uwzględnia też rzeczywiste saldo zamówienia. Przy płatności kartą podarunkową i bankową system nie łączy danych dostępowych ani kwot zwrotów różnych kont. Po zamknięciu zamówienia nadal można wykonać zwroty dozwolone przez bieżące zasady pobierania należności.

## Delegowane magazyny danych

Oprócz interfejsu delegowania zaimplementuj `PaymentRefundReservationInterface::reservedRefundMinor($payment, $exceptKey = null)`. Metoda zwraca jako liczbę całkowitą w najmniejszych jednostkach waluty kwotę zarezerwowaną lokalnie dla danej pierwotnej płatności i **jeszcze nieuwzględnioną w rejestrze**. Pomiń kwoty już zapisanych wpisów pending i refunded. Odczyt jest wyłącznie lokalny, bez połączeń sieciowych i zmian danych. Brak interfejsu, ujemny wynik lub błąd odczytu blokują nowe zwroty i wpisy zewnętrzne zależne od tego salda.

Implementacja delegowana musi usuwać duplikaty na podstawie klucza ponowienia, ponownie sprawdzać i rezerwować kwotę pod tą samą blokadą rekordu zamówienia oraz wyjaśniać nieznane wyniki przed wywołaniem operatora. Wstępna kontrola pakietu nie zastępuje kontroli we własnej transakcji magazynu. W metadanych zwrotu zapisz `operation_key` z `$request->idempotencyKey` oraz `reason` z żądania. Powtórzenie zakończonej operacji zwróci potwierdzony wynik bez kolejnego wywołania płatności. Zmiana kwoty lub przyczyny spowoduje konflikt. Wpisy pending obsługuje dalej ten sam proces delegowany. Uzgadnianie przeprowadza jego własny proces roboczy. Wbudowane uzgadnianie nie wykonuje operacji delegowanych.

## Rejestracja wykonanego zwrotu zewnętrznego

```php
$outcome = (new OrderPaymentAction())->recordExternalRefund(
    $order,
    $parentPayment,
    retryKey: 'erp/refund/return-123',
    amount: 20.00,
    refundRef: 'actual-provider-refund-id',
    reason: 'Zwrot środków potwierdzony w panelu operatora, zwrot towaru nr 123',
);
```

API działa po stronie serwera w PHP i nie udostępnia publicznej trasy. Użyj stałego klucza ponowienia i dokładnego identyfikatora operacji zwrotu z webhooka. Nie używaj identyfikatora pierwotnej płatności, zdarzenia ani nowego identyfikatora lokalnego. API ufa potwierdzeniu uprawnionego wywołującego i nie sprawdza wykonania operacji u operatora. Jeśli operator nie ma stałego identyfikatora zwrotu, adapter musi najpierw ustalić wspólny z obsługą wywołania zwrotnego identyfikator tej operacji finansowej.

Blokada zamówienia obejmuje sprawdzenie limitu, wpis do rejestru i zakończony wpis audytowy `external_refund` z autorem, przyczyną, identyfikatorem zwrotu oraz wpisami źródłowym i wynikowym. System nie próbuje kontaktować się z operatorem. Ponowienie z tym samym kluczem zwraca zapisany wynik. Zmiana kwoty, identyfikatora lub przyczyny powoduje konflikt. Webhook przed zapisem lub po nim odnosi się do tej samej operacji `(provider, refundRef)` i nie powiela zwrotu. Potwierdzenie oczekującego zwrotu rozlicza jego rezerwację tylko raz. Błąd zapisu audytu wycofuje wpis finansowy. Audyt zewnętrzny nigdy nie trafia do uzgadniania z operatorem.

System korzysta z dotychczasowych tabel rejestru i operacji. Nie ma migracji historycznych powiązań. Zewnętrzne integracje z wieloma kontami muszą przekazywać parę, metody delegowane muszą implementować kontrakt rezerwacji i ponowień, a własne szablony muszą odczytywać dostępne operacje każdego wpisu. Wymagania te nie potwierdzają zachowania zewnętrznych operatorów w środowisku produkcyjnym.
