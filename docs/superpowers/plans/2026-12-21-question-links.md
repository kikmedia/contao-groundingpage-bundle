# Element „Grounding-Page-Fragen“ – Umsetzungsplan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Ein Inhaltselement verlinkt ausgewählte Fragen von Grounding Pages, mit optionalem eigenem Linktext.

**Architecture:** Die Vergabe der IDs und das Ablaufen der Inhaltselemente wandern aus Reader und `PageAnchors` in gemeinsam genutzte Klassen. Ein Katalog liefert dem Zeileneditor die wählbaren Fragen, ein zweiter Dienst rechnet beim Ausgeben die IDs der Leserseite nach.

**Tech Stack:** PHP 8.3, Contao 5.3 bis 6.0, Symfony, Twig, JavaScript ohne Bibliotheken, PHPUnit 11.

**Spec:** `docs/superpowers/specs/2026-12-21-question-links-design.md`

## Global Constraints

- Contao 5.3 bis 6.0, PHP ab 8.3; neue Spalte nur `tl_content.groundingPageQuestions`
- Keine Kommentare im Code; keine fremden JavaScript-Bibliotheken
- Element `grounding_page_questions`, Zeilenart `question`, Zeile `['value' => '<ElementID>:<Schlüssel>', 'label' => <Linktext>]`
- Schlüssel: die ID der Zeile innerhalb ihres FAQ-Elements (gespeicherte CSS-ID, sonst aus der Frage gebildet)
- Kein JSON-LD, keine Antworten
- Texte deutsch und englisch; keine internen Pfade oder Domains im Repository
- Prüfbefehle: `vendor/bin/phpunit`, `vendor/bin/phpstan analyse`, `vendor/bin/php-cs-fixer fix --dry-run --diff`, Abnahme auf 5.3 und 6.0

## Review Focus

- Zwei FAQ-Elemente mit derselben ID: Der Link muss die angehängte Zahl der Leserseite tragen.
- Unverändertes Speichern durch einen Redakteur mit fremden Zeilen: nichts geht verloren.
- Gefälschte Formulardaten mit fremder Referenz: werden abgelehnt.
- Gelöschtes Element, gelöschter Eintrag, Archiv ohne Weiterleitungsseite: keine Fehlerseite, kein Link.
- „Zeile kopieren“ im Browser ohne ID-Feld: kein JavaScript-Fehler.

---

### Task 1: IDs und Elementbaum gemeinsam nutzbar machen

**Files:** Modify `src/Anchor/Anchors.php`, `src/Anchor/PageAnchors.php`, `src/Controller/FrontendModule/GroundingPageReaderController.php`; Create `src/Content/ElementTree.php`; Test `tests/Anchor/AnchorsTest.php`

**Produces:**
- `Anchors::claim(AnchorSet $set, array $rows, RowType $type, bool $inputEncoded): array` (Index => ID)
- `ElementTree::of(Collection|null $elements, bool $visible = true): array` (Liste von `[ContentModel, bool]`, Vorordnung)
- `GroundingPageReaderController::extractFacts(mixed $raw): array` (statisch)

- [x] Test `testClaimsStoredAnchorsBeforeGeneratedOnesInAGivenSet`: Zeilen `[A]`, `[B, anchor a]` → `['a-2', 'a']`; vorher belegtes `a` im Set → `['a-3', 'a-2']`
- [x] Rot, umsetzen, `vendor/bin/phpunit` grün, Commit

### Task 2: Zeilenart „Frage“

**Files:** Modify `src/Rows/RowType.php`, `src/Rows/RowsNormalizer.php`; Test `tests/Rows/RowsNormalizerTest.php`

**Produces:** `RowType::Question`; `RowsNormalizer::normalise()` liefert für sie nur `value` und `label`

- [x] Test: `[' Kurz ', '11:was-ist-das']` bleibt getrimmt; leere Auswahl und `value` ohne Muster `^\d+:[A-Za-z0-9_-]+$` entfallen; kein `anchor`
- [x] Rot, umsetzen, grün, Commit

### Task 3: Katalog der wählbaren Fragen

**Files:** Create `src/Question/QuestionCatalog.php`; Test `tests/Question/QuestionCatalogTest.php`

**Consumes:** `Anchors::claim`, `EntryContentLoader::load(int)`

**Produces:** `QuestionCatalog::options(): array` (Gruppenname => [Referenz => Frage als Klartext])

- [x] Tests: nur Archive mit `jumpTo` und `EDIT_ARCHIVE`; Fragen aus verschachtelten Elementen; unveröffentlichter Eintrag mit Zusatz `MSC.grounding_page_unpublished`; Zeilen ohne Antwort fehlen; Schlüssel wie gespeicherte CSS-ID, sonst gebildet
- [x] Rot, umsetzen, grün, Commit

### Task 4: Eingabe im Backend

**Files:** Modify `src/Widget/RowsWidget.php`, `public/rows.js`, `public/rows.css`, `contao/dca/tl_content.php`, `contao/languages/{de,en}/{default,tl_content}.php`, `config/services.yaml`, `tests/acceptance/{seed,check}.php`; Create `tests/acceptance/questions.php`

**Consumes:** `QuestionCatalog::options()`

- [x] Abnahme: Administrator sieht `<optgroup>` je Eintrag; Redakteur sieht keine fremden Fragen oder Titel; gewählte fremde Referenz steht als „nicht wählbar (Referenz)“ da und übersteht unverändertes Speichern; eine neu eingeschmuggelte fremde Referenz wird nicht gespeichert; Linktext wird gespeichert
- [x] Rot, umsetzen: `<select class="tl_select">` mit Leeroption; Server lehnt Werte ab, die weder im Katalog noch schon gespeichert sind (Fehler `question_unknown`); ohne Archiv mit Weiterleitungsseite ein Hinweistext; `rows.js` kommt ohne ID-Feld aus
- [x] Grün, Commit

### Task 5: Ausgabe

**Files:** Create `src/Question/QuestionLinks.php`, `src/Controller/ContentElement/GroundingPageQuestionsController.php`, `contao/templates/content_element/grounding_page_questions.html.twig`; Modify `tests/acceptance/{seed,questions}.php`

**Consumes:** `Anchors::claim`, `ElementTree::of`, `extractFacts`, `GroundingPageFaqController::extractItems`, `ReaderPageAccess::isAccessible`, `EntryUrl`

**Produces:** `QuestionLinks::resolve(array $rows, bool $inputEncoded): array{links: list<array{href: string, title: string}>, tags: list<string>}`

- [x] Abnahme auf einer normalen Seite: eigener Linktext; Wortlaut ohne Linktext; `#was-ist-das-2` für das zweite Element; Frage aus Elementgruppe; keine Links für versteckte, geschützte, unveröffentlichte, gelöschte Ziele und geschützte Leserseite; `noindex`-Leserseite bleibt; jedes `href` trifft eine ID der Leserseite; Element ohne gültige Frage erscheint samt Überschrift nicht
- [x] Rot, umsetzen, grün, Commit

### Task 6: Dokumentation und Abschluss

**Files:** Modify `README.md`, `CHANGELOG.md`

- [x] README-Abschnitt unter „Fakten, Quellen und FAQ eingeben“, CHANGELOG `[Unreleased]`
- [x] Alle Prüfbefehle, Durchsicht des gesamten Diffs, Push, Pull Request, Auto-fix
