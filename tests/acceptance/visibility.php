<?php

declare(strict_types=1);

$editor = new Browser();
$admin = new Browser();
$db = database();

$editor->login('gp-editor', env('ACCEPTANCE_PASSWORD'));
$admin->login('gp-admin', env('ACCEPTANCE_PASSWORD'));

$grant = ['modules' => serialize(['grounding_page', 'themes']), 'themes' => serialize(['modules']), 'alexf' => serialize(['tl_grounding_page::title', 'tl_grounding_page::definition', 'tl_grounding_page::relatedPages', 'tl_module::name', 'tl_module::grounding_page_archives'])];

if (hasColumn($db, 'tl_user_group', 'frontendModules')) {
    $grant['frontendModules'] = serialize(['grounding_page_list', 'grounding_page_reader']);
}

if (hasColumn($db, 'tl_user_group', 'cud')) {
    $grant['cud'] = serialize(['tl_grounding_page::update', 'tl_module::update']);
}

$db->prepare('UPDATE tl_user_group SET ' . implode(',', array_map(static fn (string $column): string => "`$column`=?", array_keys($grant))) . ' WHERE id=1')->execute(array_values($grant));

$list = static function (string $table, int $id, string $field) use ($db): array {
    $value = (string) $db->query("SELECT `$field` FROM `$table` WHERE id=$id")->fetchColumn();
    $items = array_map('\strval', (array) unserialize($value ?: 'a:0:{}', ['allowed_classes' => false]));
    sort($items);

    return $items;
};
$offered = static function (string $html, string $name): array {
    $options = [];

    foreach (xpath($html)->query("//input[@type=\"checkbox\"][@name=\"{$name}[]\"]") as $input) {
        $label = xpath($html)->query('//label[@for="' . $input->getAttribute('id') . '"]')->item(0);
        $options[$input->getAttribute('value')] = trim($label?->textContent ?? '');
    }

    ksort($options);

    return $options;
};

$entryForm = '/contao?do=grounding_page&table=tl_grounding_page&act=edit&id=1';
$related = $list('tl_grounding_page', 1, 'relatedPages');

$options = $offered($admin->get($entryForm)->body, 'relatedPages');
check('selection: an administrator sees every related entry', 'Geheimsache' === ($options[20] ?? '') && 'Fremdeintrag' === ($options[21] ?? ''), json_encode($options));

$html = $editor->get($entryForm)->body;
$options = $offered($html, 'relatedPages');
check('selection: an editor keeps the own entries', isset($options[2], $options[3]), json_encode($options));
check('selection: no foreign entry titles for an editor', !str_contains($html, 'Geheimsache') && !str_contains($html, 'Fremdeintrag') && !str_contains($html, 'Mitgliederwissen') && !isset($options[20]) && !isset($options[62]), json_encode($options));
check('selection: chosen foreign entries stay as numbers', 'Eintrag aus anderem Archiv (ID 21)' === ($options[21] ?? '') && 'Eintrag aus anderem Archiv (ID 60)' === ($options[60] ?? ''), json_encode($options));

$saved = submit($editor, $entryForm, []);
check('selection: saving as an editor keeps foreign relations', 200 === $saved->status && $related === $list('tl_grounding_page', 1, 'relatedPages'), implode(',', $list('tl_grounding_page', 1, 'relatedPages')));
submit($editor, $entryForm, ['relatedPages' => ['2', '21']]);
check('selection: an editor can change the relations', ['2', '21'] === $list('tl_grounding_page', 1, 'relatedPages'), implode(',', $list('tl_grounding_page', 1, 'relatedPages')));
submit($editor, $entryForm, ['relatedPages' => ['2', '20']]);
check('selection: an editor cannot add a foreign entry', !in_array('20', $list('tl_grounding_page', 1, 'relatedPages'), true), implode(',', $list('tl_grounding_page', 1, 'relatedPages')));

$moduleForm = '/contao?do=themes&table=tl_module&act=edit&id=4';

$options = $offered($admin->get($moduleForm)->body, 'grounding_page_archives');
check('selection: an administrator sees every archive', 'Geheimarchiv' === ($options[2] ?? ''), json_encode($options));

$html = $editor->get($moduleForm)->body;
$options = $offered($html, 'grounding_page_archives');
check('selection: an editor is offered the own archive', str_starts_with($options[1] ?? '', 'Facts'), json_encode($options));
check('selection: no foreign archive titles in the module', !str_contains($html, 'Geheimarchiv') && !str_contains($html, 'Mitgliederarchiv') && !isset($options[4]), json_encode($options));
check('selection: a chosen foreign archive stays as a number', 'Anderes Archiv (ID 2)' === ($options[2] ?? ''), json_encode($options));

$saved = submit($editor, $moduleForm, ['name' => 'mixed list neu']);
check('selection: saving the module keeps the foreign archive', 200 === $saved->status && ['1', '2'] === $list('tl_module', 4, 'grounding_page_archives') && 'mixed list neu' === $db->query('SELECT name FROM tl_module WHERE id=4')->fetchColumn(), implode(',', $list('tl_module', 4, 'grounding_page_archives')));
submit($editor, $moduleForm, ['grounding_page_archives' => ['1', '4']]);
check('selection: an editor cannot add a foreign archive', !in_array('4', $list('tl_module', 4, 'grounding_page_archives'), true), implode(',', $list('tl_module', 4, 'grounding_page_archives')));

$db->prepare('UPDATE tl_grounding_page SET relatedPages=? WHERE id=1')->execute([serialize(['2', '21'])]);
$db->prepare('UPDATE tl_grounding_page SET relatedPages=? WHERE id=2')->execute([serialize(['1', '60'])]);

$post = static function (string|null $url, string $marker, array $data) use ($editor): Response {
    if (null === $url) {
        return new Response(0, '', '');
    }

    $source = $editor->get($url);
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

    return $editor->post($form->getAttribute('action') ?: $source->url, $data);
};

$select = linkTo($editor->get('/contao?do=grounding_page&table=tl_grounding_page&id=1')->body, ['act=select']);
$choice = $post($select, 'tl_select', ['IDS' => ['1', '2'], 'edit' => '']);
$all = $post($choice->url, 'tl_grounding_page_all', ['all_fields' => ['relatedPages'], 'save' => '']);
check('selection: editing several entries hides foreign titles', $all->contains('relatedPages_1') && !$all->contains('Fremdeintrag') && !$all->contains('Mitgliederwissen') && $all->contains('(ID 21)') && $all->contains('(ID 60)'), "HTTP $all->status");
submit($editor, $all->url, []);
check('selection: editing several entries keeps foreign relations', ['2', '21'] === $list('tl_grounding_page', 1, 'relatedPages') && ['1', '60'] === $list('tl_grounding_page', 2, 'relatedPages'), implode(',', $list('tl_grounding_page', 1, 'relatedPages')) . ' | ' . implode(',', $list('tl_grounding_page', 2, 'relatedPages')));
