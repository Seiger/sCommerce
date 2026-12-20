# Dynamiczne ustalanie cen

`sPriceResolver` to wspólne źródło wartości `price`, `oldPrice`, `priceAsFloat` i `oldPriceAsFloat` w sCommerce. Korzystają z niego model produktu, katalog, koszyk i formularz zamówienia.

Jeśli klasa sPricing jest dostępna, mechanizm ustalania cen przekazuje jej kontekst bieżącego użytkownika. Gdy pakietu brakuje lub nie zwraca odpowiedniej ceny, sCommerce stosuje dotychczasową regułę `price_special` / `price_regular`. Pozwala to zachować zgodność z istniejącymi sklepami.

Strona lub model w pamięci podręcznej zawierają dane produktu niezależne od użytkownika. System stosuje cenę kontekstową w ramach bieżącego żądania, więc ze wspólnej pamięci podręcznej nie można otrzymać ceny innego użytkownika.

## Bezpieczne przywracanie kart panelu

`sCommerce::moduleUrl()` zwraca ścieżkę do modułu bez tokena CSRF. Do tworzenia pełnych adresów URL w wiadomościach e-mail używaj `\Seiger\sCommerce\Services\ManagerUrl::base(true)`. Serwer WWW musi przekazywać żądania kierowane na adres `<manager>/modules/<id>` do skryptu `<manager>/index.php`.

Po aktualizacji otwórz moduł z menu i zaktualizuj zakładki w przeglądarce zawierające `a=112`. Przy przywracaniu karty sCommerce usuwa z jej adresu `_token` dodany przez panel. Kartę rozszerzenia otwórz ręcznie, ponieważ panel nie ponawia automatycznie żądania POST.

Wbudowane widoki otwierają się przez GET. Wszystkie strony rozszerzeń i operacje zapisu wymagają żądania POST z polem `_token` w treści żądania lub nagłówkiem `X-CSRF-TOKEN`. Do wyświetlania własnych kart użyj `sCommerce::tabRender()`. W kodzie obsługującym żądanie sprawdź uprawnienia użytkownika. Po zapisaniu przekieruj go do wbudowanego widoku.

## Uprawnienia do operacji w panelu administracyjnym

| Uprawnienie | Działania |
| --- | --- |
| `scommerce_orders_edit` | Edycja zamówień i statusów, powtarzanie zamówień, obsługa przesyłek i rzeczywistych ilości |
| `scommerce_catalog_edit` | Produkty, atrybuty, treść, sortowanie, duplikowanie i usuwanie w katalogu |
| `scommerce_reviews_edit` | Edycja i usuwanie opinii |
| `scommerce_payments_manage` | Ustawienia płatności, dane dostępowe, testy połączenia i rejestracja metod |
| `scommerce_deliveries_manage` | Ustawienia dostawy, ceny i rejestracja metod |
| `scommerce_currencies_manage` | Kursy walut |

Po aktualizacji plików uruchom migracje pakietu (`php artisan migrate` w katalogu core CMS). Nowa migracja przyznaje te sześć uprawnień wyłącznie roli administratora o identyfikatorze 1. Pozostałym rolom przypisz potrzebne uprawnienia jawnie. Następnie wyloguj się i zaloguj ponownie do panelu, aby odświeżyć sesję. Sam dostęp do modułu nie daje automatycznie prawa zapisu.

Każda wbudowana operacja wymaga potwierdzonej sesji w panelu i `exec_module`. Użytkownicy modułu nadal mogą przeglądać zapisane zamówienia, katalog i opinie. Dostępność przycisków zapisu, tworzenia, duplikowania i usuwania zależy od uprawnienia do danej operacji. Karty konfiguracyjne i formularze danych dostępowych wymagają odpowiedniego uprawnienia administracyjnego. Usuwanie zamówień i ustawienia globalne nadal wymagają `settings`. Operacje finansowe korzystają z dotychczasowych uprawnień capture/refund/cancel/record. Ręczna zmiana statusu płatności w formularzu zamówienia wymaga `scommerce_payment_record`, a dodatkowo uprawnień refund lub capture w przypadku stanów związanych ze zwrotem lub autoryzacją oraz cancel przy resetowaniu lub odrzuceniu płatności. System sprawdza poprzedni i nowy stan, aby zapobiec skasowaniu chronionych danych płatności.

Zmiany wymagają rzeczywistego żądania POST z tokenem CSRF w treści lub nagłówku `X-CSRF-TOKEN`. Sam token w parametrach adresu URL nie wystarcza. Własne odnośniki do usuwania i duplikowania zastąp żądaniami POST, a we własnych formularzach dodaj token do treści żądania. Interfejs pakietu już zaktualizowano. Test połączenia z operatorem płatności również używa POST. Wyświetlenie listy płatności lub dostaw nie rejestruje już metod. Służy do tego przycisk **Zarejestruj dostępne metody**, który uruchamia osobną operację z kontrolą uprawnień.

Domyślna polityka galerii produktu wymaga dodatkowo `scommerce_catalog_edit` do zapisu i zachowuje dotychczasowe uprawnienia CMS do dokumentów i plików. Własne polityki galerii muszą samodzielnie sprawdzać dostęp. Dostęp do modułu nadal kontroluje CMS ModuleAccess. Zewnętrzne karty i procedury obsługi panelu muszą sprawdzać własne uprawnienia i tokeny CSRF. Zmiany w kopii roboczej pakietu nie uruchamiają migracji witryny ani nie aktualizują zainstalowanych kopii.

## Zapisywanie szczegółów i powiązania między zamówieniami

[Formularz zamówienia](./user-guide.md) wysyła `orderSave`. Ta operacja wymaga uprawnienia `scommerce_orders_edit`. We własnych formularzach przesyłaj tylko zatwierdzone zmiany w `details[delivery]`, `details[fields]` i `details[payment]`. Ostatnia grupa wymaga też `scommerce_payment_record`. Przesłanie niepustej tablicy `details` razem z polem `payment_status` na najwyższym poziomie powoduje odpowiedź 422.

Przy ręcznej korekcie przekaż w `details[payment]` kwotę `total` w walucie docelowej i powód `amount_reason`. Przy zmianie statusu przekaż `status` i `status_reason`. Każdy powód musi zawierać tekst. Ręczna zmiana statusu nie tworzy wpisu w [rejestrze płatności](./developers/payments/index.md).

Potwierdzenie otwiera wersję roboczą. Dopiero `orderRepeatSave` tworzy kopię. Jej pierwszy wpis historii zawiera identyfikator oryginału w polu `repeated_from`. Przy otwieraniu oryginału `OrderDetails::copyEvents()` znajduje na tej podstawie zapisane kopie, również wcześniejsze. Wyświetlenie tych linków nie wymaga zapisu w historii oryginału.

## Zapisywanie opinii w panelu

`ReviewActionController` sprawdza metodę POST, token CSRF i uprawnienie `scommerce_reviews_edit`, a następnie przekazuje treść żądania do `ReviewWriter`. Dozwolone pola to `product`, `parent`, `rating`, `published`, `name`, `title`, `message`, `pros`, `cons` i `image`. Nieznane klucze i nowe kolumny bazy danych nie stają się automatycznie dostępne do zapisu. System ignoruje `user`, `lang`, `created_at`, `updated_at` i `id` z żądania. Opinię wskazuje prawidłowa wartość `i`. Nieznany dodatni identyfikator powoduje odpowiedź 404 zamiast utworzenia nowego wpisu.

Ocena musi być liczbą całkowitą od 1 do 5, a widoczność przyjmuje 0 lub 1. Nazwa autora, tytuł, zalety i wady to ciągi znaków UTF-8 o długości do 255 znaków każdy. Treść opinii zachowuje limit MEDIUMTEXT. Wartość `product=0` pozostawia opinię bez produktu, a dodatni identyfikator musi wskazywać istniejący produkt. Wartość `parent=0` oznacza samodzielną opinię. Łańcuch opinii nadrzędnych musi być wolny od cykli, dotyczyć tego samego produktu i języka oraz zawierać najwyżej 100 przodków. Opinii z odpowiedziami nie można usunąć ani przenieść osobno. Najpierw zmień powiązania odpowiedzi.

Nowa opinia otrzymuje `user=0`, znaczniki czasu z serwera i język `base`. Nowa odpowiedź dziedziczy język zweryfikowanej opinii nadrzędnej. Przy edycji autor, język i data utworzenia pozostają bez zmian. Data w formularzu służy tylko do odczytu. Pole `image` możesz pozostawić bez zmian lub wyczyścić. System odrzuca dowolną nową ścieżkę lub adres URL. Wyczyszczenie pola usuwa odwołanie z opinii i pozostawia plik na dysku.

Walidacja poprzedza zapis. System zapisuje lub usuwa opinię i aktualizuje jej udział w liczbie głosów w jednej transakcji z blokadą produktów i opinii. Edycja tekstu i ponowny zapis nie dodają głosów. Błąd modelu, procedury obsługi zdarzenia lub zapisu zbiorczej oceny wycofuje obie zmiany. Przy standardowej inicjalizacji CMS widoczne dane w pamięci podręcznej są odświeżane po zatwierdzeniu transakcji. Nie ma nowej migracji ani zależności Composera. Własne formularze panelu muszą stosować tę samą listę pól.

## Wyszukiwanie produktów i ocena trafności

`sProduct::search()` przekazuje wyszukiwane frazy i słowa jako parametry zapytania zarówno dla `points`, jak i dla WHERE. Zakres wyszukiwania jest stały i obejmuje SKU, nazwę, długą nazwę, wstęp i treść wybranego tłumaczenia. Mechanizm budowania zapytań zabezpiecza identyfikatory kolumn zgodnie ze składnią bazy, także przy prefiksach tabel z łącznikiem. Wprowadzone wartości nie stają się częścią składni SQL.

Dopasowanie całej znormalizowanej frazy daje 10 punktów za każde pole. Każde znalezione słowo daje dodatkowo 1 punkt za pole. Tryb `focused` wymaga całej frazy w jednym polu. Tryb `all_words` wymaga wszystkich słów, które mogą wystąpić w różnych polach. Tryb `blurred` i nieznane wartości trybu dopuszczają dowolne słowo. Powtórzone słowa zachowują swoje punkty. Podział na strony następuje po ustaleniu rankingu.

`%` i `_` zachowują znaczenie symboli wieloznacznych w LIKE. Bez parametru `search` system nie dodaje punktacji. Wartość pusta lub pusta po usunięciu znaczników daje ocenę pustej frazy bez filtrowania według słów. Model obsługuje również krótkie niepuste słowa. Uwzględnianie wielkości liter i znaków diakrytycznych zależy od reguł porównywania tekstu w bazie danych.

Panel administracyjny i publiczne API korzystają z tego samego zakresu zapytania, zachowując własne reguły widoczności i dodatkowe sortowanie. Kontroler konkretnej witryny może stosować inny próg długości lub warunki AJAX. Osobny zestaw testów regresji znajduje się w `tests/standalone/scommerce-product-search.php`. Uruchamianie i zakres testów opisano w `tests/standalone/README.product-search.md`.

## Wyszukiwanie atrybutów

`sAttribute::lang($locale)->search()` przeszukuje `pagetitle`, `longtitle`, `introtext` i `content` wybranego tłumaczenia, w razie potrzeby korzystając z języka base. Mechanizm budowania zapytań zabezpiecza identyfikatory kolumn w podzapytaniu skorelowanym, także dla prefiksów tabel z łącznikiem. Język i wzorce wyszukiwania pozostają parametrami zapytania.

Po dotychczasowej normalizacji znaczników i interpunkcji pozostają tylko słowa dłuższe niż dwa znaki Unicode. Wystarczy dowolne słowo w dowolnym polu. Każde słowo, również powtórzone, daje punkt za każde pole z dopasowaniem. Nie ma premii za całą frazę ani trybów wyszukiwania produktów. W zachowanych słowach `%` i `_` nadal działają jako symbole wieloznaczne LIKE. Wyszukiwanie nie obejmuje aliasu. Bez parametru search system nie dodaje punktacji. Jeśli parametr podano, ale nie pozostało żadne słowo, system dodaje zero punktów bez filtrowania.

Panel zachowuje dodatkowe sortowanie, podział na strony i widoczność nieopublikowanych atrybutów. Jawne wywołanie `active()` je wyklucza. Testy modelu, tłumaczeń i panelu oraz ich zakres opisano w `tests/standalone/README.attribute-search.md`.

## Język w zapytaniach CSV

Przy obsłudze CSV system przekazuje język jako parametr w WHERE i sortowaniu CASE. Przy pobieraniu aliasu `en` zachowuje pierwszeństwo przed językiem konfiguracji. Przy odczycie SEO `base` ma pierwszeństwo przed językiem domyślnym. Import SEO dla języka domyślnego zapisuje dane jako base i może ponownie wykorzystać stary rekord języka domyślnego. Jawnie wskazany język docelowy SEO również pozostaje parametrem zapytania. Filtry zasobu, typu i domeny pozostają bez zmian.

Normalizacja konfiguracji i parsowanie nagłówków językowych CSV działają jak dotychczas. Parametryzacja zapytań nie sprawdza składni kodu języka. Globalnymi ustawieniami języka zarządza CMS lub sLang. Import CSV nie zapisuje `s_lang_default`. Dane testowe konfiguracji, nagłówków i SQL, uruchamianie na PHP 8.4/8.5/8.6 i zakres testów opisano w `tests/standalone/README.csv-languages.md`.

## Ponowne żądania złożenia zamówienia

W trybie przejściowym `process-order` i `quick-order` przyjmują opcjonalny nagłówek `Idempotency-Key` lub pole `idempotency_key` w formularzu albo JSON. Przed włączeniem kluczy uruchom migrację checkout submissions. Jeden losowy klucz oznacza jeden zakup. Przy ponowieniu użyj tego samego klucza, a przy nowym zakupie wygeneruj nowy. Wywołania bez klucza zachowują dawne działanie bez trwałej ochrony przed duplikatami. Funkcja `callApi` przyjmuje klucz jako piąty argument, a `createCheckoutKey()` generuje UUID.

Żądanie z kluczem rezerwuje w bazie unikatowy rekord dla sesji, użytkownika i witryny. System wiąże z nim zamówienie w transakcji zapisu. Ponowienie zwraca zapisany wynik i aktualny zestaw danych zamówienia bezpiecznych dla klienta, bez kolejnego wywołania bramki ani wysyłania powiadomień. Próby niezakończone i niejednoznaczne wymagają uzgodnienia i nie są automatycznie ponawiane. Po błędzie operatora ponowienie zwraca ten sam błąd i zamówienie. Ochrona CSRF nadal obowiązuje. Dostarczenie powiadomień i zdarzeń nie jest gwarantowane. Klucz dotyczy pierwotnej próby nawet po zmianie danych w sesji.

Wdrożenie, cykl życia kluczy, statusy HTTP oraz zakres testów na PHP 8.4/8.5/8.6 i w równoległych procesach opisano w `tests/standalone/README.checkout-submissions.md`.

## Dane dostawy

Częściowe zmiany adresu podlegają regułom bieżącej metody nawet bez ponownego podania jej nazwy. Zmiana metody usuwa poprzedni adres i cenę. System zachowuje wyłącznie jawnie zweryfikowane pola adresu z wartościami skalarnymi lub null. Reguła array nie dopuszcza nieznanych pól podrzędnych. Obsługiwane są symbole wieloznaczne w ograniczonym zakresie i jawnie opisane starsze pola adresu na najwyższym poziomie. System wyklucza nieaktywne gałęzie metod i wzorce obejmujące całą sekcję delivery. Niezależnie od dodatkowych reguł cenę, dane śledzenia, identyfikator przesyłki, status i stan operatora ustala wyłącznie serwer.

Przed utworzeniem zamówienia system sprawdza dostawę po aktualizacji koszyka na serwerze i ponownie oblicza jej koszt przed zapisem. Odbiór osobisty przyjmuje starszy tekst adresu lub indeks skonfigurowanego punktu z wbudowanego widżetu. Panel koduje znaki specjalne w nazwach i wartościach pól oraz wyświetla starsze dane zagnieżdżone jako tekst. Migracja nie jest potrzebna. Za format adresu i sposób obliczania ceny danej metody nadal odpowiada operator.

Dane testowe, uruchamianie na PHP 8.4/8.5/8.6, zasady zgodności i zakres testów opisano w `tests/standalone/README.delivery-input.md`.

## Lokalne pliki językowe

Przy rejestracji modułu system pobiera z sesji język wybrany przez pracownika w panelu. Jeśli go brakuje, odczytuje język globalny z wygenerowanej pamięci podręcznej. `LanguageFile` przyjmuje pojedynczy identyfikator języka i plik dostępny do odczytu, którego rzeczywista ścieżka mieści się w katalogu językowym. Przy błędnym lub brakującym identyfikatorze używa `en`. System odczytuje pamięć podręczną jako tekst. Google Merchant Feed tak samo sprawdza pliki nazw krajów. Przestrzenie nazw tłumaczeń CMS i własne tłumaczenia projektu pozostają zachowane. Testy regresji i ich zakres opisano w `tests/standalone/README.language-files.md`.

## Diagnostyka metod płatności w panelu

Jeśli podczas wyszukiwania lub wyświetlania metod płatności wystąpi błąd, system pomija danego kandydata lub wpis i przetwarza pozostałe metody. W istniejącym kanale `scommerce` zapisuje ostrzeżenie zawierające wyłącznie etap, nazwę skonfigurowanej klasy i typ wyjątku. Pomija tekst, obiekt i stos wywołań wyjątku, dane dostępowe, ustawienia i dane żądania. Niedostępny dziennik nie przerywa obsługi pozostałych metod. Zapisane konfiguracje i zapytanie obsługujące podział na strony pozostają bez zmian. Mechanizm wykrywania nadal przegląda mapę klas Composera. Testy i ich zakres opisano w `tests/standalone/README.payment-manager-diagnostics.md`.

## Automatyczne wykrywanie metod

Mechanizm wykrywania płatności i dostaw odczytuje deklaracje PHP z istniejącej zoptymalizowanej mapy klas Composera bez wykonywania niepowiązanych plików. Importy przestrzeni nazw, aliasy i pośrednie dziedziczenie klas oraz interfejsów pozwalają wyłonić kandydatów. Następnie Reflection potwierdza implementację interfejsu i odrzuca klasy abstrakcyjne. Metody zewnętrzne nadal są wykrywane automatycznie bez nowego rejestru. Zapisane konfiguracje i identyfikatory poszczególnych instancji pozostają bez zmian. Niedostępny SDK dostawy nie przerywa już obsługi pozostałych wpisów na liście. Aliasy i deklaracje tworzone dopiero w czasie wykonywania wymagają już wczytanej klasy, ponieważ ich dziedziczenia nie można bezpiecznie ustalić na podstawie kodu. Wymagane jest rozszerzenie tokenizer PHP. Testy i ich zakres opisano w `tests/standalone/README.method-discovery.md`.

## Komunikaty o złożeniu zamówienia

Zwykły i szybki formularz zamówienia zwracają tłumaczenie istniejącego klucza `sCommerce::order.success` z `lang/<locale>/order.php` we wszystkich sześciu językach pakietu. Pierwszeństwo mają tłumaczenia dla języka bieżącego i skonfigurowanego języka zapasowego oraz tłumaczenia projektu w przestrzeniach nazw i plikach JSON. Jeśli brakuje odpowiedniego tekstu, system używa angielskiego, nawet gdy CMS nie ma języka zapasowego. Globalne ustawienia tłumaczeń pozostają bez zmian. Komunikat nie potwierdza płatności. Jeśli wcześniejsza pomyślna odpowiedź zwrócona przy ponowieniu zawiera sam klucz, system tłumaczy go bez zmiany potwierdzenia i bez ponawiania operacji. Zapisane komunikaty tekstowe i odpowiedzi o błędach pozostają bez zmian. Migracja nie jest potrzebna. Testy i ich zakres opisano w `tests/standalone/README.order-messages.md`.

## Filtrowanie zamówień według konfiguracji płatności

Opcje filtra, wybór i zapytanie SQL używają pełnego klucza płatności `key` z `getIdentifier()` (name wraz z identifier dla BasePaymentMethod). Dzięki temu konfiguracje z tym samym name pozostają oddzielne. Ustawienia operatora nie mogą nadpisać `key` w `getPayments()` ani `getPayment()`. Nowe adresy URL przekazują `payment_method[]=card_A&payment_method[]=card_B`, aby zachować wartości bez ich rozdzielania. Starsze pojedyncze klucze i adresy z listą CSV dla wbudowanych metod, np. `payment_method=cash,bank_invoice`, nadal działają. Sama nazwa bazowa nie wybiera dowolnych konfiguracji. Zmiana lub wyczyszczenie wyboru w menu zachowuje inne filtry i wraca do pierwszej strony. Format zapisanych kluczy nie zmienia się. Migracja nie jest potrzebna. Testy i ich zakres opisano w `tests/standalone/README.order-payment-filter.md`.

## Miniatury produktów w panelu

Oba warianty sekcji „Najpopularniejsze produkty” na pulpicie oraz lista produktów korzystają z `ManagerProductImage::url()`. Lista używa domyślnych wymiarów sGallery (240×120). Pulpit żąda obrazów o wymiarach 128×112. Jeśli brakuje zdjęcia głównego, pojawia się obraz zastępczy.

W sGallery 1.8.1 bez `spatie/image` przeglądarka otrzymuje oryginalny obraz. Aby generować miniatury, włącz GD i EXIF oraz zainstaluj `spatie/image` w wersji 3.x w projekcie. W sGallery 1.9.0 do skalowania lokalnych plików PNG wystarczy GD. W wersji 1.9.0 przeglądarka pobiera zewnętrzne obrazy rastrowe bezpośrednio. W wersji 1.8.1 z `spatie/image` przetwarza je serwer.

W przypadku zewnętrznych plików SVG sCommerce zachowuje pełny adres URL HTTP(S) wraz z parametrami zapytania. Zapobiega to dodawaniu adresu witryny przed zewnętrznym adresem URL przez sGallery 1.5.2. Blade koduje znaki specjalne w wartości atrybutu `src`. Migracja nie jest potrzebna. Plik `tests/standalone/README.manager-product-images.md` opisuje testy w katalogu głównym i podkatalogu witryny na PHP 8.4, 8.5 i 8.6 oraz ich ograniczenia.

## Oznaczenia wersji API

Według stanu na 17 grudnia 2026 roku najnowsza wydana wersja to **1.4.2** (`242cf995`). **Wersja 1.5.0 jest w planach i jeszcze się nie ukazała**. Rejestr zawiera 112 deklaracji API z oznaczeniem `@since 1.5.0`. Żadna z nich nie występuje w żadnym z 38 sprawdzonych tagów wydań. Opisy działania wersji 1.5.0 dotyczą wersji rozwojowej.

`@since` wskazuje pierwsze wydanie zawierające deklarację API. Typowane zdarzenia zamówień i płatności oraz interfejsy webhooków pojawiły się w **1.3.15**. Obsługa stanów magazynowych, przesyłek, ilości mierzonych, kontekstu zamówienia i podziału pozycji koszyka pojawiła się w **1.4.0**, a adapter opcjonalnej polityki galerii w **1.4.2**. Późniejsze poprawki implementacji nie zmieniają wersji wprowadzenia API.

Zgodnie z ustaleniami zespołu kod usuwa się po trzech wydaniach podrzędnych (minor) od oznaczenia go jako przestarzałego. Komentarz `@todo [remove@1.5] Remove in sCommerce v1.5` określa uzgodniony termin usunięcia. Wersje `@deprecated` i terminy usunięcia pozostają bez zmian. Samo pojawienie się komentarza w historii Git nie określa uzgodnionej daty oznaczenia kodu jako przestarzałego.

Przesyłanie CSV wymaga **sTask w wersji 2.3.3 lub nowszej**. Ta wersja zawiera `TaskUploadStorage` i integrację serwerowych potwierdzeń przesłania pliku. W 2.3.2 tej usługi nie ma. Composer wymaga `^2.3.3`. Używane API plików i narzędzie do budowania galerii są dostępne w **sGallery 1.5.0**. Jeśli opcjonalna usługa dostępu jest niedostępna, system pomija rejestrację polityki. Plik [version-history.json](https://github.com/Seiger/sCommerce/blob/1.x/docs/version-history.json) zawiera tagi i commity potwierdzające historię każdej deklaracji, skorygowane wersje i pozostawione oznaczenia planowanej wersji.
