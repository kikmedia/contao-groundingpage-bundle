# Inhaltselement „Grounding-Page-Fragen“

Stand: 2026-12-21. Status: freigegeben am 2026-12-21, einschließlich der Vorschläge.

Mit **(Vorschlag)** markierte Punkte sind noch nicht ausdrücklich entschieden.

## Absicht

Auf beliebigen Seiten sollen ausgewählte Fragen einer Grounding Page als Links erscheinen. Die Antworten stehen nur auf der Grounding Page, gepflegt wird an einer Stelle. Heute entstehen solche Listen von Hand und veralten, sobald sich eine Adresse oder CSS-ID ändert. Teil von Version 0.3.0.

## Ausgabe

```text
Häufige Fragen
• Muss man Rad fahren können?        → /fakten/velonova#rad-fahren
• Wie lange dauert die Lieferung?    → /fakten/velonova#lieferzeit
```

Überschrift, CSS-ID, Klasse, Zugriffsschutz und eigenes Template wie bei jedem Contao-Element. Kein JSON-LD: Die `FAQPage` bleibt allein auf der Grounding Page.

## Eingabe

Je Zeile eine Frage und ein optionaler Linktext. Leer heißt: Wortlaut der Frage.

```text
Frage     [VeloNova › Muss man für eine Probefahrt Rad fahren können?  ▾]
Linktext  [Muss man Rad fahren können?                                  ]
          ↑ ↓ kopieren löschen
```

- Die Auswahl ist nach Einträgen gruppiert und eine einfache Auswahlliste ohne Suchfeld **(Vorschlag)**.
- Eine Zeile ohne gewählte Frage wird beim Speichern verworfen.
- Fragen verschiedener Einträge können in einem Element stehen.

## Was zur Wahl steht

- Nur Einträge aus Archiven, in denen eine Weiterleitungsseite gesetzt ist. Gibt es keine, nennt das Feld diesen Grund.
- Nur Archive, für die der Benutzer Rechte hat.
- Auch unveröffentlichte Einträge, als solche gekennzeichnet; ihr Link erscheint erst nach Veröffentlichung **(Vorschlag)**.
- Fragen aus allen FAQ-Elementen eines Eintrags, auch in Elementgruppen und Akkordeons.
- Eine bereits gewählte fremde oder nicht mehr auffindbare Frage bleibt mit entsprechendem Hinweis in der Zeile stehen und geht beim Speichern nicht verloren.

## Wann ein Link erscheint

Alle Bedingungen müssen für den jeweiligen Besucher erfüllt sein: Der Eintrag ist veröffentlicht, das FAQ-Element und alle Elemente darum sind sichtbar, die Leserseite ist veröffentlicht und zugänglich. `noindex` blendet nichts aus. Bleibt keine Frage übrig, erscheint das Element nicht.

Eine Frage wird an ihrem FAQ-Element und ihrer CSS-ID wiedererkannt. Umformulieren ändert nichts, eine neue CSS-ID entfernt den Link. Der Link nennt genau die ID, die die Grounding Page vergibt, auch wenn diese wegen einer Doppelung eine Zahl angehängt hat.

Änderungen am Eintrag erneuern den Cache der Seiten mit dem Element.

## Darf nie passieren

- Ein Link führt zu einer anderen Frage als der gewählten.
- Eine gesperrte oder unveröffentlichte Frage wird sichtbar.
- Unverändertes Speichern löscht eine Auswahl.
- Ein gelöschter Eintrag oder eine gelöschte Seite führt zu einer Fehlerseite.

## Wege

| Weg | Dafür | Dagegen |
|---|---|---|
| A: Eintrag wählen, Fragen ankreuzen (Contao-Bordmittel) | wenig eigener Code | ein Eintrag je Element, kein eigener Linktext |
| **B: Zeilen im Zeileneditor des Bundles** | eigener Linktext, Fragen mehrerer Einträge, vertraute Bedienung | der Zeileneditor braucht ein Auswahlfeld |

Gewählt: B, weil Linktexte auf Angebotsseiten oft kürzer sind als die Frage selbst.

## Nicht Teil dieser Änderung

Antworten ausgeben, Kernfakten auswählen, alle Fragen eines Eintrags automatisch übernehmen, feste Kennungen (`@id`) und Prüfung nach Standard 2.0.

## Dem Bauen überlassen

Aufteilung in Klassen, technischer Name des Elements und des Felds, Wortlaut der Backend-Texte (Deutsch und Englisch).
