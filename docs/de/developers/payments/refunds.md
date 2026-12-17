# Rückerstattungen, konfigurierte Konten und externe Datensätze

> Die Version 1.5.0 ist geplant und nicht veröffentlicht. Siehe [API Freigaberichtlinie](../../developer-guide.md).

Seit 1.5.0 besitzt eine Ledger-Zahlung ihre konfigurierte Zahlungsinstanz unabhängig vom aktuellen `payment_info.method` des Auftrags. Jede Managerzeile verwendet die Capture/Refund/Cancel-Fähigkeiten dieser Instanz und das Teil-Capture-Flag.

## Ursprüngliche Zahlung zuordnen

Trusted Provider Code liefert beide Identitätsfelder aus dem tatsächlichen Methodenobjekt:

```php
$result = $flow->record($order, new LedgerEntry(
    'final', 'captured', 100.00, $order->currency,
    $providerNamespace, $providerPaymentId,
    methodKey: $method->getIdentifier(),
    methodId: $method->getId(),
));
```

`recordAuthorized()`, `recordFailed()`, `recordCaptured()` und `recordRefunded()` akzeptieren die benannten Parameter `methodKey` und `methodId`. Eine neue Zuordnung erfordert beide Werte aus derselben Konfiguration. Übernehmen Sie diese nie vom Client. Ein Eintrag `_ledger` in den Metadaten kann die Zuordnung weder setzen noch ändern.

Callbacks können beide Werte weglassen, um eine bestehende Zuordnung zu behalten. Erstattungen übernehmen sie von der Zahlung, auch nach dem Entfernen der Methode. Bei fehlenden, ersetzten oder mehrdeutigen Instanzen sind Buchungen weiterhin möglich, automatische Anbieteraktionen jedoch gesperrt. Ein neuer Datensatz mit demselben Schlüssel übernimmt keine alten Zahlungen. Legen Sie für ein anderes Händlerkonto eine eigene Zeile an. Verwenden Sie für Konto und Umgebung einen stabilen Namensraum mit höchstens 32 Zeichen und als `providerRef` die tatsächliche Transaktions-ID.

Bei alten Zahlungen ohne Zuordnung muss genau eine Anbieterzeile existieren. Inaktive Zeilen zählen mit. Die erste zulässige Aktion speichert die Zuordnung dauerhaft. Bei Mehrdeutigkeit muss die Integration den ursprünglichen Vorgang mit geprüften Werten erneut erfassen. Beträge und Verlauf bleiben erhalten. Anbieter mit eigenem Namensraum benötigen eine explizite Zuordnung. Gespeicherte Vorgänge behalten das ursprüngliche Konto auch bei späterem Methodenwechsel.

## Fähigkeiten und Berechtigungen

Jede Aktion im Manager erfordert `exec_module`. Prüfen Sie die Rechte für jede Funktion getrennt.

| Methode | Vorgang | Berechtigung |
| --- | --- | --- |
| Native Schnittstellen | Abbuchung, Erstattung oder Storno über die ursprüngliche Instanz | Jeweils `scommerce_payment_capture`, `scommerce_payment_refund`, `scommerce_payment_cancel` |
| `OfflineSettlementPaymentMethodInterface` | Zahlungseingang und Rückzahlung zur Bestellung. Das Limit gilt je Instanz | `scommerce_payment_record` |
| `DelegatedPaymentOperationsInterface` | Eigener dauerhafter Speicher ohne zweite Ausführung durch sCommerce. Für Erstattungen sind Reservierungen zu melden | Recht der jeweiligen Aktion |
| Fehlende, ungeeignete oder mehrdeutige Methode | Keine automatische Aktion. Externe Buchung nur bei bekanntem Limit | Beide Rechte der nächsten Zeile |
| Externe PHP-Buchung | Nur Buchung und Audit ohne Anbieteraufruf | `scommerce_payment_refund` **und** `scommerce_payment_external_refund` |

Die Migration `2026_12_10_000000_add_external_refund_permission.php` vergibt das neue Recht nur an Administratorrolle 1. Weisen Sie es anderen Rollen ausdrücklich zu. Die Integration muss eine autorisierte CMS-Sitzung bereitstellen. Die API übernimmt die Identität aus dieser Sitzung. Es gibt dafür weder eine Schaltfläche noch eine HTTP-Aktion.

Das Limit berücksichtigt den ursprünglichen Betrag, bestätigte und ausstehende Erstattungen, aktive Reservierungen und den Nettosaldo der Bestellung. Gutscheine und Karten behalten getrennte Konten und Limits. Zulässige Erstattungen bleiben nach Schließung möglich.

## Delegierte Datenspeicher

Implementieren Sie zusätzlich `PaymentRefundReservationInterface::reservedRefundMinor($payment, $exceptKey = null)`. Melden Sie nur dauerhafte lokale Reservierungen, die für die Zahlung **noch nicht gebucht** sind, in ganzzahligen Untereinheiten. Ausstehende oder erstattete Journalzeilen zählen bereits. Lesen Sie ausschließlich lokal ohne Schreibzugriffe. Ein fehlendes Interface, negative Beträge oder Fehler sperren neue Erstattungen und externe Buchungen, die diesen Saldo benötigen.

Prüfen Sie Wiederholungen, validieren und reservieren Sie unter derselben Zeilensperre der Bestellung. Klären Sie ungewisse Ergebnisse vor weiteren Anbieteraufrufen. Speichern Sie `operation_key` aus `$request->idempotencyKey` und `reason` in den Erstattungsmetadaten. Derselbe Vorgang liefert das bestätigte Ergebnis zurück. Ein anderer Betrag oder Grund führt zum Konflikt. Der eigene Worker setzt ausstehende Vorgänge fort. Der native Abgleich führt sie nicht aus.

## Eine bereits abgeschlossene externe Rückerstattung aufzeichnen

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

Die serverseitige PHP-API vertraut der Bestätigung des autorisierten Aufrufers und kontaktiert den Anbieter nicht. Verwenden Sie denselben Wiederholungsschlüssel und die tatsächliche Erstattungs-ID des Webhooks. Die Zahlungs-ID, eine Ereignis-ID oder eine neue lokale ID sind ungeeignet. Fehlt eine stabile Erstattungs-ID, müssen Adapter und Callback dieselbe eindeutige Transaktions-ID bilden.

Unter der Bestellsperre werden Limit, Buchung und `external_refund` mit Akteur, Grund, Erstattungs-ID sowie ursprünglicher und neuer Zeile gemeinsam verarbeitet. Scheitert das Audit, wird die Buchung zurückgerollt. Eine Wiederholung liefert dasselbe Ergebnis. Geänderte Beträge, Referenzen oder Gründe führen zum Konflikt. Ein Webhook mit `(provider, refundRef)` zählt nur einmal, unabhängig von der Reihenfolge. Eine offene Reservierung wird einmal verrechnet. Der Abgleich ruft den Anbieter dafür nie auf.

Die vorhandenen Tabellen bleiben bestehen. Historische Daten werden nicht automatisch ergänzt. Prüfen Sie die Instanzzuordnung, Wiederholungen und Rechte je Zahlung auch in eigenen Integrationen und Vorlagen. Testen Sie den Anbieter separat.
