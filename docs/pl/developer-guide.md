# Dynamiczne ceny

`sPriceResolver` jest jednym źródłem pól `price`, `oldPrice`, `priceAsFloat` i `oldPriceAsFloat` dla modelu produktu, witryny, koszyka i checkout.

Jeżeli sPricing jest dostępny, otrzymuje kontekst bieżącego użytkownika. Gdy pakiet nie jest zainstalowany albo nie zwraca ceny, sCommerce zachowuje historyczną regułę `price_special` / `price_regular`.

Dane strony i produktu w cache pozostają neutralne dla użytkownika. Resolver nakłada cenę bieżącego użytkownika w żądaniu, więc wspólny cache nie ujawnia ceny innego klienta.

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
