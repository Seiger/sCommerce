---
id: api
title: Integracja API
sidebar_position: 7
---

## Pakiet sCommerce API

sCommerce nie rejestruje już samych dostawców tras `sApi`. Punkty końcowe wymiany danych dla kategorii, produktów, zamówień, płatności, statusów i kursów walut są dostarczane w osobnym pakiecie `seiger/scommerce-api`.

Zainstaluj `seiger/sapi` i `seiger/scommerce-api` w projekcie, gdy wymagana jest integracja API. Pakiet `scommerce-api` jest właścicielem metadanych `extra.sapi.route_providers`, dzięki czemu może naświetlać punkty końcowe `/api/v1/*` bez konfliktu z pakietem storefront.

## CSRF w żądaniach witryny

Żądania POST do `scommerce/add-to-cart`, `remove-from-cart`, `set-order-data`,
`process-order`, `pay-order/{method?}`, `quick-order`, `wishlist`, `vat-display`
i `container-exchange` wymagają bieżącego tokena CSRF sesji Evo. Dotyczy to gości
i zalogowanych klientów, z sufiksem URL i bez niego. Oddzielne trasy integracji
`/api/v1/*` zachowują własne uwierzytelnianie.

Wyślij `csrf_token()` jako `_token` w treści formularza/JSON albo w nagłówku
`X-CSRF-TOKEN`, razem z cookie sesji. Token w treści ma pierwszeństwo.
Parametry URL, cookie z samym tokenem i `X-Requested-With` nie wystarczają.
Brak lub nieprawidłowy token powoduje odpowiedź JSON HTTP `403` z `success: false`
i `error_code: csrf_token_mismatch` przed uruchomieniem obsługi. Po zmianie tokena
odśwież stronę; nie ponawiaj automatycznie odrzuconych operacji.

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

Skrypty koszyka i `callApi()` wysyłają token meta lub token wyrenderowany w widoku
Blade. Fragmenty HTML/skryptów z tokenem generuj dla bieżącej sesji i wyklucz je
ze wspólnego cache stron/CDN. Własne formularze i skrypty zamówień również muszą
wysyłać token. Trasy `payment-callback/*` nie używają tego middleware przeglądarki;
metoda płatności uwierzytelnia callback.

### Język żądań sklepu

Z **sLang**, język pochodzi z prefiksu URL (`/en/...`), ale trasy `scommerce/*` nie mają prefiksu. Te trasy przyjmują zatem język strony, która wysłała zapytanie: najpierw z nagłówka `X-sCommerce-Locale`, inaczej z przedrostka języka tego samego komputera `Referer`. Wartość musi być jednym z pierwszych języków sLang; wszystko inne jest ignorowane i używany jest domyślny język. Zamówienie `lang`, nazwy produktów w koszykach odpowiedzi i generowane linki następnie postępuj zgodnie z tym językiem.

Przeglądarki domyślnie wysyłają `Referer` o tym samym pochodzeniu. Jeśli Twoja witryna ustawiła `Referrer-Policy`, który usuwa ścieżkę (`no-referrer`, `origin`, `strict-origin`), wyślij nagłówek ze skryptów własnych renderowanych przez Blade:

```blade
<script>
    const headers = {'X-sCommerce-Locale': @json(evo()->getLocale())};
</script>
```

Bez sLang nagłówek jest ignorowany.

## Przesyłanie CSV

Import CSV wymaga sTask 2.3.3 lub nowszego. Nowe CSV trafiają do `storage/uploads`.
`storage/stask/uploads` jest deprecated dla nowych plików, ale nadal obsługuje
jawnie zarejestrowane stare pliki. Inne workery migrują niezależnie.
Przekaż `upload_id` z odpowiedzi przesyłania do akcji `import`. ID należy do
zalogowanego menedżera, workera i jednego zadania. Ścieżka lub `filename`
nie autoryzują importu. Uruchamianie i przesyłanie wymagają sesji manager oraz prawa
`stask`. Niezarejestrowane stare pliki prześlij ponownie albo zarejestruj zaufanym
kodem serwera przez `TaskUploadStorage::register()`.

```php
$task = $worker->createTask('import', ['upload_id' => $uploadResponse['upload_id']]);
```

Rejestracja wygasa po siedmiu dniach. Dozwolone są zwykłe pliki CSV w dwóch
katalogach. Dowiązania i zmieniona zawartość są odrzucane. Worker czyta zweryfikowany
otwarty strumień. Zaktualizuj oba pakiety razem.

sTask przyjmuje pliki do 100 MiB. Przed importem do sCommerce podziel pliki
większe niż 50 MiB lub zawierające ponad 1 000 000 rekordów danych. Podziały
wiersza w cudzysłowach należą do tego samego rekordu. Opcje są sprawdzane
przed dodaniem zadania do kolejki i przy jego uruchomieniu.

Zaktualizuj razem sTask i sCommerce. Powtórz nagłówek w każdym pliku. Nagłówek nie wlicza się do limitu rekordów.

- Obie akcje przyjmują jeden drukowalny znak ASCII lub tabulator jako `delimiter`
  (domyślnie `;`), jeden widoczny znak ASCII jako `enclosure` (domyślnie `"`)
  oraz ukośnik odwrotny (domyślnie) lub pusty ciąg jako `escape`. Znaki muszą się różnić.
- Dla `import` podaj `upload_id`. `batch_size` to liczba całkowita od 1 do 1000
  (domyślnie 100). Pozostaw `use_temp_table` wyłączone.
- Dla `export` opcja `add_bom` jest domyślnie włączona. Opcje logiczne przyjmują
  `true`, `false`, `1`, `0` lub ich odpowiedniki tekstowe.

## Nadpisywanie ustawień w projekcie

Punkty końcowe dla poszczególnych projektów mogą być nadal rejestrowane przez `core/custom/composer.json` w pozycji `extra.sapi.route_providers`. Odkrycie sApi daje niestandardowe deskryptory pierwszeństwo nad deskryptorami dostawców dla tego samego klucza `{version}/{endpoint}`.

## Ponowna płatność za zapisane zamówienie

`POST /scommerce/pay-order/{method?}` wymaga tokena CSRF sesji i niejawnego klucza zamówienia `order`. Liczbowy ID nie wystarczy. Przy `user_id > 0` właściciel musi być zalogowany w sklepie. Gość potwierdza dostęp kluczem. Dla zamówienia nieznanego, usuniętego, niejednoznacznego lub cudzego serwer zwraca `404` przed wywołaniem metody płatności.

Obowiązuje instancja z `payment_info.method`. Inna metoda lub instancja w URL albo w `payment_method` powoduje odpowiedź `409`. Serwer przygotowuje `order`, `payment`, `payment_method` i `checkout_context` z zapisanych danych. Klient nie może nadpisać pól `cost`, `products`, `currency`, `payment_info`, `payment_request`, właściciela, danych kontaktowych ani trybu testowego. Dowolne pola żądania nie trafiają do `processPayment()`.

Płatności otrzymane, zwrócone, sporne lub oczekujące na weryfikację nie uruchamiają ponownego pobrania. Wpłata lub rezerwacja wyklucza ponowną płatność pełnej kwoty. Tylko metody z `InstallmentPaymentMethodInterface` mogą pobrać saldo lub wymagalną ratę. Starsze płatności częściowe i autoryzacje o nieznanej kwocie trzeba uzgodnić. Brak należności daje `409`, a nieobsługiwany harmonogram `422`. Serwer zachowuje kody błędów, w tym `503`, i pomija w odpowiedzi wewnętrzne powiązania oraz adresy URL.

Bramka blokuje wiersz, ponownie sprawdza zamówienie i wykorzystuje istniejącą próbę. Przed wywołaniem operatora zapisz trwałą rezerwację lub skorzystaj z udokumentowanej idempotencji operatora. `payOrder()` nie obejmuje wywołania banku transakcją, która mogłaby wycofać rezerwację. Wyniki offline `true` i `false` są zamieniane na tablice wyników.
