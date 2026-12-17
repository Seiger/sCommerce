---
id: attributes
title: Attribute
sidebar_position: 5
---
Attribute ermöglichen es Ihnen, die Fähigkeiten Ihrer Produkte zu erweitern.

Während der Attribute-Konfiguration (Common path **Verwaltung → Module → Commerce → Attribute**) beim Hinzufügen oder Bearbeiten steht Ihnen die Attribute-Konfigurationsseite zur Verfügung.

## Verknüpfungen

- [Benutzerdefinierte Attribute](custom.md)

## Sichtbarkeit

Das Sichtfeld steuert die Verfügbarkeit dieses Attributs in sCommerce. Ist das Kontrollkästchen deaktiviert, wird die Anzeige dieses Attributs überall außer der Seite mit der Allgemeinen Liste der Attribute deaktiviert.

## Als Filter

Die Checkbox Als Filter steuert die Verfügbarkeit dieses Attributes als Produktfilter des sCommerce-Produktkatalogs am Frontend. Wenn das Kontrollkästchen aktiviert ist, kann dieses Attribut verwendet werden, um Produkte im Katalog zu filtern.

Für einen Filter stehen begrenzte Eingabetypen zur Verfügung.

## Position

Das Feld Position ist für die Sortierung der Liste der Attribute bei der Bearbeitung eines Produkts verantwortlich. Dieses Feld kann auch für die Sortierung bei der Ausgabe der Produkteigenschaften an das Frontend oder für die Bildung einer Filterliste verwendet werden.

## Schlüssel

Das Schlüsselfeld ist der eindeutige Schlüssel für den Attributnamen. Wenn das Attribut als Filter verwendet wird, wird der Schlüssel in der URL der Produktfilterseite angezeigt.

Der Schlüssel muss einen einzigartigen Wert haben. Es werden nur Kleinbuchstaben, Zahlen und Striche unterstützt.

## Kategorien

Einschränkungen für diesen Attribut werden im Feld Kategorien ausgefüllt. Dieser Attribut wird für alle Produkte angezeigt, die in der Kategorie mit diesem Attribut enthalten sind.

Wenn die ausgewählte Kategorie Anhänge enthält, wird der Attribut für alle Produkte in den Kategorien für Kinder verfügbar sein.

## Art der Eingabe

Im Eingabefeld Typ ist die Art der Dateneingabe, die für dieses Attribut verfügbar ist, konfiguriert.

Wenn der Typ Benutzerdefinierte ausgewählt ist, müssen Sie zusätzlich den [Ansicht für das Feld](custom.md) konfigurieren.

## Hilfetext

Im Textfeld Hilfe können Sie einen Text schreiben, der beim Ausfüllen des Attributs beim Bearbeiten des Produkts als Hinweis dient.

## Attributname

Im Feld Attributname müssen Sie den Namen des Attributs schreiben. Dieser Name wird in der Attributliste im Admin-Panel angezeigt und kann auch auf dem Frontend angezeigt werden, wenn der Wert dieses Attributs angezeigt wird.

## Beschreibung

Im Feld Beschreibung können Sie einen Text schreiben, der beim Anzeigen des Wertes dieses Attributs auf dem Frontend angezeigt werden kann.

## TYPE_ATTR_*

- `TYPE_ATTR_NUMBER`
- `TYPE_ATTR_CHECKBOX`
- `TYPE_ATTR_SELECT`
- `TYPE_ATTR_MULTISELECT`
- `TYPE_ATTR_TEXT`
- `TYPE_ATTR_COLOR`
- `TYPE_ATTR_CUSTOM`
- `TYPE_ATTR_PRICE_RANGE`
