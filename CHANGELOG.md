# Changelog

Das Format orientiert sich an [Keep a Changelog](https://keepachangelog.com/de/1.1.0/), die Versionsnummern folgen [Semantic Versioning](https://semver.org/lang/de/).

## [0.2.5] – 2026-12-21

### Hinzugefügt

- Inhaltselement „Grounding-Page-Fragen“: verlinkt ausgewählte Fragen von Grounding Pages auf beliebigen Seiten, je Zeile mit optionalem eigenem Linktext. Nach dem Update die Datenbank aktualisieren (`contao:migrate`).

### Behoben

- IDs auf der Grounding Page bleiben eindeutig und vorhersagbar: Fakten und Fragen weichen den CSS-IDs der Inhaltselemente aus, per Alias eingebundene oder zusätzlich auf der Seite stehende FAQ-Elemente nehmen dem Eintrag keine ID mehr weg. Dadurch können sich einzelne Direktlinks ändern.
- Zeigt die Weiterleitungsseite eines Archivs auf eine Seite ohne eigene Adresse, zum Beispiel eine Fehlerseite, brechen `sitemap.xml`, Liste und „Verwandt“ nicht mehr mit einem Fehler ab. Der Eintrag erscheint dort ohne Link.

## [0.2.4] – 2026-12-21

### Behoben

- JSON-LD: `description` der Entität nannte nur den Text aus „Definition“ („ist ein Hersteller …“). Sie beginnt jetzt wie der sichtbare Satz mit dem Namen.
- JSON-LD: `url` der Entität und der Fragen übernahm die aufgerufene Adresse samt Parametern oder ID. Sie nennt jetzt immer die Adresse mit Alias.
- JSON-LD: Fragen aus einem FAQ-Element in einer Elementgruppe oder einem Akkordeon fehlten in der `FAQPage`. Änderungen dort zählen jetzt auch für „Zuletzt aktualisiert“.
- JSON-LD: Beim Typ „Sonstiges“ ohne eigene Angabe steht `Thing` statt `other`.

## [0.2.3] – 2026-12-21

### Sicherheit

- Die `sitemap.xml` nannte Einträge, deren Leserseite zugriffsgeschützt oder auf `noindex` gesetzt ist.
- Der Reader zeigte verwandte Einträge mit Titel und Link, obwohl deren Leserseite für den Besucher gesperrt ist.
- „Verwandte Entitäten“ bot Redakteuren die Titel aller Einträge aller Archive an.
- Die Archivauswahl der Frontend-Module ließ Archive zu, für die der Benutzer keine Rechte hat.

### Geändert

- Bei „Verwandte Entitäten“ und in der Archivauswahl der Module stehen nur noch erlaubte Archive zur Wahl. Bereits gewählte fremde Werte erscheinen mit ihrer Nummer und bleiben erhalten.

## [0.2.2] – 2026-11-28

### Hinzugefügt

- Eigenes Eingabefeld für FAQ, strukturierte Fakten und Quellen mit großen, beschrifteten Feldern und mehrzeiligen Antworten.
- CSS-ID je Zeile, automatisch erzeugt oder von Hand eingegeben, für Direktlinks. Im FAQ-JSON-LD nennt jede Frage ihren Direktlink.
- Quellen mit Link-Auswahl für interne Ziele.

### Geändert

- Interne Quellen öffnen im selben Fenster. Quellen ohne erreichbares Ziel erscheinen ohne Link und fehlen in `citation`.
- `citation` enthält vollständige Adressen. Die Prüfung P-12 zählt auch interne Ziele. Angaben ohne Schema zählen nur, wenn sie mit `/`, `#`, `?` oder dem Dateiverzeichnis beginnen.
- Im Quellenfeld sind nur noch Webadressen, `mailto:`, `tel:`, relative Adressen und Insert-Tags erlaubt.
- Angepasste Templates müssen die CSS-IDs selbst ausgeben.

### Behoben

- Eine als `javascript:`-Adresse eingetragene Quelle wurde als anklickbarer Link ausgegeben.
- Fragen aus geschützten FAQ-Elementen standen für alle Besucher im FAQ-JSON-LD.
- Leerzeichen in Dateipfaden und Adressen von Quellen wurden unkodiert ausgegeben.
- Im Hilfetext der strukturierten Fakten fehlte ein Wort, weil `<dl>` als HTML interpretiert wurde.

## [0.2.1] – 2026-11-27

### Behoben

- Auf der Prüfungsseite im Backend standen Titel, Zwischenüberschriften, Hinweistexte und Tabelle ohne Abstand am linken Rand.

## [0.2.0] – 2026-11-27

### Hinzugefügt

- Prüfprotokoll je Eintrag für die menschliche Faktenprüfung nach Standard 1.7, mit dem Recht „Prüfung dokumentieren“.
- Sichtbarer Prüfhinweis im Reader und `reviewedBy` sowie `lastReviewed` am `WebPage`-Knoten, solange die Prüfung freigegeben und der Inhalt unverändert ist.
- Bestätigung unwesentlicher Änderungen.
- Prüfergebnisse im Eintragsformular und Prüfzustand in der Eintragsliste.
- Optionale Konformitätsangabe „Grounding Page Standard 1.7“ je Eintrag.
- Standard-Prüfer je Archiv.

### Geändert

- „Zuletzt geprüft am“ verschwindet aus Formular und Frontend. Die gespeicherten Daten bleiben erhalten, gelten aber nicht als Prüfung.
- Die Template-Variablen `lastReviewed` und `lastReviewedIso` und der Sprachschlüssel `MSC.grounding_page_reviewed` entfallen. Eigene Reader-Templates müssen angepasst werden.
- `contao:migrate` ist erforderlich.

### Behoben

- Gecachte Reader-Seiten werden verworfen, wenn sich der Eintrag oder seine Prüfung ändert.

## [0.1.0-alpha.2] – 2026-11-27

### Geändert

- `dateModified` ist das Datum der letzten Änderung am Eintrag oder an seinen Inhaltselementen, nicht mehr das Prüfdatum. Es erscheint zusätzlich sichtbar als „Zuletzt aktualisiert“.
- `dateModified` und `citation` stehen am `WebPage`-Knoten von Contao statt an der Entität.
- `additionalProperty` wird nur noch bei Typen ausgegeben, für die Schema.org die Eigenschaft vorsieht. Bei anderen Typen, zum Beispiel `Organization`, bleiben die Fakten sichtbar, entfallen aber im JSON-LD.
- Die Überschriften der Kerndaten und Quellen nennen die Entität.
- Die Datumsangaben stehen in einer eigenen Liste unterhalb der Kerndaten. Angepasste Reader-Templates sollten darauf geprüft werden.

### Hinzugefügt

- Zwischenüberschriften und Datumsbeschriftungen im Reader auf Deutsch und Englisch, passend zur Sprache der Website-Root.

### Behoben

- Im Backend stand in der Überschrift `MOD.grounding_page.0` statt „Grounding-Pages“.
- Das Prüfdatum fehlte, wenn ein Eintrag keine Fakten hatte.
- Beim Kopieren eines Eintrags wurde das Prüfdatum mitkopiert.

## [0.1.0-alpha.1] – 2026-11-27

Erste Alpha-Version.

### Enthalten

- Archive und Einträge nach dem Grounding Page Standard v1.6
- Frontend-Module „Liste“ und „Reader“, Inhaltselement „Grounding-Page FAQ“
- JSON-LD für die Entität und als `FAQPage`
- Sitemap-Integration je Website-Root
- Berechtigungen je Archiv sowie für Anlegen und Löschen
- Unterstützung für Contao 5.3 bis 6.0 ab PHP 8.3

### Geändert gegenüber den Testständen

- Contao 6.0 wird unterstützt.
- Mindestversion ist PHP 8.3 statt 8.4.
- Twig-Templates unter `contao/templates/` ersetzen die `.html5`-Templates.
- Die Berechtigungen werden über Security-Voter geprüft.
- Das JSON-LD maskiert spitze Klammern, sodass Inhalte den `<script>`-Block nicht schließen können.
- Das FAQ-Feld heißt `groundingPageItems` statt `faqItems`.

### Behoben

- Sicherheit: Eingeschränkte Benutzer konnten Inhaltselemente aus nicht freigegebenen Archiven öffnen.
- „Anzeigen ab“ und „Anzeigen bis“ blieben in Liste, Reader und Sitemap ohne Wirkung.
- Der Reader zeigte auch Einträge aus nicht ausgewählten Archiven.
- Links zu verwandten Einträgen führten nicht zur Reader-Seite.
- Inhaltselemente eines Eintrags waren im Backend nicht erreichbar.
- Der Schalter zum Veröffentlichen fehlte.
- Unter Contao 5 standen im JSON-LD HTML-Entitäten statt Klartext.
- Das Bild wurde ohne die eingestellte Bildgröße ausgegeben.
- Die CSS-Klasse des Archivs wurde nicht ausgegeben.
- „Zuletzt geprüft“ erschien als Zahl, und `dateModified` fehlte im JSON-LD.
