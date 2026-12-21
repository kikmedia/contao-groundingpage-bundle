<?php

declare(strict_types=1);

$visitor = new Browser();
$db = database();

$page = $visitor->get('/angebot');
check('questions: page', 200 === $page->status, "HTTP $page->status");
preg_match_all('~<li><a href="([^"]*)">([^<]*)</a></li>~', $page->body, $found);
$links = array_combine($found[1], array_map(static fn (string $title): string => html_entity_decode($title, ENT_QUOTES | ENT_HTML5), $found[2]));
check('questions: chosen, visible and in order', [
    '/fakt/velonova#was-ist-das' => 'Kurz gefragt',
    '/fakt/velonova#was-ist-das-2' => 'Was ist das?',
    '/fakt/nachbar#verschachtelt' => 'Verschachtelt?',
    '/nofakt/unsichtbar#noindexfrage' => 'Noindexfrage?',
    '/nofakt/doppelt#gleiche-frage' => 'Gleiche Frage?',
    '/nofakt/doppelt#zweite-2' => 'Zweite?',
] === $links, json_encode($links));
check('questions: headline', $page->contains('Häufige Fragen'));
check('questions: nothing left shows nothing', !$page->contains('Nichts da'));
check('questions: no structured data', !in_array('FAQPage', array_column(linkedData($page->body), '@type'), true) && !$page->contains('Antwort.'));

foreach (array_keys($links) as $link) {
    [$path, $fragment] = explode('#', $link, 2);
    check("questions: $link meets its row", $visitor->get($path)->contains('id="' . $fragment . '"'));
}

$page = $visitor->get('/nofakt/doppelt');
preg_match_all('~\sid="([^"]*)"~', $page->body, $ids);
$twice = array_keys(array_filter(array_count_values($ids[1]), static fn (int $number): bool => $number > 1));
check('anchors: every ID once, despite alias and article elements', 200 === $page->status && [] === $twice, implode(' ', $twice));
preg_match_all('~<dt id="([^"]*)">[^<]*</dt>\s*<dd>([^<]*)</dd>~', $page->body, $rows);
$answers = array_combine($rows[1], $rows[2]);
check('questions: links lead to the own answer', 'Eigene Antwort.' === ($answers['gleiche-frage'] ?? '') && 'Zweite Antwort.' === ($answers['zweite-2'] ?? ''), json_encode($answers));

$db->exec('UPDATE tl_grounding_page_archive SET jumpTo=21 WHERE id=5');
$page = $visitor->get('/angebot');
check('questions: a target without address drops only its link', 200 === $page->status && $page->contains('href="/fakt/velonova#was-ist-das"') && !$page->contains('noindexfrage'), "HTTP $page->status");
$db->exec('UPDATE tl_grounding_page_archive SET jumpTo=8 WHERE id=5');

$db->exec('UPDATE tl_grounding_page_archive SET jumpTo=21 WHERE id IN (1, 5)');
foreach (['/sitemap.xml' => 'sitemap', '/fakten' => 'list', '/fakt/velonova' => 'related entries'] as $path => $name) {
    $unreachable = (new Browser())->get($path . '?target=none');
    check("questions: a redirect page without address does not break the $name", 200 === $unreachable->status, "HTTP $unreachable->status");
}
$db->exec('UPDATE tl_grounding_page_archive SET jumpTo=3 WHERE id=1');
$db->exec('UPDATE tl_grounding_page_archive SET jumpTo=8 WHERE id=5');

$admin = new Browser();
$editor = new Browser();
$admin->login('gp-admin', env('ACCEPTANCE_PASSWORD'));
$editor->login('gp-editor', env('ACCEPTANCE_PASSWORD'));

$form = '/contao?do=grounding_page&table=tl_content&act=edit&id=82';
$select = '//select[@name="groundingPageQuestions[%d][value]"]';
$values = static fn (string $html, int $row): array => array_map(
    static fn (DOMElement $option): string => $option->getAttribute('value'),
    iterator_to_array(xpath($html)->query(sprintf($select, $row) . '//option'))
);
$selected = static function (string $html, int $row) use ($select): array {
    $option = xpath($html)->query(sprintf($select, $row) . '//option[@selected]')->item(0);

    return [$option?->getAttribute('value'), trim($option?->textContent ?? '')];
};
$stored = static function () use ($db): array {
    $value = (string) $db->query('SELECT groundingPageQuestions FROM tl_content WHERE id=82')->fetchColumn();

    return array_map(
        static fn (array $row): array => [$row['value'], $row['label']],
        (array) unserialize($value ?: 'a:0:{}', ['allowed_classes' => false])
    );
};
$before = $stored();

$html = $admin->get($form)->body;
$groups = array_map(static fn (DOMElement $group): string => $group->getAttribute('label'), iterator_to_array(xpath($html)->query(sprintf($select, 0) . '/optgroup')));
check('questions: form groups by entry', in_array('VeloNova', $groups, true) && in_array('Mitgliederwissen', $groups, true) && in_array('Entwurf (unveröffentlicht)', $groups, true), implode(', ', $groups));
check('questions: only archives with a target page', !in_array('78:ohne-zielseite', $values($html, 0), true) && in_array('76:mitgliederfrage', $values($html, 0), true), implode(' ', $values($html, 0)));
check('questions: link text field, no CSS ID', 1 === xpath($html)->query('//input[@name="groundingPageQuestions[0][label]"][@value="Kurz gefragt"]')->length && 0 === xpath($html)->query('//input[@name="groundingPageQuestions[0][anchor]"]')->length);

$html = $editor->get($form)->body;
check('questions: editor sees no foreign entries', str_contains($html, 'Kurz gefragt') && !str_contains($html, 'Mitgliederwissen') && !str_contains($html, 'Mitgliederfrage') && !str_contains($html, 'Noindexfrage'));
[$value, $label] = $selected($html, 1);
check('questions: a chosen foreign question stays as reference', '76:mitgliederfrage' === $value && str_contains($label, '76:mitgliederfrage'), "$value $label");

$saved = submit($editor, $form, []);
check('questions: unchanged saving keeps every row', 200 === $saved->status && $before === $stored(), json_encode($stored()));
submit($editor, $form, ['groundingPageQuestions' => [['value' => '77:noindexfrage', 'label' => '']]]);
check('questions: a foreign question cannot be added', $before === $stored(), json_encode($stored()));
submit($editor, $form, ['groundingPageQuestions' => [['value' => '13:was-ist-das', 'label' => 'Neu'], ['value' => '76:mitgliederfrage', 'label' => ''], ['value' => '', 'label' => 'leer']]]);
check('questions: an editor can change the own rows', [['13:was-ist-das', 'Neu'], ['76:mitgliederfrage', '']] === $stored(), json_encode($stored()));

$show = linkTo($admin->get('/contao?do=grounding_page&table=tl_content&id=2')->body, ['act=show', 'id=82']);
$details = null === $show ? '' : $admin->get($show)->body;
check('questions: record details list the rows', str_contains($details, '13:was-ist-das') && 0 === preg_match('~>\s*Array\b|\bArray\s*<~', $details), (string) $show);

$db->exec('UPDATE tl_page SET includeCache=1, cache=3600 WHERE id=20');
$href = static function (): string {
    preg_match('~href="([^"]*)#noindexfrage"~', (new Browser())->get('/angebot')->body, $found);

    return $found[1] ?? '';
};
check('questions: cache: first request', '/nofakt/unsichtbar' === $href(), $href());
$db->exec('UPDATE tl_grounding_page_archive SET jumpTo=9 WHERE id=5');
check('questions: cache: the page is really cached', '/nofakt/unsichtbar' === $href(), $href());
$db->exec('UPDATE tl_grounding_page_archive SET jumpTo=8 WHERE id=5');
submit($admin, '/contao?do=grounding_page&act=edit&id=5', ['jumpTo' => '9']);
check('questions: cache: a new redirect page arrives', '/folgfakt/unsichtbar' === $href(), $href());
submit($admin, '/contao?do=grounding_page&act=edit&id=5', ['jumpTo' => '8']);
check('questions: cache: the old redirect page is back', '/nofakt/unsichtbar' === $href(), $href());
submit($admin, '/contao?do=page&act=edit&id=8', ['alias' => 'ohnefakt']);
check('questions: cache: a renamed redirect page arrives', '/ohnefakt/unsichtbar' === $href(), $href());
submit($admin, '/contao?do=page&act=edit&id=8', ['alias' => 'nofakt']);
$db->exec('UPDATE tl_page SET includeCache=0, cache=0 WHERE id=20');
