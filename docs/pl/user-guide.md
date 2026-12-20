# Zarządzanie zamówieniami

Otwórz **Zamówienia** i kliknij numer na liście. Ten sam numer widać na karcie. W sklepie z wieloma domenami etykieta domeny ma taki sam kolor jak kropka na liście.

![Szczegóły zamówienia z przedpłatą i kwotą pozostałą do zapłaty](./assets/order-details.png)

Na przykładzie zamówienia nr 2112 widać, ile klient już zapłacił i ile pozostało do zapłaty. Dostępne działania, dokumenty i linki do płatności zależą od uprawnień oraz usług podłączonych do sklepu.

## Edycja zamówienia

1. Kliknij kolorową etykietę statusu zamówienia i wybierz nowy status. Status płatności zmienisz osobno.
2. W danych klienta kliknij **Edytuj**. Aby znaleźć klienta, który już składał zamówienia, wpisz co najmniej trzy znaki imienia i nazwiska, numeru telefonu lub adresu e-mail. Jeśli przesyłkę odbierze inna osoba, podaj jej imię i nazwisko oraz numer telefonu.
3. Sprawdź przewoźnika, adres, numer przesyłki, koszt dostawy i płatnika. Koszt dostawy zwiększa sumę zamówienia tylko wtedy, gdy klient opłaca dostawę razem z zamówieniem. Jeśli płaci sprzedawca lub klient rozlicza się bezpośrednio z przewoźnikiem, koszt dostawy nie wchodzi do sumy.
4. Sprawdź stan magazynowy, zmień ilość, dodaj lub usuń pozycje. W sekcji **Dane dodatkowe** możesz podać na przykład piętro. Aby przygotować notatkę, wpisz tekst i kliknij **Dodaj**.
5. W każdym oknie kliknij **Zastosuj**. Sprawdź sumę i kliknij **Zapisz** u góry strony. Do tego czasu zmiany pozostają w formularzu. Zapisz zamówienie przed wydrukiem, rejestracją płatności lub wysyłki albo wprowadzeniem rzeczywistej ilości.

Historia zmian pokazuje czas i autora zmiany, poprzedni i nowy status, notatki oraz powody ręcznych korekt.

## Zmiana waluty zamówienia

1. W sekcji **Informacje o płatności** kliknij **Edytuj** i wybierz walutę zamówienia. Lista zawiera waluty włączone w sklepie i bieżącą walutę zamówienia. Jeśli opcja jest niedostępna, sprawdź [bezpośredni kurs wymiany](./developers/currencies.md).
2. Sprawdź sumę, wpłaconą kwotę i saldo. Przy kursie 1 UAH = 0,025 USD zamówienie na 3 350 UAH ma wartość 83,75 USD. Przedpłata 2 000 UAH pokrywa 50 USD, więc do zapłaty pozostaje 33,75 USD.
3. Kliknij **Zastosuj**, sprawdź ceny towarów i koszt dostawy, a następnie kliknij **Zapisz**. Jeśli w międzyczasie zmienił się kurs lub waluta, odśwież stronę i ponownie sprawdź kwoty.

W rejestrze płatności przedpłata pozostaje w UAH. Historia zamówienia pokazuje zastosowany kurs. Po zmianie waluty sCommerce usuwa z zamówienia poprzedni link do płatności. Przed wysłaniem linku do klienta uzyskaj nowy od operatora płatności.

Podaj osobny powód każdej ręcznej zmiany sumy lub statusu płatności. Sama zmiana statusu nie rejestruje wpłaty. Jeśli metoda płatności obsługuje ręczną rejestrację, użyj opcji **Zarejestruj płatność**, aby wprowadzić otrzymaną kwotę.

## Powtórzenie zamówienia

1. Kliknij **Powtórz** w szczegółach lub wybierz **Powtórz zamówienie** z menu `•••` na liście. Sprawdź numer zamówienia źródłowego i kliknij **Otwórz wersję roboczą**.
2. Sprawdź dane kontaktowe, towary, ilości, metodę płatności i adres dostawy. Wersja robocza zachowuje pierwotną walutę i ceny, nawet jeśli ceny w katalogu już się zmieniły. Możesz dodać lub usunąć towary. Koszty dostawy, numery przesyłek, płatności, linki do płatności, poprzednie notatki i historia pozostają przy zamówieniu źródłowym.
3. Dopiero po kliknięciu **Zapisz** kopia otrzyma własny numer, status „Nowe” i początkowy status płatności. Anulowanie lub zamknięcie wersji roboczej nie tworzy zamówienia. Ponowne wysłanie tego samego formularza zwraca istniejącą kopię.

W historii oryginału kliknij numer obok wpisu **Utworzono kopię**, aby otworzyć nowe zamówienie. W historii kopii numer przy **Kopia zamówienia** prowadzi do oryginału.

## Ceny w sklepie

Bez sPricing moduł sCommerce wyświetla standardową cenę bazową lub promocyjną produktu. Po zainstalowaniu sPricing cena może zależeć od indywidualnego typu ceny przypisanego klientowi lub od rabatu naliczonego za dotychczasowe zakupy.

Ta sama zasada obowiązuje w katalogu, na stronie produktu, w koszyku i podczas składania zamówienia. Gość widzi cenę promocyjną, jeśli promocja jest aktywna. Cena indywidualna przysługuje tylko użytkownikowi, któremu ją przypisano.
