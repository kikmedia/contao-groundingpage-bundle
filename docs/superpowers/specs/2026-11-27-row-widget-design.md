# Größere Eingabefelder, CSS-ID je Zeile und Links bei Quellen

Stand: 2026-11-27. Status: freigegeben am 2026-11-27, einschließlich der Vorschläge.

Mit **(Vorschlag)** markierte Punkte sind noch nicht ausdrücklich entschieden.

## Absicht

FAQ, strukturierte Fakten und Quellen sollen sich bequem pflegen lassen, und jeder Eintrag soll sich direkt verlinken lassen. Quellen sollen auf interne und externe Ziele zeigen können.

## Ziele

- Ein eigenes Eingabefeld des Bundles für das Element „Grounding-Page FAQ“, die strukturierten Fakten und die Quellen, mit großen, beschrifteten Feldern
- CSS-ID je Zeile, automatisch erzeugt oder von Hand eingegeben
- Quellen mit Link-Auswahl für interne Ziele und freier Eingabe für externe Adressen
- Vorhandene Inhalte bleiben ohne Umbau erhalten

## Nicht Teil dieser Änderung

Texteditor für Antworten, Ziehen mit der Maus, Links bei Fakten, eine Linkliste zum Kopieren im Backend, Standard 2.0.

## Darf nie passieren

- Vorhandene Fragen, Fakten oder Quellen gehen verloren oder vertauschen ihre Spalten.
- Eine gespeicherte CSS-ID ändert sich, weil jemand den Text umformuliert.
- Unverändertes Speichern oder eine geänderte CSS-ID machen eine Faktenprüfung ungültig.
- Eine Quelle führt `javascript:` oder `data:` als Link aus.

## Rahmen

- Contao 5.3 bis 6.0, PHP ab 8.3; Contaos Zeilen-Assistent gibt es in 5.3 nicht
- Keine Kommentare im Code, keine fremden JavaScript-Bibliotheken
- Backend auf Deutsch und Englisch
- Keine Änderung an der Datenbankstruktur
- Prüfung im Abnahmetest gegen echte Contao-Installationen und im Browser unter 5.3, 5.7 und 6.0

## Ansätze

| Ansatz | Dafür | Dagegen |
|---|---|---|
| **A: eigenes Eingabefeld** (gewählt) | alle Zeilen auf einen Blick, Daten bleiben, ein Bedienbild für alle drei Felder | eigenes JavaScript zu pflegen |
| B: jede Frage als Unterelement | reine Contao-Felder | ein Klick je Frage, Datenmigration, passt nicht zu Fakten und Quellen |
| C: Tabellen-Assistent | wenig Aufwand | Spalten ohne Überschriften und veränderbar |
| D: Contaos Zeilen-Assistent ab 5.7, in 5.3 wie bisher | nativ, kein eigenes JavaScript | 5.3 bleibt ohne größere Felder, Handeingabe und Link-Auswahl |

## Eingabefeld

Jede Zeile ist ein Block mit Beschriftungen, darunter eine Schaltfläche zum Hinzufügen. Je Zeile: nach oben, nach unten, kopieren, löschen.

| Feld | Zeile 1 | Zeile 2 | Zeile 3 |
|---|---|---|---|
| FAQ | Frage (volle Breite) | Antwort (mehrzeilig) | CSS-ID |
| Fakten | Attribut (volle Breite) | Wert (volle Breite) | CSS-ID |
| Quellen | Titel (volle Breite) | Link (volle Breite, mit Link-Auswahl) | CSS-ID |

Zeilen ohne jeden Inhalt außer der CSS-ID werden nicht gespeichert. Zeilenumbrüche in Antworten erscheinen auf der Seite.

Die Daten bleiben im bisherigen Format (`label`, `value`), ergänzt um `anchor`.

## CSS-ID

- Beim Speichern entsteht für jede Zeile ohne ID eine aus der Bezeichnung, mit Contaos Alias-Erzeugung (`Was kostet das?` → `was-kostet-das`), höchstens 80 Zeichen. Ohne Bezeichnung: `frage`, `fakt`, `quelle`. **(Vorschlag: auch bei Fakten und Quellen)**
- Eine vorhandene ID bleibt, bis jemand sie ändert. Wer das Feld leert, bekommt beim Speichern eine neue.
- Handeingaben werden bereinigt: erlaubt sind Buchstaben ohne Umlaute, Ziffern, `-` und `_`. Beginnt die ID nicht mit einem Buchstaben, wird `id-` vorangestellt.
- Doppelte IDs erhalten `-2`, `-3`, beim Speichern innerhalb des Feldes, bei der Ausgabe über die ganze Seite. Die erste Verwendung behält den Namen: Fakten, dann FAQ-Elemente, dann Quellen.
- Noch nicht neu gespeicherte Inhalte erhalten bei der Ausgabe dieselbe ID, die beim Speichern entstünde.
- Ausgabe als `id` an `<dt>` (FAQ, Fakten) und `<li>` (Quellen). Im FAQ-JSON-LD bekommt jede `Question` zusätzlich `url` mit `#id`.

## Links bei Quellen

- Erlaubt: `http`, `https`, `mailto`, `tel`, relative Adressen und Contao-Insert-Tags aus der Link-Auswahl (Seiten, Dateien, Nachrichten usw.). Andere Schemata werden beim Speichern abgelehnt und nie ausgegeben.
- Insert-Tags werden bei der Ausgabe aufgelöst. Im JSON-LD (`citation`) steht die absolute Adresse.
- **(Vorschlag)** Interne Ziele öffnen im selben Fenster, fremde Adressen wie bisher in einem neuen.
- **(Vorschlag)** Lässt sich ein Ziel nicht auflösen, etwa bei einer unveröffentlichten Seite, erscheint der Titel ohne Link und fehlt im JSON-LD.
- Die Prüfung P-12 zählt auch interne Ziele, die sich zu einer Webadresse auflösen.
- Eigene Reader-Templates erhalten in `source.value` weiterhin eine fertige Adresse.

## Faktenprüfung

Der Fingerabdruck berücksichtigt `anchor` nicht. Für bestehende Inhalte bleibt er nach unverändertem Speichern gleich. Ein geänderter Quellenlink macht die Prüfung ungültig; ändert sich nur die Adresse der verlinkten Seite, bleibt sie gültig.

## Veröffentlichung

**(Vorschlag)** Version 0.2.2, damit bestehende Installationen sie mit `composer update` erhalten und der Fahrplan für 0.3.0 unverändert bleibt.

## Dem Umsetzenden überlassen

Aufbau der Klassen, das JavaScript und das Verhalten der Link-Auswahl in neu hinzugefügten Zeilen unter den drei Contao-Versionen, Beschriftungstexte.
