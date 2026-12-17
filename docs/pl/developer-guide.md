# Dynamiczne ceny

`sPriceResolver` jest jednym źródłem pól `price`, `oldPrice`, `priceAsFloat` i `oldPriceAsFloat` dla modelu produktu, witryny, koszyka i checkout.

Jeżeli sPricing jest dostępny, otrzymuje kontekst bieżącego użytkownika. Gdy pakiet nie jest zainstalowany albo nie zwraca ceny, sCommerce zachowuje historyczną regułę `price_special` / `price_regular`.

Dane strony i produktu w cache pozostają neutralne dla użytkownika. Resolver nakłada cenę bieżącego użytkownika w żądaniu, więc wspólny cache nie ujawnia ceny innego klienta.

## Moduł panelu administracyjnego

`sCommerce::moduleUrl()` zwraca ścieżkę bez tokenu CSRF. Serwer musi kierować żądania z `<manager>/modules/<id>` do `<manager>/index.php`. Wbudowane widoki używają GET. Zmiany i strony rozszerzeń wymagają POST z polem `_token` w treści albo nagłówkiem `X-CSRF-TOKEN`. Do kart rozszerzeń użyj `sCommerce::tabRender()`.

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

- Obie akcje przyjmują jeden drukowalny znak ASCII lub tabulator jako `delimiter`
  (domyślnie `;`), jeden widoczny znak ASCII jako `enclosure` (domyślnie `"`)
  oraz ukośnik odwrotny (domyślnie) lub pusty ciąg jako `escape`. Znaki muszą się różnić.
- Dla `import` podaj `upload_id`. `batch_size` to liczba całkowita od 1 do 1000
  (domyślnie 100). Pozostaw `use_temp_table` wyłączone.
- Dla `export` opcja `add_bom` jest domyślnie włączona. Opcje logiczne przyjmują
  `true`, `false`, `1`, `0` lub ich odpowiedniki tekstowe.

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

## Ponowna płatność za zapisane zamówienie

`POST /scommerce/pay-order/{method?}` wymaga tokenu CSRF i pola `order` z nieprzejrzystym
identyfikatorem zamówienia zamiast liczbowego ID. Zamówienie konta wymaga sesji web
właściciela; dla gościa uprawnieniem jest tajny identyfikator. Nieznane lub cudze
zamówienie zwraca `404` przed wywołaniem płatności. Metoda musi dokładnie odpowiadać
`payment_info.method`, łącznie ze skonfigurowaną instancją.

Bramka otrzymuje zapisane kwoty, produkty, walutę, dane klienta i kontekst test/live.
Pola klienta nie zastępują tych danych. Płatność otrzymana, zwrócona, sporna lub
oczekująca weryfikacji nie rozpoczyna nowego pobrania. Płatności częściowe wymagają
`InstallmentPaymentMethodInterface` i salda obliczonego z ledger. Nieznana stara
kwota częściowa wymaga uzgodnienia. Kody odmowy `404`/`409`/`422` i błędy bramki
`503` pozostają w statusie HTTP; odpowiedzi błędów nie ujawniają wewnętrznych linków.
Bramka odpowiada za blokady, ponowną weryfikację i trwałą rezerwację przed
utworzeniem płatności albo udokumentowaną idempotencję operatora.

## Wyświetlanie płatności na stronie potwierdzenia

`payButton()` ponownie wczytuje zapisane dane. ID, klucze i tablice są tylko
wskazówkami wyszukiwania. Zamówienie konta wymaga właściciela web; sama sesja
managera nie wystarcza. Gość potrzebuje rzeczywistego klucza `order` w żądaniu
lub potwierdzenia swojej sesji checkout. Tablica wczytana przez kontroler nie
nadaje dostępu. Checkout i szybkie zamówienie zapisują do 20 ostatnich skrótów
kluczy; renderer tylko je odczytuje. Jawnie błędny klucz jest odrzucany także
przy istniejącym potwierdzeniu sesji.

Płatności otrzymane, zwrócone lub sporne nie pokazują akcji płatności. Kwota i waluta
pochodzą z zamówienia lub ledger. Wyświetlanie nie wywołuje API płatności, callbacku,
przekierowania ani zapisu finansowego. Bramki używają `PaymentView::order()`
i `PaymentView::data()`. Kontrolery osobno autoryzują dane przed ich pokazaniem;
linków płatności i fragmentów CSRF nie wolno współdzielić w cache między gośćmi.


## Uprawnienia do działań managera

| Uprawnienie | Działania |
| --- | --- |
| `scommerce_orders_edit` | Zamówienia, statusy, powtórzenia, przesyłki i rzeczywiste ilości |
| `scommerce_catalog_edit` | Produkty, atrybuty, treść, sortowanie, duplikowanie i usuwanie w katalogu |
| `scommerce_reviews_edit` | Edycja i usuwanie opinii |
| `scommerce_payments_manage` | Ustawienia płatności, dane dostępowe, testy połączenia i rejestracja metod |
| `scommerce_deliveries_manage` | Ustawienia dostawy, ceny i rejestracja metod |
| `scommerce_currencies_manage` | Kursy walut |

Uruchom migracje pakietu przez `php artisan migrate` w core CMS. Sześć nowych uprawnień otrzymuje automatycznie tylko rola administratora 1. Pozostałym rolom przypisz potrzebne uprawnienia jawnie, a następnie zaloguj się ponownie do managera, aby odświeżyć sesję.

Każde działanie wymaga potwierdzonej sesji managera i `exec_module`. Istniejące zamówienia, katalog i opinie pozostają czytelne; przyciski zmian odpowiadają uprawnieniom. Widoki konfiguracji wymagają odpowiedniego prawa zarządzania. Usuwanie zamówień i ustawienia globalne nadal wymagają `settings`. Operacje finansowe zachowują uprawnienia capture/refund/cancel/record. Ręczna zmiana statusu płatności wymaga record oraz refund/capture dla stanów zwrotu/autoryzacji i cancel przy resetowaniu lub odrzuceniu płatności; sprawdzany jest stary i nowy stan.

Zmiany wymagają rzeczywistego POST z tokenem CSRF w treści lub nagłówku `X-CSRF-TOKEN`; token tylko w URL nie wystarcza. Dostosuj własne odnośniki usuwania/duplikowania i formularze. Testy połączenia także używają POST. Odczyt list płatności i dostaw nie rejestruje już metod: użyj **Zarejestruj dostępne metody**.

Domyślna polityka galerii wymaga dodatkowo `scommerce_catalog_edit` do zmian i zachowuje prawa CMS do plików. Własne polityki i zewnętrzne handlery muszą wykonywać własne kontrole. CMS ModuleAccess nadal obowiązuje. Zmiana checkoutu pakietu nie uruchamia migracji witryny automatycznie.


## Zapisywanie opinii w managerze

`ReviewActionController` sprawdza POST, CSRF i `scommerce_reviews_edit`, a następnie przekazuje treść żądania do `ReviewWriter`. Dozwolone pola: `product`, `parent`, `rating`, `published`, `name`, `title`, `message`, `pros`, `cons`, `image`. Nieznane klucze i nowe kolumny bazy nie stają się automatycznie zapisywalne. Pola `user`, `lang`, `created_at`, `updated_at` i `id` z payloadu są ignorowane; zweryfikowane `i` wybiera opinię. Brak dodatniego ID zwraca 404.

Ocena jest liczbą całkowitą 1–5, a widoczność 0/1. Nazwa, tytuł, zalety i wady to tekst UTF-8 do 255 znaków; treść opinii zachowuje limit MEDIUMTEXT. `product=0` pozwala na opinię ogólną; dodatnie ID muszą istnieć. `parent=0` oznacza samodzielną opinię. Przodkowie muszą dotyczyć tego samego produktu i języka, bez cykli i z limitem 100 poziomów. Opinii z odpowiedziami nie można usunąć ani przenieść bez wcześniejszej zmiany powiązań odpowiedzi.

Nowe opinie otrzymują `user=0`, czas serwera i język `base`; odpowiedzi dziedziczą język zweryfikowanego rodzica. Istniejący autor, język i data utworzenia pozostają zachowane. Data w formularzu jest tylko do odczytu. Zdjęcie można zachować lub usunąć jego referencję; nowe dowolne ścieżki/URL są odrzucane. Plik nie jest usuwany.

Walidacja poprzedza zapis. Opinia i jej wkład w głosy są zapisywane lub wycofywane razem w transakcji z blokadami wierszy. Edycja tekstu i ponowny zapis nie dodają głosów. Cache jest unieważniany po commit w standardowym bootstrapie CMS. Nowa migracja ani zależność Composer nie jest potrzebna; własne formularze muszą przestrzegać tego samego kontraktu pól.

## Wyszukiwanie produktów i trafność

`sProduct::search()` przekazuje frazy i słowa przez bindings w `points` i WHERE. Pola są stałe: SKU, tytuł, długi tytuł, wstęp i treść wybranego tłumaczenia. Gramatyka zapytań chroni identyfikatory, także dla prefiksów tabel z łącznikiem. Wprowadzone wartości nie stają się składnią SQL.

Pełna znormalizowana fraza daje 10 punktów na pole, a każde dopasowane słowo dodatkowy 1 punkt na pole. `focused` wymaga frazy w jednym polu; `all_words` wszystkich słów, także w różnych polach; `blurred` i nieznane tryby dowolnego słowa. Powtórzenia zachowują swoją wagę. Paginacja następuje po ustaleniu trafności.

`%` i `_` zachowują znaczenie znaków wieloznacznych LIKE. Brak `search` nie dodaje punktacji. Obecna pusta wartość lub sam markup dodaje punktację pustej frazy bez filtra słów. Niepuste krótkie słowa nadal działają. Porównywanie wielkości liter i akcentów zależy od kolacji bazy.

Manager i sklep korzystają z tego samego scope z własnymi zasadami widoczności i dodatkowym sortowaniem. Kontroler projektu może mieć inne progi długości i warunki AJAX. Test: `tests/standalone/scommerce-product-search.php`; uruchamianie i ograniczenia: `tests/standalone/README.product-search.md`.

## Wyszukiwanie atrybutów

`sAttribute::lang($locale)->search()` przeszukuje `pagetitle`, `longtitle`, `introtext` i `content` wybranego tłumaczenia z fallback na base. Gramatyka zapytań chroni skorelowane nazwy kolumn, także przy prefiksach tabel z łącznikiem; język i wzorce pozostają wartościami bindings.

Po dotychczasowej normalizacji markup i interpunkcji pozostają tylko słowa dłuższe niż dwa znaki Unicode. Dowolne słowo może pasować do dowolnego pola; każde daje jeden punkt za pole ze zgodnością, również przy powtórzeniach. Nie ma premii za pełną frazę ani trybów wyszukiwania produktów. `%` i `_` zachowują znaczenie wildcard LIKE wewnątrz pozostawionych słów; aliasy są wyłączone. Brak search nie dodaje punktacji; obecna wartość bez pozostawionych słów dodaje zero punktów bez filtrowania.

Manager zachowuje dodatkowe sortowanie, paginację i widoczność nieopublikowanych atrybutów; jawne `active()` je wyklucza. Osobne testy modelu, tłumaczeń i managera oraz ich ograniczenia: `tests/standalone/README.attribute-search.md`.

## Język w zapytaniach CSV

CSV przekazuje język przez bindings w WHERE i sortowaniu CASE. Istniejące źródła aliasów preferują `en` przed językiem konfiguracji; odczyt SEO preferuje `base` przed językiem domyślnym. Importowane SEO języka domyślnego jest przypisywane do base i może ponownie użyć starszego wiersza tego języka. Jawne języki docelowe pozostają wartościami bindings. Filtry zasobu, typu i domeny pozostają zachowane.

Dotychczasowa normalizacja konfiguracji i parsery indeksowanych nagłówków zachowują działanie; bindings nie walidują kodu języka. Globalne ustawienia należą do CMS/sLang; import CSV nie zapisuje `s_lang_default`. Osobne fixtures konfiguracji, nagłówków i SQL, PHP 8.4/8.5/8.6 oraz ograniczenia: `tests/standalone/README.csv-languages.md`.

## Powtarzane żądania checkout

W okresie przejściowym `process-order` i `quick-order` przyjmują opcjonalny nagłówek `Idempotency-Key` albo pole form/JSON `idempotency_key`. Przed włączeniem kluczy uruchom migrację checkout submissions. Jeden losowy klucz oznacza jeden zakup: ponowienia używają tego samego, nowy zakup nowego klucza. Bez klucza pozostaje dotychczasowe działanie bez trwałej ochrony przed duplikatami. `callApi` przyjmuje klucz jako piąty argument; `createCheckoutKey()` generuje UUID.

Żądanie rezerwuje unikalny wpis sesji/użytkownika/witryny w bazie i wiąże zamówienie w transakcji jego zapisu. Powtórzenia zwracają zachowany wynik i aktualną projekcję zamówienia dla klienta, bez kolejnego wywołania bramki i powiadomień. Próby otwarte lub niejednoznaczne wymagają uzgodnienia i nigdy nie są automatycznie wznawiane. Błąd operatora zwraca ten sam błąd i zamówienie. CSRF pozostaje wymagany; wiadomości i zdarzenia pozostają best effort. Klucz wskazuje pierwotną próbę również po zmianie danych sesji.

Wdrożenie, cykl kluczy, statusy HTTP oraz ograniczenia testów PHP 8.4/8.5/8.6 i równoległych procesów: `tests/standalone/README.checkout-submissions.md`.

## Dane dostawy

Częściowe zmiany adresu korzystają z reguł bieżącej metody także bez ponownego podania jej nazwy. Zmiana metody usuwa poprzedni adres i cenę. Zapisywane są tylko jawnie walidowane pola skalarne/null; kontener array nie dopuszcza nieznanych pól podrzędnych. Obsługiwane są ograniczone wildcardy i jawne starsze pola adresu u korzenia, ale nie nieaktywne metody ani globalne wildcardy delivery. Cena, tracking, identyfikatory przesyłek, status i stan operatora pozostają serwerowe.

Przed zapisem checkout waliduje dostawę po odświeżeniu koszyka z danych serwera i ponownie oblicza koszt. Pickup przyjmuje starszy tekst adresu lub indeks skonfigurowanego punktu z widżetu. Manager escapuje etykiety i wartości oraz wyświetla starsze zagnieżdżone dane jako tekst. Migracja nie jest potrzebna. Format adresu i logika ceny danej metody pozostają odpowiedzialnością operatora.

Fixtures, PHP 8.4/8.5/8.6, zgodność i ograniczenia: `tests/standalone/README.delivery-input.md`.

## Lokalne pliki językowe

Rejestracja modułu używa osobistego języka menedżera z sesji lub, gdy go brakuje, języka globalnego z wygenerowanej pamięci podręcznej. `LanguageFile` akceptuje pojedynczy identyfikator lokalizacji i czytelny plik, którego ścieżka kanoniczna pozostaje w katalogu językowym; nieprawidłowe lub brakujące lokalizacje używają `en`. Pamięć podręczna jest odczytywana jako tekst. Google Merchant Feed tak samo sprawdza pliki nazw krajów. Przestrzenie tłumaczeń CMS i nadpisania projektu pozostają zachowane. Testy regresji i ich ograniczenia: `tests/standalone/README.language-files.md`.

## Diagnostyka Payments w menedżerze

Błędy wykrywania lub wyświetlania metod płatności pomijają danego kandydata lub wiersz i pozwalają przetworzyć pozostałe metody. Ostrzeżenia w istniejącym kanale `scommerce` zawierają tylko etap, skonfigurowaną nazwę klasy i typ wyjątku, bez treści, obiektu/stosu wyjątku, danych dostępowych, ustawień i danych żądania. Awaria dziennika nie zatrzymuje pozostałych metod. Zapisane konfiguracje i zapytanie paginacji pozostają zachowane; wykrywanie nadal przegląda classmap Composer. Testy i ograniczenia: `tests/standalone/README.payment-manager-diagnostics.md`.

## Automatyczne wykrywanie metod

Wykrywanie płatności i dostaw odczytuje deklaracje PHP z istniejącej zoptymalizowanej classmap Composer bez wykonywania niepowiązanych plików. Importy przestrzeni nazw, aliasy oraz pośrednie dziedziczenie klas/interfejsów wyznaczają kandydatów; Reflection potwierdza następnie interfejs i odrzuca klasy abstrakcyjne. Metody zewnętrzne nadal są wykrywane automatycznie, bez nowego rejestru. Zapisane konfiguracje i identyfikatory instancji pozostają zachowane; niedostępny SDK dostawy nie przerywa pozostałych wierszy listy. Aliasy/deklaracje tworzone wyłącznie podczas wykonania wymagają już załadowanej klasy, ponieważ ich dziedziczenia nie można bezpiecznie ustalić statycznie. Wymagany jest PHP tokenizer. Testy i ograniczenia: `tests/standalone/README.method-discovery.md`.

## Komunikaty o złożeniu zamówienia

Standardowe i szybkie zamówienie zwracają tłumaczenie istniejącego klucza `sCommerce::order.success` z `lang/<locale>/order.php` we wszystkich sześciu językach pakietu. Bieżące/skonfigurowane tłumaczenia zapasowe oraz nadpisania namespace/JSON projektu mają pierwszeństwo; gdy brak poprawnego tekstu, używany jest angielski, również bez języka zapasowego CMS. Ustawienia globalne pozostają bez zmian, a komunikat nie potwierdza płatności. Surowy klucz w starej poprawnej odpowiedzi odtworzonej jest tłumaczony bez zmiany zapisanego wyniku i ponawiania działań; zapisane komunikaty tekstowe i odpowiedzi błędów są zachowane. Migracja nie jest potrzebna. Testy i ograniczenia: `tests/standalone/README.order-messages.md`.

## Filtrowanie zamówień według instancji płatności

Opcje, wybór i SQL używają pełnego `key` z `getIdentifier()` (nazwa wraz z identyfikatorem dla BasePaymentMethod), rozdzielając instancje o tej samej nazwie. Ustawienia dostawcy nie mogą nadpisać `key` w `getPayments()` ani `getPayment()`. Nowe URL używają `payment_method[]=card_A&payment_method[]=card_B`, zachowując wartości; starsze klucze skalarne i adresy CSV metod wbudowanych, np. `payment_method=cash,bank_invoice`, nadal działają. Nazwa bazowa nie wybiera dowolnych instancji. Zmiana/reset menu zachowuje inne filtry i resetuje paginację. Format zapisanych kluczy pozostaje bez zmian; migracja nie jest potrzebna. Testy i ograniczenia: `tests/standalone/README.order-payment-filter.md`.


## Miniatury produktów w panelu

Oba warianty Top products na pulpicie oraz lista produktów używają `ManagerProductImage::url()`. Lokalne okładki i zdalne obrazy rastrowe zachowują skalowanie oraz obrazy zastępcze sGallery. Adresy SVG HTTP(S) pozostają zewnętrznymi źródłami img wraz z parametrami zapytania. Usuwa to błędne dodawanie adresu witryny przed URL, odtworzone w sGallery 1.5.2. Blade koduje atrybut URL. Migracja nie jest potrzebna. Testy katalogu głównego i podkatalogu, rzeczywistego przetwarzania sGallery/GD oraz PHP 8.4/8.5/8.6 i ich ograniczenia: `tests/standalone/README.manager-product-images.md`.


## Oznaczenia wersji API

Ostatni tag wydania sprawdzony 10 grudnia 2026 roku to **1.4.2** (`242cf995`). **Wersja 1.5.0 jest planowana i nie została wydana**. Pozostawione oznaczenia `@since 1.5.0` dotyczą deklaracji API nieobecnych we wszystkich 38 sprawdzonych tagach. Opisy zachowania 1.5.0 dotyczą wersji rozwojowej.

`@since` wskazuje pierwsze wydanie zawierające deklarację API, a nie ostatnią zmianę implementacji. Typowane zdarzenia zamówień i płatności oraz interfejsy webhook pojawiły się w **1.3.15**; stany magazynowe, przesyłki, ilości mierzone, kontekst checkout i podział pozycji koszyka w **1.4.0**; opcjonalny adapter polityki galerii w **1.4.2**. Późniejsze poprawki nie zmieniają wersji wprowadzenia API.

Zespół planuje usunięcie po trzech wersjach minor od ogłoszenia wycofywania. `@todo [remove@1.5] Remove in sCommerce v1.5` jest uzgodnionym terminem usunięcia. Jawne wersje `@deprecated` i terminy usunięcia pozostają zachowane. Pierwsze wystąpienie komentarza w Git nie określa uzgodnionej daty ogłoszenia.

Przesyłanie CSV wymaga **sTask 2.3.3 lub nowszego** z `TaskUploadStorage` i potwierdzeniami przesłania po stronie serwera; 2.3.2 nie zawiera tej usługi. Composer wymaga `^2.3.3`. Używane API plików i buildera są dostępne w **sGallery 1.5.0**; opcjonalna polityka jest rejestrowana tylko wtedy, gdy istnieje usługa dostępu. Dowody dla deklaracji wraz z tagami i commitami, poprawione wersje oraz planowane oznaczenia znajdują się w [version-history.json](../version-history.json).
