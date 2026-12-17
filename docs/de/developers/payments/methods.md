---
id: methods
title: Eingebaute Zahlungsmethoden
sidebar_position: 2
---

# Barzahlung und Überweisung

Öffnen Sie im Manager die Zahlungseinstellungen, aktivieren Sie die Methode und geben Sie den Titel und die Anweisungen ein. Die Bearbeitung von Zahlungsmethoden erfordert `scommerce_payments_manage`. Geben Sie für mehrere Konten jeder konfigurierten Instanz eine eindeutige Kennung.

Beide Methoden nehmen Bestellungen ohne Bankkontakt an. Ein erfolgreiches Ergebnis von `processPayment()` erlaubt die weitere Bearbeitung. Erfassen Sie die Zahlung erst nach Geldeingang. Keine der beiden Methoden verarbeitet Anbieter-Callbacks.

## Bargeld

Verwenden Sie `CashPayment`, wenn ein Kurier oder Kassierer das Geld sammelt. Geben Sie die Abholungs- oder Lieferanweisung in `info` ein. Die Methode gibt einen leeren String von `payButton()` zurück. Zeigen Sie Anweisungen während der Kasse an, wenn der Kunde sie braucht.

## Zahlung per Überweisung

Geben Sie die Bankdaten in den Einstellungen von `BankInvoicePayment` ein. Überprüfen Sie das Konto und die Zahlungsreferenz vor der Veröffentlichung.

| Feld | Wert |
| --- | --- |
| `account_holder` | Empfänger |
| `bank_name` | Name der Bank |
| `account_number` | Kontonummer |
| `bank_code` | Bankleitzahl |
| `tax_id` | Steuerkennung |
| `info` | Zahlungsanweisung |

### Anweisungen nach dem Checkout anzeigen

Prüfen Sie die Zugriffsberechtigung, bevor Sie Bestelldaten anzeigen. Rufen Sie auf der Dankesseite `sCommerce::payButton($lookup)` auf. Die Methode prüft die gespeicherte Bestellung, das ausgewählte Konto und den offenen Betrag. Ist keine Zahlung möglich, gibt sie einen leeren String zurück. Schließen Sie die Seite von gemeinsam genutzten Caches aus.

Die erste verfügbare Vorlage gewinnt. Kopieren Sie die Herstellervorlage auf den ersten Pfad, um sie anzupassen.

1. `views/payment/bank_invoice.blade.php`
2. `core/custom/packages/seiger/views/sCommercePro/Payment/bank_invoice.blade.php`
3. `core/vendor/seiger/scommerce/views/payment/bank_invoice.blade.php`

Die Vorlage erhält die oben genannten Felder sowie `title`, `order_id`, `cost`, `currency` und `payment_terms` (Standardwert 7 Tage). Bei einem Zahlungsplan erscheint die aktuelle Rate in der gespeicherten Währung. Verwenden Sie für alle Werte die maskierte Ausgabe von Blade.

```blade
<h3>{{ $title }}</h3>
<p>{{ $account_holder }} · {{ $account_number }}</p>
<p>#{{ $order_id }} · {{ $cost }} {{ $currency }}</p>
<p>{{ $info }}</p>
```

Wenn die Details fehlen, überprüfen Sie zuerst den Zugriff, die Zahlungsinstanz und den Restbetrag. Überprüfen Sie dann die Vorlagenpfade und das Rendering-Log. Die Anzeige von Anweisungen generiert keine PDF oder bestätigt eine Übertragung.

## Zahlungseingang erfassen

Gleichen Sie Betrag, Währung und Bestellnummer mit dem Beleg oder Kontoauszug ab. Erfassen Sie die Zahlung mit der Berechtigung `scommerce_payment_record` in der Bestellung. Verwenden Sie das Zahlungsjournal für Berichte. Zahlungsdetails gehören weder auf öffentliche Seiten noch in Protokolle.

Die automatische Verbuchung ist standardmäßig deaktiviert. Wählen Sie für `settle_on_statuses` nur Statuswerte, die den Geldeingang bestätigen. Bei echten Bestellungen kann der Hintergrundprozess fehlende Buchungen nachholen. Prüfen Sie vorhandene Einträge vor jeder manuellen Buchung.

- [Zahlungsmethoden, Buch und Offline-Abrechnung](index.md)
- [Erstattungsbetrag](refunds.md)
- [Verwaltung von Aufträgen](../../admin/index.md)
- [Anfragen im Store](../api.md)
