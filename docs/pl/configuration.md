# Konfiguracja

Podstawowy katalog sCommerce działa bez dodatkowej konfiguracji. Aby włączyć ceny dynamiczne, zainstaluj sPricing i utwórz odpowiednie aktywne typy cen. Bez sPricing wszystkie dotychczasowe pola i mechanizmy ustalania cen nadal działają.

## Stany magazynowe

Od wersji 1.4.0 sCommerce może zmniejszać stan magazynowy po złożeniu zamówienia. Opcje znajdziesz w ustawieniach produktów obok pola **Ilość**.

| Ustawienie | Wartości | Domyślnie |
|---|---|---|
| `product.inventory_commit` (**Zmniejszaj stan magazynowy przy zamówieniach**) | `none` nigdy, `order_created` przy składaniu zamówienia, `order_paid` po zmianie statusu płatności na *Opłacono* | `none` |
| `product.inventory_release_on_cancel` (**Zwracaj na stan przy anulowaniu**) | `1` przywróć odjęte ilości po anulowaniu lub usunięciu zamówienia, `0` pozostaw pomniejszony stan | `1` |

- System odejmuje wszystkie pozycje zamówienia jednocześnie i tylko raz. Jeśli zabraknie choć jednego produktu, stan pozostaje bez zmian i system ponawia próbę później. Stan nigdy nie spada poniżej zera.
- Pozycje bez ewidencji stanów (produkty wirtualne i usługi) oraz zamówienia zaufanych użytkowników testowych nie zmieniają stanu.
- Gdy pracownik zmieni, doda lub usunie pozycję po odjęciu towaru, system skoryguje stan. Przywracając stan, zwróci dokładnie te ilości, które są wówczas odjęte. Po cofnięciu anulowania ponownie je odejmie.
- `s_orders.inventory_committed_at` oznacza zamówienia, dla których pomniejszono stan. `meta.inventory` przechowuje odjęte ilości.
- System odejmuje towar po zapisaniu zamówienia, niezależnie od obsługi zdarzeń. Ukryte zadanie sTask **Uzgadnianie stanów** ponawia nieudane operacje odjęcia i przywrócenia towaru co 15 minut.
- Jeśli stany z ERP już uwzględniają otwarte zamówienia, pozostaw `none`, aby nie odjąć ich dwukrotnie. Podłączony dostawca stanów może też odejmować i przywracać towar bezpośrednio w ERP. Zobacz [Zdarzenia magazynowe](developers/events.md#zdarzenia-magazynowe).
- W ustawieniach pojawi się ostrzeżenie, jeśli odejmowanie jest aktywne przy wyłączonej obsłudze ilości produktów lub jeśli nie wykonano migracji.
