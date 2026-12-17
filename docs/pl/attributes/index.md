---
id: attributes
title: Atrybuty
sidebar_position: 5
---
Atrybuty pozwalają na rozszerzenie możliwości Twoich produktów.

Podczas konfiguracji atrybutu (Wspólna ścieżka **Panel administracyjny → Moduły → Commerce → Atrybuty**) podczas dodawania lub edycji, strona konfiguracyjna atrybutu jest dostępna dla Ciebie.

## Linki

- [Atrybut własny](custom.md)

## Widoczność

Pole Widoczność kontroluje dostępność tego atrybutu w sCommerce. Jeśli pole wyboru jest wyłączone, wyświetlanie tego atrybutu będzie wyłączone wszędzie, z wyjątkiem strony z ogólną listą atrybutów.

## Jako filtr

Pole wyboru jako filtr kontroluje dostępność tego atrybutu jako filtra produktu katalogu produktów sCommerce na froncie. Jeśli pole wyboru jest włączone, ten atrybut może być użyty do filtrowania produktów w katalogu.

Dla filtra dostępne są ograniczone typy wejść.

## Pozycja

Pole Pozycja jest odpowiedzialne za sortowanie listy atrybutów podczas edycji produktu. Ponadto pole to może być używane do sortowania przy wyprowadzaniu charakterystyk produktu na frontend lub do tworzenia listy filtrów.

## Klucz

Pole Klucz jest unikalnym kluczem do nazwy atrybutu. Jeśli atrybut będzie używany jako filtr, wtedy klucz zostanie wyświetlony w url strony filtrującej produkt.

Klucz musi mieć unikalną wartość. Obsługiwane są tylko małe litery łacińskie, liczby i kreski.

## Kategorie

Ograniczenia dla tego atrybutu są wypełniane w polu Kategorie. Atrybut ten będzie wyświetlany dla wszystkich produktów w kategorii z tym atrybutem.

Jeśli wybrana kategoria zawiera załączniki, wtedy atrybut będzie dostępny dla wszystkich produktów zawartych w kategorii potomków.

## Rodzaj wejścia

W polu Typ wejścia skonfigurowany jest typ wejścia danych, który jest dostępny dla tego atrybutu.

Jeśli wybrany jest typ Własny, musisz dodatkowo skonfigurować [widok dla pola](custom.md).

## Tekst pomocy

W polu Pomoc możesz napisać tekst, który posłuży jako podpowiedź podczas wypełniania atrybutu podczas edycji Produktu.

## Nazwa atrybutu

W polu Nazwa atrybutu należy wpisać nazwę atrybutu. Nazwa ta zostanie wyświetlona na liście atrybutów w panelu administracyjnym, a podczas wyświetlania wartości tego atrybutu może być również wyświetlona na froncie.

## Opis

W polu Opis można zapisać tekst, który może być wyświetlany na froncie podczas wyświetlania wartości tego atrybutu.

## TYPE_ATTR_*

- `TYPE_ATTR_NUMBER`
- `TYPE_ATTR_CHECKBOX`
- `TYPE_ATTR_SELECT`
- `TYPE_ATTR_MULTISELECT`
- `TYPE_ATTR_TEXT`
- `TYPE_ATTR_COLOR`
- `TYPE_ATTR_CUSTOM`
- `TYPE_ATTR_PRICE_RANGE`
