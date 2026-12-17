# Konfiguration

Für einen einfachen Produktkatalog benötigt sCommerce keine Konfiguration. Um dynamische Preise zu nutzen, installieren Sie sPricing und legen Sie die entsprechenden aktiven Preisarten an. Ohne sPricing funktionieren alle bisherigen Preisfelder und Abläufe weiter.

## Lagerbestand

Seit 1.4.0 kann sCommerce bei Bestellungen den Bestand reduzieren. Die Optionen finden Sie in den Produkteinstellungen neben **Lagerbestand**.

| Einstellung | Werte | Standard |
|---|---|---|
| `product.inventory_commit` (**Bestand reduzieren**) | `none` nie, `order_created` bei Bestellung, `order_paid` beim Wechsel des Zahlungsstatus auf *Bezahlt* | `none` |
| `product.inventory_release_on_cancel` (**Bestand bei Stornierung zurückbuchen**) | `1` bei Stornierung oder Löschung die abgebuchten Mengen zurückbuchen, `0` Bestand unverändert lassen | `1` |

- Pro Bestellung werden alle Positionen gemeinsam und nur einmal abgebucht. Reicht der Bestand einer Position nicht aus, bleibt der gesamte Bestand unverändert. sCommerce versucht es später erneut. Der Bestand wird nie negativ.
- Positionen ohne Bestandsführung (virtuelle Produkte und Dienstleistungen) und Bestellungen vertrauenswürdiger Testbenutzer ändern den Bestand nie.
- Ändert ein Mitarbeiter nach der Abbuchung Positionen, fügt sie hinzu oder entfernt sie, passt sich der Bestand an. Bei der Rückbuchung gelten genau die aktuell abgebuchten Mengen. Wird die Stornierung aufgehoben, wird erneut abgebucht.
- `s_orders.inventory_committed_at` kennzeichnet Bestellungen mit abgebuchtem Bestand. `meta.inventory` enthält die abgebuchten Mengen.
- Die Abbuchung erfolgt nach dem Speichern der Bestellung unabhängig von Ereignis-Listenern. Der ausgeblendete sTask-Prozess **Bestandsabgleich** wiederholt fehlgeschlagene Ab- und Rückbuchungen alle 15 Minuten.
- Wenn das ERP bereits um offene Bestellungen bereinigte Bestände liefert, wählen Sie `none`, um doppelte Abzüge zu vermeiden. Ein eingebundener Bestandsanbieter kann Ab- und Rückbuchungen direkt im ERP durchführen. Siehe [Bestandsereignisse](developers/events.md#bestandsereignisse).
- Eine Warnung erscheint, wenn die Bestandsabbuchung bei deaktivierter Bestandsführung eingeschaltet ist oder Migrationen fehlen.
