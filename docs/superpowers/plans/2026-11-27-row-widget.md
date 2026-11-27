# Eingabefeld, CSS-ID und Quellenlinks – Umsetzungsplan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** FAQ, strukturierte Fakten und Quellen bekommen ein eigenes Eingabefeld mit großen Feldern, jede Zeile eine CSS-ID, Quellen interne und externe Links.

**Architecture:** Die Regeln für IDs, Zeilen und Links liegen in kleinen Klassen ohne Contao-Zustand und werden einzeln getestet. Ein Widget speichert im bisherigen Format, ein request-weiter Dienst vergibt bei der Ausgabe eindeutige IDs, ein zweiter löst Linkziele auf.

**Tech Stack:** PHP 8.3, Contao 5.3 bis 6.0, Symfony, Twig, JavaScript ohne Bibliotheken, PHPUnit 11.

**Spec:** `docs/superpowers/specs/2026-11-27-row-widget-design.md`

## Global Constraints

- Contao 5.3 bis 6.0, PHP ab 8.3; keine Änderung an der Datenbankstruktur
- Keine Kommentare im Code (README, CHANGELOG, LICENSE ausgenommen); keine fremden JavaScript-Bibliotheken
- Zeilen werden als `serialize()` von `['value' => …, 'label' => …, 'anchor' => …]` gespeichert
- Erlaubte ID-Zeichen `A-Za-z0-9_-`, Beginn mit Buchstabe (sonst `id-`), höchstens 80 Zeichen, Doppelte `-2`, `-3`
- Ersatz-IDs ohne Bezeichnung: `frage`, `fakt`, `quelle`
- Erlaubte Linkschemata: `http`, `https`, `mailto`, `tel`, ohne Schema, Insert-Tags
- Texte deutsch und englisch; keine internen Pfade, Domains oder Zugangsdaten in das öffentliche Repository
- Branch `feature/row-widget`; Push, Merge und Release nur nach ausdrücklicher Freigabe
- Prüfbefehle: `vendor/bin/phpunit`, `vendor/bin/phpstan analyse`, `vendor/bin/php-cs-fixer fix --dry-run --diff`, `tests/acceptance/run.sh "<version>"` gegen eine leere MariaDB

## Review Focus

- Bestehende Inhalte werden unverändert gespeichert: Zeilen, Spalten und Prüfstatus bleiben (Task 3 und 5).
- Handeingabe der ID mit `#`, Leerzeichen, Umlauten oder führender Ziffer ergibt eine gültige ID (Task 1).
- Dieselbe Frage in zwei FAQ-Elementen: eindeutige IDs, im JSON-LD dieselben wie im HTML (Task 4).
- Getarntes `javascript:` (Entitäten, Leerzeichen, Großschreibung, Insert-Tag-Ergebnis) wird nie zum Link (Task 2 und 4).
- Nach Verschieben, Kopieren, Löschen und in neuen Zeilen stimmen Feldnamen, Reihenfolge und Link-Auswahl, auch bei „Mehrere bearbeiten“ (Task 5 und 6).

---

### Task 1: Regeln für die CSS-ID

**Files:**
- Create: `src/Anchor/Anchors.php`, `src/Anchor/AnchorSet.php`
- Test: `tests/Anchor/AnchorsTest.php`

**Interfaces:**
- Produces: `Anchors::__construct(Contao\CoreBundle\Slug\Slug $slug)` (in `config/services.yaml`: `$slug: '@contao.slug'`), `sanitize(string $input): string`, `fromLabel(string $label, string $fallback): string`; `AnchorSet::claim(string $anchor): string`

- [ ] **Step 1: Failing test schreiben.** `Slug` wird gemockt; `generate` liefert `mb_strtolower` mit `[^a-z0-9]+` → `-`, getrimmt. Der Test prüft außerdem, dass `generate` mit `['locale' => 'de', 'validChars' => 'a-z0-9']` aufgerufen wird.

```php
self::assertSame('was-kostet', $anchors->sanitize(' #was kostet '));
self::assertSame('Ueber-uns_2', $anchors->sanitize('Über uns_2'));
self::assertSame('id-2026-preise', $anchors->sanitize('2026 Preise'));
self::assertSame('a-b', $anchors->sanitize('a"><b'));
self::assertSame('', $anchors->sanitize(' ?! '));
self::assertSame(80, strlen($anchors->sanitize(str_repeat('a', 200))));
self::assertSame('was-kostet-das', $anchors->fromLabel('Was kostet das?', 'frage'));
self::assertSame('frage', $anchors->fromLabel('???', 'frage'));
self::assertSame('id-2014', $anchors->fromLabel('2014', 'fakt'));
self::assertSame(str_repeat('wort-', 15) . 'wort', $anchors->fromLabel(str_repeat('wort ', 30), 'frage'));

$set = new AnchorSet();
self::assertSame(['a', 'a-2', 'a-3', 'a-2-2'], [$set->claim('a'), $set->claim('a'), $set->claim('a'), $set->claim('a-2')]);
```

- [ ] **Step 2:** `vendor/bin/phpunit tests/Anchor` → FAIL, Klassen fehlen.
- [ ] **Step 3: Implementieren.** `sanitize`: trimmen, `ä ö ü Ä Ö Ü ß` umschreiben (`ae oe ue Ae Oe Ue ss`), Folgen anderer Zeichen als `A-Za-z0-9_-` zu `-`, `-` an den Rändern entfernen, bei Bedarf `id-` voranstellen, auf 80 kürzen und `-` am Ende entfernen; Groß- und Kleinschreibung bleibt. `fromLabel`: Slug erzeugen, bei mehr als 80 Zeichen am letzten vollständigen Wort kürzen, dann `sanitize`, leer → `$fallback`.
- [ ] **Step 4:** `vendor/bin/phpunit tests/Anchor` → PASS.
- [ ] **Step 5:** Commit `Add the rules for row anchors`.

### Task 2: Linkziele und Zeilen

**Files:**
- Create: `src/Link/LinkTarget.php`, `src/Rows/RowType.php`, `src/Rows/RowsResult.php`, `src/Rows/RowsNormalizer.php`
- Test: `tests/Link/LinkTargetTest.php`, `tests/Rows/RowsNormalizerTest.php`

**Interfaces:**
- Consumes: `Anchors`, `AnchorSet` aus Task 1; `PlainText::decode()`
- Produces: `LinkTarget::isAllowed(string $value): bool` (bereits dekodierter Wert); `enum RowType: string { Faq = 'faq'; Fact = 'fact'; Source = 'source' }` mit `fallbackAnchor(): string`; `RowsResult` mit `array $rows`, `array $errors`; `RowsNormalizer::__construct(Anchors $anchors)`, `normalise(array $posted, RowType $type, bool $inputEncoded): RowsResult`, öffentlich im Container

- [ ] **Step 1: Failing tests schreiben.**

```php
foreach (['', 'https://example.com', 'HTTP://example.com', 'mailto:a@example.com', 'tel:+49401', 'files/a.pdf', '/de/seite', '#anker', '{{link_url::12}}'] as $ok) {
    self::assertTrue(LinkTarget::isAllowed($ok), $ok);
}
foreach (['javascript:alert(1)', 'JavaScript:alert(1)', " java\tscript:alert(1)", "\x01javascript:x", 'data:text/html,x', 'vbscript:x', 'file:///etc/passwd'] as $bad) {
    self::assertFalse(LinkTarget::isAllowed($bad), $bad);
}

$result = $normalizer->normalise([
    ['label' => ' Erste? ', 'value' => " Zeile 1\nZeile 2 ", 'anchor' => ''],
    ['label' => '', 'value' => '', 'anchor' => 'nur-id'],
    ['label' => 'Erste?', 'value' => 'b', 'anchor' => ''],
    ['label' => 'Dritte', 'value' => '', 'anchor' => '#Mein Anker'],
], RowType::Faq, false);
self::assertSame([
    ['value' => "Zeile 1\nZeile 2", 'label' => 'Erste?', 'anchor' => 'erste'],
    ['value' => 'b', 'label' => 'Erste?', 'anchor' => 'erste-2'],
    ['value' => '', 'label' => 'Dritte', 'anchor' => 'Mein-Anker'],
], $result->rows);
self::assertSame([], $result->errors);

self::assertSame('quelle', $normalizer->normalise([['label' => '', 'value' => 'https://example.com']], RowType::Source, false)->rows[0]['anchor']);
self::assertSame(['link_scheme'], $normalizer->normalise([['label' => 'x', 'value' => 'javascript&#58;alert&#40;1&#41;']], RowType::Source, true)->errors);
self::assertSame([], $normalizer->normalise([['label' => 'x', 'value' => 'javascript:ist hier Text']], RowType::Fact, false)->errors);
```

Der Slug-Mock ist derselbe wie in Task 1. Nicht-Arrays und nicht-skalare Werte im Eingang werden übergangen (`[null, 'x', ['label' => ['a'], 'value' => 'b']]` → eine Zeile mit leerer Bezeichnung).

- [ ] **Step 2:** `vendor/bin/phpunit tests/Link tests/Rows` → FAIL.
- [ ] **Step 3: Implementieren.** `isAllowed`: Zeichen `\x00-\x20` entfernen; passt `^([a-z][a-z0-9+.\-]*):` (ohne Groß-/Kleinschreibung), muss das Schema erlaubt sein. `normalise`: Werte trimmen, Zeilen ohne `label` und `value` verwerfen, ID aus `sanitize(anchor)`, sonst `fromLabel(PlainText::decode(label), fallback)`, je Aufruf ein `AnchorSet`; nur bei `RowType::Source` den dekodierten Wert mit `isAllowed` prüfen, Fehlerschlüssel `link_scheme`. Handeingaben werden vor erzeugten IDs beansprucht.
- [ ] **Step 4:** Zusätzlicher Test zur letzten Regel: `[['label' => 'A', 'value' => '1'], ['label' => 'B', 'value' => '2', 'anchor' => 'a']]` ergibt die IDs `a-2` und `a`. Dann `vendor/bin/phpunit` → PASS.
- [ ] **Step 5:** Commit `Normalise rows and check link targets`.

### Task 3: Fingerabdruck ohne CSS-ID

**Files:**
- Modify: `src/Review/Fingerprint.php`
- Test: `tests/Review/FingerprintTest.php`

**Interfaces:**
- Produces: `Fingerprint::of()` unverändert in der Signatur; `anchor` in den Zeilen von `coreFacts`, `sources` und `groundingPageItems` zählt nicht

- [ ] **Step 1:** Vor jeder Änderung den heutigen Wert für feste Zeilen ohne `anchor` ausgeben (Eintrag mit `title`, `coreFacts`, `sources`, ein Element mit `groundingPageItems`) und als Literal in `testRowsWithoutAnchorKeepTheirFingerprint` festschreiben. Test läuft → PASS.
- [ ] **Step 2: Failing test** `testAnchorDoesNotChangeTheFingerprint`: gleiche Daten mit `anchor` in allen drei Feldern (auch leerer String) ergeben denselben Wert; `testRowContentStillCounts`: geänderter `value` neben `anchor` ergibt einen anderen. Außerdem gilt: ein Element mit eigenem Feld `anchor` außerhalb dieser Listen zählt weiterhin.
- [ ] **Step 3:** `vendor/bin/phpunit tests/Review` → FAIL im ersten neuen Test.
- [ ] **Step 4: Implementieren:** `anchor` aus den deserialisierten Zeilen genau dieser drei Felder entfernen, bevor `normalise` läuft. Keine rekursiven First-Class-Callables (JIT-Absturz unter PHP 8.3).
- [ ] **Step 5:** `vendor/bin/phpunit` → PASS. Commit `Leave row anchors out of the fingerprint`.

### Task 4: Ausgabe

**Files:**
- Create: `src/Anchor/PageAnchors.php`, `src/Link/ResolvedLink.php`, `src/Link/LinkResolver.php`
- Modify: `src/Util/JsonLdBuilder.php`, `src/Controller/FrontendModule/GroundingPageReaderController.php`, `src/Controller/ContentElement/GroundingPageFaqController.php`, `src/Check/CheckContextFactory.php`, `contao/templates/frontend_module/grounding_page_reader.html.twig`, `contao/templates/content_element/grounding_page_faq.html.twig`
- Test: `tests/Anchor/PageAnchorsTest.php`, `tests/Link/LinkResolverTest.php`, `tests/Util/JsonLdBuilderTest.php`, `tests/acceptance/seed.php`, `tests/acceptance/frontend.php`

**Interfaces:**
- Consumes: Task 1 und 2
- Produces: `PageAnchors::__construct(RequestStack $requestStack, Anchors $anchors)`, `assign(string $key, array $rows, RowType $type, bool $inputEncoded): array` (dieselben Zeilen mit gefülltem `anchor`; je Schlüssel und Hauptrequest einmal berechnet, ein gemeinsames `AnchorSet` je Request, innerhalb eines Aufrufs gespeicherte IDs vor erzeugten); `ResolvedLink{string $href, string $absolute, bool $external}`; `LinkResolver::resolve(string $stored, bool $inputEncoded): ?ResolvedLink`; `JsonLdBuilder::pageProperties(int|null $modified, array $citations): array` mit `list<array{name: string, url: string}>`; `buildFaqPage()` setzt `url` auf `<canonical ohne Fragment>#<anchor>`, wenn die Zeile eine ID hat

- [ ] **Step 1: Failing unit tests.** `PageAnchors`: zwei Schlüssel mit gleicher Frage → `x`, `x-2`; zweiter Aufruf desselben Schlüssels → gleiche IDs; vorhandene ID bleibt; ohne Request kein Fehler. `LinkResolver` (Insert-Tag-Parser, `PageModel`- und `FilesModel`-Adapter gemockt, Request `https://example.com`):

| gespeichert | href | absolute | external |
|---|---|---|---|
| `https://other.test/a?b=1&c=2` | gleich | gleich | ja |
| `https://example.com/a` | gleich | gleich | nein |
| `files/a.pdf` | `/files/a.pdf` | `https://example.com/files/a.pdf` | nein |
| `mailto:a@example.com` | gleich | gleich | nein |
| `{{link_url::12}}`, Parser liefert `/de/a?x=1&amp;y=2` | `/de/a?x=1&y=2` | mit Host davor | nein |

`null` bei: leerem Wert, leerem Parser-Ergebnis, Parser-Ergebnis `javascript:x`, `{{link_url::12}}` auf eine unveröffentlichte oder zeitlich nicht sichtbare Seite, `{{file::…}}` ohne Datei, übrig gebliebenem `{{`. `pageProperties(1793660400, [['name' => 'R', 'url' => 'https://example.com/r']])` liefert `citation`; ohne Quellen kein `citation`. Bestehende Tests auf die neue Signatur umstellen.

- [ ] **Step 2:** `vendor/bin/phpunit` → FAIL.
- [ ] **Step 3: Dienste implementieren.** Parser: `contao.insert_tag.parser`, `replaceInline()`, danach `html_entity_decode`. Seitenprüfung nur für `link_url`, `link`, `article_url` ist ausgenommen. Relative Ziele bekommen den Basispfad des Requests und `/`.
- [ ] **Step 4: Abnahmetest erweitern**; vorhandene Prüfungen auf `<dt>` ohne Attribute in `frontend.php` und `backend.php` auf die IDs umstellen (`seed.php`: Seite `ziel` veröffentlicht, `versteckt` unveröffentlicht; Eintrag 1 bekommt Quellen `{{link_url::<ziel>}}`, `{{link_url::<versteckt>}}` mit Titel `Verborgen`, `javascript:alert(1)` mit Titel `Böse`, FAQ-Antwort mit Zeilenumbruch und ein zweites FAQ-Element mit derselben Frage):

```php
check('anchors: facts, questions and sources', $reader->contains('<dt id="sitz">') && $reader->contains('<dt id="was-ist-das">') && $reader->contains('<li id="jahresbericht">'));
check('anchors: unique across elements', $reader->contains('<dt id="was-ist-das-2">'));
check('anchors: FAQ json-ld matches', [$url . '#was-ist-das', $url . '#was-ist-das-2'] === array_column(nodeOfType($nodes, 'FAQPage')['mainEntity'], 'url'));
check('faq: line breaks', 1 === preg_match('~Zeile eins<br ?/?>\s*Zeile zwei &amp; mehr~', $reader->body));
check('sources: internal link in the same window', 1 === preg_match('~<a href="/[^"]*ziel[^"]*">Intern</a>~', $reader->body));
check('sources: external link in a new window', 1 === preg_match('~<a href="https://example.com/report" rel="noreferrer noopener" target="_blank">~', $reader->body));
check('sources: hidden page without link', 1 === preg_match('~<li id="verborgen">\s*Verborgen\s*</li>~', $reader->body));
check('sources: no script link', !$reader->contains('javascript:') && $reader->contains('Böse'));
check('sources: no raw insert tag', !$reader->contains('{{') && !$reader->contains('&#123;'));
```

dazu: `citation` enthält die absolute Adresse von `ziel` und keine für `Verborgen` oder `Böse`; Prüfergebnis P-12 im Eintragsformular ist „erfüllt“, wenn alle Quellen auf Webadressen oder erreichbare Seiten zeigen.

- [ ] **Step 5: Controller und Templates umsetzen.** Reihenfolge im Reader: IDs für `facts.<id>`, dann Inhaltselemente rendern, FAQ-Zeilen über `content.<elementId>`, zuletzt `sources.<id>`. Quellen an das Template: `label`, `value` (fertige Adresse oder `''`), `external`, `anchor`; Quellen ohne Ziel und ohne Titel entfallen. Antwort mit `nl2br`, ohne doppelte Kodierung. `CheckContextFactory` ersetzt nur für die Prüfungen den Wert jeder Quelle durch `absolute` (sonst `''`).
- [ ] **Step 6:** Unit, PHPStan, CS und `run.sh "5.7.*"` → alles ohne Fehler. Commit `Link to single rows and resolve source links`.

### Task 5: Eingabefeld

**Files:**
- Create: `src/Widget/RowsWidget.php`, `public/rows.js`, `public/rows.css`
- Modify: `contao/config/config.php` (`$GLOBALS['BE_FFL']['groundingPageRows']`), `contao/dca/tl_content.php`, `contao/dca/tl_grounding_page.php`, `contao/languages/{de,en}/default.php`, `…/tl_content.php`, `…/tl_grounding_page.php`
- Test: `tests/acceptance/backend.php`, `tests/acceptance/review.php`

**Interfaces:**
- Consumes: `RowsNormalizer`, `RowType`, `PlainText::isInputEncoded()`
- Produces: Widget `groundingPageRows` mit `eval['rowType']` `faq|fact|source`; Felder `<name>[<i>][label|value|anchor]`, Markierungen `data-gp-rows`, `data-gp-row`, `data-gp-key`, `data-gp-command="up|down|copy|delete|add"`, `data-gp-picker`

- [ ] **Step 1: Failing Abnahmeprüfungen** (`backend.php`; Helfer lesen die Spalte aus der Datenbank):
  - Formular von Element 11: `textarea[@name="groundingPageItems[0][value]"]`, `input[@name="groundingPageItems[0][anchor]"]`, Beschriftungen „Frage“, „Antwort“, „CSS-ID“
  - Eintragsformular: Link-Auswahl `a[@data-gp-picker]` nur bei Quellen, `href` enthält `_contao/picker` oder `contao/picker`
  - `/bundles/groundingpage/rows.js` und `rows.css` liefern 200
  - Speichern mit zwei gleichen Fragen und leerer ID → gespeicherte IDs `neue-frage`, `neue-frage-2`
  - Speichern mit umformulierter Frage und vorhandener ID → ID bleibt
  - Speichern mit `javascript:alert(1)` als Quelle → Fehlermeldung, Spalte unverändert
  - Insert-Tag `{{link_url::1}}` wird unverändert gespeichert
  - Eintrag 50 (`review.php`): nach Prüfung Eintrag und Element ohne Änderung speichern → Spalten enthalten `anchor`, Hinweis bleibt; nur die ID ändern → Hinweis bleibt
  - „Mehrere bearbeiten“ für zwei FAQ-Elemente speichert beide Zeilenlisten getrennt
- [ ] **Step 2:** `run.sh "5.7.*"` → genau die neuen Prüfungen FAIL.
- [ ] **Step 3: Widget implementieren.** `$blnSubmitInput = true`, `$strTemplate = 'be_widget'`. `validate()`: `getPost($this->strName)`, `validator()`, `normalise()`; Fehlertext `ERR.groundingPageLinkScheme`; ohne Fehler `varValue = rows`. `generate()`: HTML wie in der Spec (Frage und Attribut als `tl_text`, Antwort als `tl_textarea` mit 5 Zeilen, ID mit Hinweis „leer = automatisch“), Werte mit `specialcharsValue`, immer mindestens eine Zeile, Picker-URL aus `contao.picker.builder->getUrl('link')`, nur wenn `supportsContext('link')`; Assets über `TL_JAVASCRIPT` und `TL_CSS`. DCA: `inputType` der drei Felder ersetzen, `sql` unverändert.
- [ ] **Step 4: JavaScript.** Ein einziger delegierter `click`-Listener auf `document`, gegen doppeltes Binden gesichert (Turbo). Nach jeder Änderung `name`, `id` und `label[for]` aller Zeilen neu nummerieren. Kopieren übernimmt die aktuellen Feldwerte und leert die ID; Löschen der letzten Zeile leert sie nur. Picker: `Backend.openModalSelector({id: 'tl_listing', title, url: href + '&value=' + encodeURIComponent(wert), callback})`, Ergebnis in das Linkfeld derselben Zeile, danach `change` auslösen. CSS: volle Breite, Antwortfeld mindestens 7em hoch, Abstand und Trennlinie zwischen Zeilen, Farben nur aus Contao-Variablen.
- [ ] **Step 5:** `run.sh "5.7.*"` → ohne Fehler; Unit, PHPStan, CS → ohne Fehler. Commit `Add the row input for questions, facts and sources`.

### Task 6: Dokumentation und Prüfung im Browser

**Files:**
- Modify: `README.md`, `CHANGELOG.md` (`[0.2.2] – <Datum>`)

- [ ] **Step 1: README:** Eingabefeld, CSS-ID und Verlinkung mit `…/seite#id`, erlaubte Linkziele; bekannte Grenzen: Veröffentlichung wird nur bei Seitenlinks geprüft, geänderte Adresse der Zielseite lässt die Faktenprüfung gültig, eigene Templates brauchen `id="{{ …anchor }}"`, nach dem Update `contao-console assets:install`, falls Contao Manager das nicht ausführt. CHANGELOG-Eintrag.
- [ ] **Step 2: Browser** unter 5.3, 5.7 und 6.0, je für alle drei Felder: hinzufügen, kopieren, verschieben, löschen, letzte Zeile löschen, speichern und Reihenfolge prüfen; Link-Auswahl in vorhandener und neuer Zeile, einmal mit Seite, einmal mit Datei; erneute Navigation im Backend ohne doppelte Aktionen; Handybreite ohne waagerechtes Scrollen; keine Konsolenfehler.
- [ ] **Step 3:** Matrix (5.3, 5.7 unter PHP 8.3 und 8.4, 6.0 unter PHP 8.4) → ohne Fehler.
- [ ] **Step 4:** Commit `Document row input, anchors and source links`.
