# Bestellungen verwalten

Öffnen Sie **Bestellungen** und klicken Sie in der Liste auf eine Bestellnummer. Die Nummer erscheint auch im Tab. Bei mehreren Domains hat die Domain-Markierung dieselbe Farbe wie der Punkt in der Bestellliste.

![Bestelldetails mit Anzahlung und Restbetrag](./assets/order-details.png)

An der Bestellung Nr. 2112 sehen Sie, wie viel der Kunde bereits gezahlt hat und welcher Betrag noch offen ist. Die verfügbaren Aktionen, Dokumente und Zahlungslinks hängen von Ihren Berechtigungen und den angebundenen Diensten ab.

## Bestellung bearbeiten

1. Klicken Sie auf den farbigen Bestellstatus und wählen Sie den neuen Status aus. Den Zahlungsstatus ändern Sie separat.
2. Wählen Sie in den Kundendaten **Bearbeiten**. Um Kunden mit früheren Bestellungen zu finden, geben Sie mindestens drei Zeichen des Namens, der Telefonnummer oder der E-Mail-Adresse ein. Wenn eine andere Person die Sendung annimmt, geben Sie deren Namen und Telefonnummer an.
3. Prüfen Sie Versanddienst, Adresse, Sendungsnummer, Versandkosten und Kostenträger. Versandkosten erhöhen den Gesamtbetrag nur, wenn der Kunde sie mit der Bestellung bezahlt. Trägt der Verkäufer die Kosten oder zahlt der Kunde direkt an den Versanddienst, bleiben sie außerhalb der Bestellsumme.
4. Prüfen Sie den Bestand, ändern Sie die Mengen und fügen Sie Artikel hinzu oder entfernen Sie sie. Unter **Weitere Angaben** können Sie etwa das Stockwerk eintragen. Für eine Notiz geben Sie den Text ein und klicken auf **Hinzufügen**.
5. Klicken Sie in jedem Dialog auf **Übernehmen**. Prüfen Sie die Summe und klicken Sie oben auf **Speichern**. Bis dahin bleiben die Änderungen im Formular. Speichern Sie vor dem Drucken und bevor Sie Zahlungen, Sendungen oder tatsächliche Mengen erfassen.

Der Änderungsverlauf zeigt Zeitpunkt und Bearbeiter, alten und neuen Status, Notizen und die Gründe für manuelle Korrekturen.

## Bestellwährung ändern

1. Öffnen Sie unter **Zahlungsdaten** den Dialog **Bearbeiten** und wählen Sie die Bestellwährung. Die Liste enthält die im Shop aktivierten Währungen und die aktuelle Bestellwährung. Ist eine Option gesperrt, prüfen Sie den [direkten Wechselkurs](./developers/currencies.md).
2. Prüfen Sie Gesamtbetrag, bereits gezahlten Betrag und Restbetrag. Bei einem Kurs von 1 UAH = 0,025 USD entsprechen 3.350 UAH einem Gesamtbetrag von 83,75 USD. Nach einer Anzahlung von 2.000 UAH, also 50 USD, bleiben 33,75 USD offen.
3. Klicken Sie auf **Übernehmen**, prüfen Sie Artikelpreise und Versandkosten und klicken Sie auf **Speichern**. Falls sich Kurs oder Währung inzwischen geändert haben, laden Sie die Seite neu und prüfen Sie die Beträge erneut.

Die Anzahlung bleibt in UAH verbucht. Der verwendete Kurs steht im Änderungsverlauf. Beim Währungswechsel entfernt sCommerce den bisherigen Zahlungslink aus der Bestellung. Fordern Sie beim Zahlungsdienst einen neuen Link an, bevor Sie ihn an den Kunden senden.

Begründen Sie eine manuelle Änderung der Bestellsumme und des Zahlungsstatus jeweils separat. Eine Statusänderung allein verbucht keinen Geldeingang. Nutzen Sie **Zahlung erfassen**, wenn die Zahlungsart die manuelle Erfassung unterstützt.

## Bestellung wiederholen

1. Klicken Sie in den Bestelldetails auf **Wiederholen** oder öffnen Sie in der Liste das Menü `•••` und wählen Sie **Bestellung wiederholen**. Prüfen Sie die Nummer der ursprünglichen Bestellung und klicken Sie auf **Entwurf öffnen**.
2. Prüfen Sie Kontaktdaten, Artikel, Mengen, Zahlungsart und Lieferadresse. Der Entwurf übernimmt die ursprüngliche Währung und die Preise, auch wenn sich die Katalogpreise geändert haben. Sie können Artikel hinzufügen oder entfernen. Versandkosten, Sendungsnummern, Zahlungen, Zahlungslinks, frühere Notizen und der Verlauf bleiben bei der ursprünglichen Bestellung.
3. Erst mit **Speichern** erhält die Kopie eine eigene Nummer, den Status „Neu“ und den anfänglichen Zahlungsstatus. Abbrechen oder Schließen des Entwurfs legt keine Bestellung an. Erneutes Absenden desselben Formulars öffnet die bereits erstellte Kopie.

Klicken Sie im Verlauf der ursprünglichen Bestellung neben **Kopie erstellt** auf die Nummer, um die Kopie zu öffnen. In der Kopie führt die Nummer neben **Kopie der Bestellung** zurück zum Original.

## Shoppreise

Ohne sPricing zeigt sCommerce den regulären Basis- oder Aktionspreis des Produkts an. Mit sPricing kann der Preis von der persönlichen Preisart des Kunden oder einem kumulierten Rabatt abhängen.

Dieselbe Regel gilt im Katalog, auf der Produktseite, im Warenkorb und beim Checkout. Für Gäste gilt der Aktionspreis, sofern er aktiv ist. Einen persönlichen Preis sieht nur der Benutzer, dem er zugewiesen wurde.
