<?php

declare(strict_types=1);

function open(Browser $browser, string $label, string|null $url, string $expected): string
{
    if (null === $url) {
        check($label, false, 'link not found');

        return '';
    }

    $page = $browser->get($url);
    check($label, 200 === $page->status && $page->contains($expected), "HTTP $page->status, expected '$expected'");

    $text = strip_tags(preg_replace('~<(script|style)\b.*?</\1>~s', '', $page->body));
    preg_match_all('~\b(?:MOD|CTE|FMD|MSC|tl_[a-z_]+)\.[a-z_A-Z]+(?:\.[0-9])?\b~', $text, $keys);
    check("$label: no untranslated language key", [] === $keys[0], implode(', ', array_unique($keys[0])));

    return $page->body;
}

$admin = new Browser();
$visitor = new Browser();

$home = $admin->login('gp-admin', env('ACCEPTANCE_PASSWORD'));
check('admin: login', 200 === $home->status && $home->contains('do=grounding_page'), "HTTP $home->status");

$entryListUrl = '/contao?do=grounding_page&table=tl_grounding_page&id=1';

$archives = open($admin, 'admin: archive list', '/contao?do=grounding_page', 'Facts');
open($admin, 'admin: archive form', linkTo($archives, ['do=grounding_page', 'act=edit', 'id=1']), 'name="jumpTo"');
$entries = open($admin, 'admin: entry list', linkTo($archives, ['do=grounding_page', 'table=tl_grounding_page', 'id=1']), 'VeloNova');
check('admin: entry list shows entity type', 1 === preg_match('~VeloNova.{0,200}Organi[sz]ation~s', $entries));
$entryUrl = linkTo($entries, ['do=grounding_page', 'table=tl_grounding_page', 'act=edit', 'id=1']);
open($admin, 'admin: entry form', $entryUrl, 'name="definition"');
$elements = open($admin, 'admin: content element list', linkTo($entries, ['do=grounding_page', 'table=tl_content', 'id=1']), 'Was ist das?');
$faqUrl = linkTo($elements, ['do=grounding_page', 'act=edit', 'id=11']);
open($admin, 'admin: FAQ element form', $faqUrl, 'groundingPageItems');
open($admin, 'admin: module list', '/contao?do=themes&table=tl_module&id=1', 'grounding_page_list');
$groups = open($admin, 'admin: user group list', '/contao?do=group', 'Redaktion');
open($admin, 'admin: user group form', linkTo($groups, ['do=group', 'act=edit', 'id=1']), 'groundingPagep');

$sources = static function (array $targets): void {
    $rows = array_map(static fn (string $target): array => ['value' => $target, 'label' => 'Ziel'], $targets);
    database()->prepare('UPDATE tl_grounding_page SET sources=? WHERE id=2')->execute([serialize($rows)]);
};
$neighbourForm = '/contao?do=grounding_page&table=tl_grounding_page&act=edit&id=2';

$sources(['https://example.com/a', '{{link_url::4}}']);
$form = $admin->get($neighbourForm)->body;
check('checks: web and page sources pass', str_contains($form, 'name="definition"') && !str_contains($form, 'P-12:'));
$sources(['https://example.com/a', '{{link_url::5}}']);
check('checks: unreachable source is named', str_contains($admin->get($neighbourForm)->body, 'P-12:'));
$sources(['https://example.com/a', 'Handelsregister Hamburg HRB 123']);
check('checks: free text is no web source', str_contains($admin->get($neighbourForm)->body, 'P-12:'));
$sources(['https://example.com/a', 'example.org/bericht']);
check('checks: address without a scheme is no web source', str_contains($admin->get($neighbourForm)->body, 'P-12:'));

$column = static fn (string $query): string => (string) database()->query($query)->fetchColumn();
$rows = static fn (string $query): array => (array) unserialize($column($query) ?: 'a:0:{}', ['allowed_classes' => false]);
$content = static fn (array $list): array => array_map(static fn (array $row): array => [$row['label'], $row['value']], $list);
$factsQuery = 'SELECT coreFacts FROM tl_grounding_page WHERE id=1';
$sourcesQuery = 'SELECT sources FROM tl_grounding_page WHERE id=1';

$html = $admin->get($entryUrl)->body;
$form = xpath($html);
$count = static fn (string $query): int => $form->query($query)->length;
check('rows: facts and sources use the row input', 1 === $count('//input[@name="coreFacts[0][label]"]') && 1 === $count('//input[@name="coreFacts[0][value]"]') && 1 === $count('//input[@name="coreFacts[0][anchor]"]') && 1 === $count('//input[@name="sources[4][value]"]'));
check('rows: link picker only on sources', 5 === $count('//a[@data-gp-picker]') && 5 === $count('//div[@id="ctrl_sources"]//a[@data-gp-picker]'));
$picker = $form->query('//a[@data-gp-picker]')->item(0)?->getAttribute('href') ?? '';
check('rows: link picker opens the Contao picker', str_contains($picker, 'contao/picker') && 200 === $admin->get($picker . '&popup=1')->status, $picker);
check('rows: the picker window keeps its title', 5 === $count('//a[@data-gp-picker][@data-gp-title="Link auswählen"]'));
check('rows: help text is shown as text', !str_contains($html, 'als <dl>') && str_contains($html, 'als Liste und im JSON-LD'));
check('rows: script and style are part of the form', str_contains($html, 'bundles/groundingpage/rows.js') && str_contains($html, 'bundles/groundingpage/rows.css'));

foreach (['rows.js', 'rows.css'] as $asset) {
    $status = $visitor->get("/bundles/groundingpage/$asset")->status;
    check("rows: $asset is delivered", 200 === $status, "HTTP $status");
}

$facts = $rows($factsQuery);
$before = $column($sourcesQuery);
$saved = submit($admin, $entryUrl, []);
check('rows: script source is rejected', $saved->contains('Als Link erlaubt sind') && $before === $column($sourcesQuery), "HTTP $saved->status");

$allowed = array_values(array_filter($rows($sourcesQuery), static fn (array $row): bool => !str_starts_with($row['value'], 'javascript:')));
submit($admin, $entryUrl, ['sources' => $allowed]);
$stored = $rows($sourcesQuery);
check('rows: unchanged facts keep their content and get an anchor', $content($facts) === $content($rows($factsQuery)) && ['sitz'] === array_column($rows($factsQuery), 'anchor'), $column($factsQuery));
check('rows: sources keep their content and get anchors', $content($allowed) === $content($stored) && ['jahresbericht', 'intern', 'verborgen', 'logo'] === array_column($stored, 'anchor'), $column($sourcesQuery));
check('rows: insert tag is stored unchanged', '{{link_url::4}}' === ($stored[1]['value'] ?? ''), $stored[1]['value'] ?? '');

$show = linkTo($admin->get($entryListUrl)->body, ['act=show', 'id=1']);
$details = null === $show ? '' : $admin->get($show)->body;
check('rows: record details list the rows', str_contains($details, 'Jahresbericht') && 0 === preg_match('~>\s*Array\b|\bArray\s*<~', $details), (string) $show);

$saved = submit($admin, $entryUrl, ['title' => 'VeloNova Neu', 'alias' => '']);
check('admin: save entry and generate alias', 200 === $saved->status && $saved->contains('value="velonova-neu"'), "HTTP $saved->status");
$reader = $visitor->get('/fakt/velonova-neu');
check('admin: saved entry keeps facts, sources and related', $reader->contains('<dt id="sitz">Sitz</dt>') && $reader->contains('example.com/report') && $reader->contains('>Nachbar<'));
$form = $admin->get($entryUrl)->body;
check('admin: entry form has no old review field', str_contains($form, 'name="definition"') && !str_contains($form, 'name="lastReviewed"'));

$form = xpath($admin->get($faqUrl)->body);
$labels = array_map(static fn (DOMNode $node): string => trim($node->textContent), iterator_to_array($form->query('//div[@data-gp-rows]//label')));
check('rows: question, answer and CSS ID', 1 === $form->query('//textarea[@name="groundingPageItems[0][value]"]')->length && 1 === $form->query('//input[@name="groundingPageItems[0][anchor]"]')->length && ['Frage', 'Antwort', 'CSS-ID'] === array_slice($labels, 0, 3), implode(', ', $labels));

$itemsQuery = 'SELECT groundingPageItems FROM tl_content WHERE id=11';
$saved = submit($admin, $faqUrl, ['groundingPageItems' => [
    ['value' => 'Neue Antwort & mehr', 'label' => 'Neue Frage?', 'anchor' => ''],
    ['value' => '', 'label' => '', 'anchor' => 'leer'],
    ['value' => "Zeile A\r\nZeile B", 'label' => 'Neue Frage?', 'anchor' => ''],
]]);
$reader = $visitor->get('/fakt/velonova-neu');
check('admin: save FAQ element', 200 === $saved->status && $reader->contains('Neue Frage?') && $reader->contains('Neue Antwort &'), "HTTP $saved->status");
$stored = $rows($itemsQuery);
check('rows: anchors are generated and numbered', ['neue-frage', 'neue-frage-2'] === array_column($stored, 'anchor'), $column($itemsQuery));
check('rows: line breaks are stored', "Zeile A\nZeile B" === ($stored[1]['value'] ?? ''), json_encode($stored[1]['value'] ?? null));
submit($admin, $faqUrl, ['groundingPageItems' => [['value' => 'Neue Antwort & mehr', 'label' => 'Andere Worte?', 'anchor' => 'neue-frage']]]);
check('rows: a stored anchor survives a new wording', ['neue-frage'] === array_column($rows($itemsQuery), 'anchor') && 'Andere Worte?' === ($rows($itemsQuery)[0]['label'] ?? ''), $column($itemsQuery));

$show = linkTo($admin->get('/contao?do=grounding_page&table=tl_content&id=1')->body, ['act=show', 'id=11']);
$details = null === $show ? '' : $admin->get($show)->body;
check('rows: element details list the rows', str_contains($details, 'Andere Worte?') && 0 === preg_match('~>\s*Array\b|\bArray\s*<~', $details), (string) $show);

$list = $admin->get('/contao?do=grounding_page&table=tl_content&id=1')->body;
$select = linkTo($list, ['act=select']);
$post = static function (string|null $url, string $marker, array $data) use ($admin): Response {
    if (null === $url) {
        return new Response(0, '', '');
    }

    $source = $admin->get($url);
    $page = xpath($source->body);
    $form = $page->query("//form[.//input[@name=\"FORM_SUBMIT\"][@value=\"$marker\"]]")->item(0);

    if (null === $form) {
        return new Response(0, '', $source->url);
    }

    $pairs = [];

    foreach ($page->query('.//input[@type="hidden"]', $form) as $input) {
        $pairs[] = urlencode($input->getAttribute('name')) . '=' . urlencode($input->getAttribute('value'));
    }

    parse_str(implode('&', $pairs), $hidden);
    $data += $hidden;

    return $admin->post($form->getAttribute('action') ?: $source->url, $data);
};
$choice = $post($select, 'tl_select', ['IDS' => ['11', '13'], 'edit' => '']);
$all = $post($choice->url, 'tl_content_all', ['all_fields' => ['groundingPageItems'], 'save' => '']);
check('rows: editing several elements shows both lists', $all->contains('name="groundingPageItems_11[0][label]"') && $all->contains('name="groundingPageItems_13[0][label]"'), "HTTP $all->status");
submit($admin, $all->url, [
    'groundingPageItems_11' => [['value' => 'Elf', 'label' => 'Frage elf?', 'anchor' => '']],
    'groundingPageItems_13' => [['value' => 'Dreizehn', 'label' => 'Frage dreizehn?', 'anchor' => '']],
]);
$other = 'SELECT groundingPageItems FROM tl_content WHERE id=13';
check('rows: editing several elements saves each list', ['frage-elf'] === array_column($rows($itemsQuery), 'anchor') && ['frage-dreizehn'] === array_column($rows($other), 'anchor'), $column($itemsQuery) . ' ' . $column($other));

$saved = submit($admin, '/contao?do=themes&table=tl_module&act=edit&id=1', []);
check('admin: save list module', 200 === $saved->status && $saved->contains('grounding_page_archives'), "HTTP $saved->status");
$saved = submit($admin, '/contao?do=grounding_page&act=edit&id=1', ['title' => 'Facts neu']);
check('admin: save archive', 200 === $saved->status && $saved->contains('Facts neu'), "HTTP $saved->status");

$entries = $admin->get($entryListUrl)->body;
check('admin: can create archive', canCreate($admin->get('/contao?do=grounding_page')->body));
check('admin: can create entry', canCreate($entries));
check('admin: can delete entry', null !== linkTo($entries, ['act=delete', 'id=2']));

$toggle = linkTo($entries, ['act=toggle', 'field=published', 'id=2']);
check('admin: publish toggle', null !== $toggle);

if (null !== $toggle) {
    $admin->get($toggle);
    check('admin: toggle unpublishes entry', !$visitor->get('/fakten')->contains('Nachbar'));
}

$entries = $admin->get($entryListUrl)->body;
$clipboard = operate($admin, $entries, ['act=paste', 'mode=copy', 'id=1']) ?? operate($admin, $entries, ['act=copy', 'id=1']);
check('admin: copy operation', null !== $clipboard);

if (null !== $clipboard) {
    operate($admin, $clipboard->body, ['act=copy', 'mode=1', 'id=1']);
    $copied = $admin->get($entryListUrl)->body;
    check('admin: copy creates a second entry', substr_count($copied, 'VeloNova Neu') > substr_count($entries, 'VeloNova Neu'));
    check('admin: copy is not published', 1 === substr_count($visitor->get('/fakten')->body, '>VeloNova Neu<'));
    $reviewOfCopy = database()->query("SELECT lastReviewed FROM tl_grounding_page WHERE title LIKE 'VeloNova Neu%' ORDER BY id DESC LIMIT 1")->fetchColumn();
    check('admin: copy carries no review date', '' === $reviewOfCopy, var_export($reviewOfCopy, true));
}
