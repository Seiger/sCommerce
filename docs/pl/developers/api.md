---
id: api
title: Integracja API
sidebar_position: 7
---

## Pakiet sCommerce API

sCommerce nie rejestruje już samodzielnie dostawców tras `sApi`. Punkty końcowe wymiany danych o kategoriach, produktach, zamówieniach, płatnościach, statusach i kursach walut udostępnia osobny pakiet `seiger/scommerce-api`.

Jeśli projekt wymaga integracji z API, zainstaluj `seiger/sapi` i `seiger/scommerce-api`. To pakiet `scommerce-api` deklaruje metadane `extra.sapi.route_providers`, dzięki czemu może udostępniać punkty końcowe `/api/v1/*` bez konfliktów z pakietem sklepu.

## Żądania powiązane z sesją sklepu

Żądania POST do `scommerce/add-to-cart`, `remove-from-cart`, `set-order-data`,
`process-order`, `pay-order/{method?}`, `quick-order`, `wishlist`, `vat-display`
i `container-exchange` wymagają bieżącego tokena CSRF sesji Evo. Dotyczy to gości
i zalogowanych klientów, zarówno z sufiksem przyjaznego adresu URL, jak i bez niego. Trasy sklepu są powiązane z sesją. Osobne trasy integracji
`/api/v1/*` mają własną autoryzację.

Wyślij `csrf_token()` jako `_token` w treści formularza/JSON albo w nagłówku
`X-CSRF-TOKEN`, razem z ciasteczkiem sesji. Token w treści ma pierwszeństwo przed nagłówkiem.
Token w parametrach adresu URL, ciasteczko z samym tokenem i `X-Requested-With` nie wystarczają.
Jeśli tokena brakuje lub jest błędny, serwer zwraca JSON z kodem HTTP `403` oraz polami `success: false`
i `error_code: csrf_token_mismatch` przed uruchomieniem obsługi. Po zmianie tokena
odśwież stronę. Nie ponawiaj automatycznie odrzuconej operacji.

```blade
<meta name="csrf-token" content="{{ csrf_token() }}">
<form method="post" action="{{ route('sCommerce.processOrder') }}">
    @csrf
    <button type="submit">Złóż zamówienie</button>
</form>
```

```javascript
fetch('/scommerce/set-order-data', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    },
    body: JSON.stringify({email: 'customer@example.com'})
});
```

Skrypty koszyka z pakietu i `callApi()` wysyłają token ze znacznika meta lub token wygenerowany podczas renderowania szablonu
Blade. Kod HTML i skrypty z tokenem generuj dla bieżącej sesji i wyklucz je
ze wspólnej pamięci podręcznej stron i CDN. Własne formularze i skrypty zamówień również muszą
wysyłać token. Trasy operatorów `payment-callback/*` nie korzystają z tego mechanizmu ochrony żądań przeglądarki.
Autentyczność wywołania zwrotnego sprawdza metoda płatności.

### Język żądań sklepu

Po zainstalowaniu **sLang** język strony wyznacza prefiks adresu URL (`/en/...`). Trasy `scommerce/*` nie mają prefiksu. sCommerce najpierw sprawdza nagłówek `X-sCommerce-Locale`. Jeśli jest pusty lub wskazuje język niedostępny w sklepie, system sprawdza prefiks ścieżki w nagłówku `Referer` z tego samego hosta. Jeśli tam również nie znajdzie obsługiwanego języka, używa języka domyślnego. Od tego wyboru zależą pole `lang` zamówienia, nazwy produktów w odpowiedzi koszyka i generowane linki.

Przy żądaniach z tego samego źródła przeglądarka zwykle wysyła ścieżkę w `Referer`. Jeśli `Referrer-Policy` ukrywa ścieżkę (`no-referrer`, `origin`, `strict-origin`), dodaj nagłówek języka we własnym skrypcie Blade.

```blade
<script>
    const headers = {'X-sCommerce-Locale': @json(evo()->getLocale())};
</script>
```

Bez sLang nagłówek jest ignorowany.

## Przesyłanie CSV

Import CSV wymaga sTask w wersji 2.3.3 lub nowszej. Nowe pliki CSV trafiają do `storage/uploads`.
Katalog `storage/stask/uploads` jest przestarzały jako miejsce przesyłania plików, ale pozostaje dozwolonym źródłem
starszych plików zarejestrowanych jawnie. Pozostałe procesy robocze przechodzą na nową lokalizację niezależnie.
Przekaż `upload_id` z odpowiedzi na przesłanie pliku do akcji `import` procesu roboczego. Identyfikator jest przypisany do
zalogowanego pracownika, procesu roboczego i jednego utworzonego zadania. Sama ścieżka ani opcja `filename`
nie uprawniają do importu. Uruchomienie i przesłanie pliku wymagają sesji w panelu i uprawnienia
`stask`. Niezarejestrowane stare pliki prześlij ponownie albo zarejestruj zaufanym
kodem serwera przez `TaskUploadStorage::register()`.

```php
$task = $worker->createTask('import', ['upload_id' => $uploadResponse['upload_id']]);
```

Rejestracja pliku jest ważna siedem dni. Proces roboczy odczytuje zwykły plik CSV z jednego z dwóch
dozwolonych katalogów przez zweryfikowany otwarty strumień. Odrzuca dowiązania symboliczne
i pliki z podmienioną zawartością. Aktualizuj sTask i sCommerce razem.

sTask przyjmuje pliki do 100 MiB. sCommerce importuje pliki CSV do 50 MiB i do 1 000 000 rekordów danych.
Wiersz nagłówka nie wlicza się do limitu. Większy plik podziel przed importem, zachowując nagłówki
w każdej części. Znaki nowego wiersza w cudzysłowach należą do tego samego rekordu.
Parametry są sprawdzane przed utworzeniem zadania i ponownie przy jego uruchomieniu.

Przy imporcie i eksporcie obowiązują poniższe zasady.

- Obie akcje przyjmują jeden drukowalny znak ASCII lub tabulator jako `delimiter`
  (domyślnie `;`), jeden widoczny znak ASCII jako `enclosure` (domyślnie `"`)
  oraz ukośnik odwrotny (domyślnie) lub pusty ciąg jako `escape`. Znaki muszą się różnić.
- Dla `import` podaj `upload_id`. `batch_size` to liczba całkowita od 1 do 1000
  (domyślnie 100). Pozostaw `use_temp_table` wyłączone.
- Dla `export` opcja `add_bom` jest domyślnie włączona. Opcje logiczne przyjmują
  `true`, `false`, `1`, `0` lub ich odpowiedniki tekstowe.

## Nadpisywanie ustawień w projekcie

Własne punkty końcowe projektu nadal możesz rejestrować w pliku `core/custom/composer.json` w sekcji `extra.sapi.route_providers`. Przy wykrywaniu tras sApi daje pierwszeństwo deskryptorom projektu przed deskryptorami pakietów dla tego samego klucza `{version}/{endpoint}`.

## Ponowna płatność za zapisane zamówienie

`POST /scommerce/pay-order/{method?}` wymaga tokena CSRF i pola `order` z nieprzewidywalnym identyfikatorem zapisanego zamówienia. Liczbowy klucz główny go nie zastępuje. Przy `user_id > 0` wymagana jest sesja właściciela w sklepie. W przypadku zamówienia gościa dostęp zapewnia nieprzewidywalny identyfikator tego zamówienia. Dla nieznanego, usuniętego, niejednoznacznego lub cudzego zamówienia serwer zwraca `404` przed wywołaniem metody płatności.

Obowiązuje instancja z `payment_info.method`. Inna instancja wskazana w adresie URL lub w polu `payment_method` treści żądania powoduje odpowiedź `409`. Bramka otrzymuje zapisane zamówienie z przygotowanymi przez serwer polami `order`, `payment`, `payment_method` i `checkout_context`. Podmiana `cost`, `products`, `currency`, `payment_info`, `payment_request`, właściciela, telefonu, metadanych lub flag trybu testowego i produkcyjnego po stronie klienta nie zmienia danych płatności. Dowolne pola klienta nie trafiają do `processPayment()`.

Płatności otrzymane, zwrócone, sporne i niepotwierdzone nie uruchamiają nowej płatności. Jeśli system już otrzymał lub zarezerwował środki, nie żąda ponownie pełnej kwoty. Tylko metody z `InstallmentPaymentMethodInterface` obsługują płatności częściowe. System ustala kolejną ratę i dokładną należność na podstawie rejestru. Starsze płatności częściowe i autoryzacje o nieznanej kwocie wymagają uzgodnienia. Niedostępna kwota pozostała do zapłaty powoduje odpowiedź `409`, a nieobsługiwany harmonogram `422`. Odpowiedź HTTP zachowuje kod odmowy lub `503` z bramki. W razie błędu zawiera tylko pola błędu, bez wewnętrznych powiązań ani adresu URL.

Bramka odpowiada za blokadę, ponowne sprawdzenie zamówienia i wykorzystanie istniejącej próby płatności. Przed utworzeniem płatności u operatora zapisz rezerwację lub skorzystaj z udokumentowanej idempotentności operatora. `payOrder()` nie obejmuje całego żądania do banku transakcją, która mogłaby wycofać rezerwację. System normalizuje wartości `true` i `false` zwracane przez metody bez bankowego API do postaci tablicy wyników.
