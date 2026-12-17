# Rückerstattungen, konfigurierte Konten und externe Datensätze

> Version 1.5.0 ist geplant und noch nicht veröffentlicht. Siehe [Regeln zur API-Versionskennzeichnung](../../developer-guide.md).

Ab 1.5.0 ist jeder Zahlungseintrag unabhängig vom aktuellen Wert von `payment_info.method` der Bestellung einer eigenen konfigurierten Methodeninstanz zugeordnet. Für jeden Eintrag wird getrennt ermittelt, welche Zahlungsaktionen und ob Teileinzüge möglich sind.

## Ursprüngliche Zahlung zuordnen

Der vertrauenswürdige Code des Anbieters übergibt beide Felder aus dem tatsächlichen Methodenobjekt.

```php
$result = $flow->record($order, new LedgerEntry(
    'final', 'captured', 100.00, $order->currency,
    $providerNamespace, $providerPaymentId,
    methodKey: $method->getIdentifier(),
    methodId: $method->getId(),
));
```

Die Kurzformen `recordAuthorized()`, `recordFailed()`, `recordCaptured()` und `recordRefunded()` akzeptieren dieselben optionalen benannten Parameter `methodKey` und `methodId`. Eine neue Zuordnung erfordert beide Werte aus demselben Konfigurationsdatensatz. Übernehmen Sie diese nie aus der Clientanfrage. Ein beliebiger Eintrag `_ledger` in den Metadaten kann die Zuordnung weder setzen noch ändern.

Callbacks können beide Werte weglassen, um eine bestehende Zuordnung zu behalten. Erstattungen übernehmen sie von der Zahlung, auch nach dem Entfernen der Methode. Bei fehlenden, ersetzten oder mehrdeutigen Instanzen sind Buchungen weiterhin möglich, automatische Anbieteraktionen jedoch gesperrt. Ein neuer Datensatz mit demselben Schlüssel übernimmt keine alten Zahlungen. Legen Sie für ein anderes Händlerkonto eine eigene Konfiguration an und verwenden Sie die alte ID nicht für einen anderen Zweck. Verwenden Sie für Konto und Umgebung einen stabilen Namensraum mit höchstens 32 Zeichen und als `providerRef` die tatsächliche Transaktions-ID.

Bei alten Zahlungen ohne Zuordnung muss genau eine Anbieterzeile existieren. Inaktive Zeilen zählen mit. Die erste zulässige Aktion speichert die Zuordnung dauerhaft. Bei Mehrdeutigkeit muss die Integration den ursprünglichen Vorgang mit geprüften Werten erneut erfassen. Beträge und Verlauf werden weder geschätzt noch massenhaft umgeschrieben. Anbieter mit eigenem Namensraum benötigen eine explizite Zuordnung. Jeder Vorgang speichert beide Werte. So verwenden Wiederholungen und Abgleich auch nach einem Wechsel der Zahlungsmethode dasselbe Konto.

## Fähigkeiten und Berechtigungen

Alle Zahlungsaktionen im Manager erfordern `exec_module`. Die unterstützten Funktionen lassen sich unabhängig kombinieren.

| Methode | Vorgang | Berechtigung |
| --- | --- | --- |
| Native Schnittstellen für Einzug, Erstattung und Stornierung | Nur unterstützte Aktionen über die Instanz der ursprünglichen Zahlung | Jeweils `scommerce_payment_capture`, `scommerce_payment_refund`, `scommerce_payment_cancel` |
| `OfflineSettlementPaymentMethodInterface` | Zahlungseingänge und Erstattungen zur Bestellung. Das Erstattungslimit gilt nur für diese konfigurierte Instanz. | `scommerce_payment_record` |
| `DelegatedPaymentOperationsInterface` | Eigener dauerhafter Vorgangsspeicher ohne parallele Ausführung in sCommerce. Neue Erstattungen erfordern zusätzlich den unten beschriebenen Lesezugriff auf lokale Reservierungen. | Recht für die jeweilige Aktion |
| Nicht unterstützte, fehlende oder mehrdeutige Methode | Kein automatischer Anbieteraufruf. Die externe PHP-API kann bestätigte Vorgänge erfassen, sofern das Limit bestimmbar ist. | Rechte für Erstattung und externe Buchung |
| Externe PHP-Buchung zu einer zulässigen ursprünglichen Zahlung | Nur atomare Buchung und Audit. Kein Einzug, keine Erstattung, Stornierung oder Anbieterabfrage. | `scommerce_payment_refund` **und** `scommerce_payment_external_refund` |

Die Migration `2026_12_10_000000_add_external_refund_permission.php` vergibt das neue Recht automatisch nur an die Administratorrolle mit ID 1. Führen Sie die Paketmigrationen aus und weisen Sie das Recht bei Bedarf weiteren berechtigten Rollen zu. Die Serverintegration stellt den autorisierten CMS-Kontext her. Die API übernimmt die Identität des angemeldeten CMS-Mitarbeiters. Eine abweichende Benutzer-ID kann nicht übergeben werden. Für externe Buchungen gibt es weder eine neue Schaltfläche im Manager noch eine HTTP-Aktion.

Das Erstattungslimit berücksichtigt den ursprünglichen Zahlungsbetrag abzüglich bestätigter und ausstehender Erstattungen sowie aktiver systemeigener Reservierungen. Zusätzlich gilt der tatsächliche Bestellsaldo. Bei kombinierter Zahlung per Geschenk- und Bankkarte bleiben Zugangsdaten und Erstattungsbeträge der Konten getrennt. Auch nach Schließung der Bestellung bleiben die nach den geltenden Einzugsregeln zulässigen Erstattungen möglich.

## Delegierte Datenspeicher

Implementieren Sie zusätzlich `PaymentRefundReservationInterface::reservedRefundMinor($payment, $exceptKey = null)`. Melden Sie nur dauerhafte lokale Reservierungen, die für die Zahlung **noch nicht gebucht** sind, in ganzzahligen Untereinheiten. Ausstehende oder erstattete Journalzeilen zählen bereits. Lesen Sie ausschließlich lokal, ohne Netzwerkaufrufe oder Schreibzugriffe. Ein fehlendes Interface, negative Beträge oder Fehler sperren neue Erstattungen und externe Buchungen, die diesen Saldo benötigen.

Erkennen Sie wiederholte Schlüssel, prüfen Sie den Betrag erneut und reservieren Sie ihn unter derselben Sperre der Bestellzeile. Die Vorprüfung des Pakets ersetzt die Prüfung innerhalb der Transaktion im eigenen Speicher nicht. Klären Sie unbekannte Ergebnisse vor weiteren Anbieteraufrufen. Speichern Sie `operation_key` aus `$request->idempotencyKey` und `reason` aus der Anfrage in den Erstattungsmetadaten. Bei einer Wiederholung liefert ein abgeschlossener Vorgang das bestätigte Ergebnis ohne weiteren Zahlungsaufruf. Ein anderer Betrag oder Grund führt zum Konflikt. Ausstehende Einträge werden im selben delegierten Prozess fortgesetzt. Der zugehörige Worker übernimmt den Abgleich. Der native Abgleich führt keine delegierten Vorgänge aus.

## Eine bereits abgeschlossene externe Rückerstattung aufzeichnen

```php
$outcome = (new OrderPaymentAction())->recordExternalRefund(
    $order,
    $parentPayment,
    retryKey: 'erp/refund/return-123',
    amount: 20.00,
    refundRef: 'actual-provider-refund-id',
    reason: 'Erstattung beim Zahlungsdienst bestätigt, Rückgabe 123',
);
```

Die PHP-API ist nur serverseitig verfügbar und hat keine öffentliche Route. Sie vertraut der Bestätigung des autorisierten Aufrufers und kontaktiert den Anbieter nicht. Verwenden Sie denselben Wiederholungsschlüssel und die tatsächliche Erstattungs-ID des Webhooks. Die Zahlungs-ID, eine Ereignis-ID oder eine neue lokale ID sind ungeeignet. Fehlt eine stabile Erstattungs-ID, müssen Adapter und Callback dieselbe eindeutige Transaktions-ID bilden.

Unter der Bestellsperre werden Limit, Buchung und `external_refund` mit Akteur, Grund, Erstattungs-ID sowie ursprünglicher und neuer Zeile gemeinsam verarbeitet. Scheitert das Audit, wird die Buchung zurückgerollt. Eine Wiederholung liefert dasselbe Ergebnis. Geänderte Beträge, Referenzen oder Gründe führen zum Konflikt. Ein Webhook mit `(provider, refundRef)` zählt nur einmal, unabhängig von der Reihenfolge. Eine offene Reservierung wird einmal verrechnet. Externe Auditeinträge gelangen nie in den Anbieterabgleich.

Die vorhandenen Journal- und Vorgangstabellen bleiben in Gebrauch. Historische Zuordnungen werden nicht nachträglich migriert. Integrationen mit mehreren Konten müssen beide Werte übergeben. Delegierte Methoden müssen die Regeln für Reservierungen und Wiederholungen umsetzen. Eigene Vorlagen müssen die unterstützten Aktionen je Eintrag auslesen. Diese Anforderungen belegen nicht das Verhalten externer Zahlungsdienstleister im Produktivbetrieb.
