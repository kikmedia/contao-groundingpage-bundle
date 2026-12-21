<?php

declare(strict_types=1);

$GLOBALS['TL_LANG']['FMD']['grounding_page'] = 'Grounding Page';
$GLOBALS['TL_LANG']['FMD']['grounding_page_list'] = ['Grounding Page list', 'Shows a list of entries of one or more archives.'];
$GLOBALS['TL_LANG']['FMD']['grounding_page_reader'] = ['Grounding Page reader', 'Shows a single entry (a Grounding Page) based on the URL (auto_item), including JSON-LD.'];

$GLOBALS['TL_LANG']['CTE']['grounding_page'] = 'Grounding Page';

$GLOBALS['TL_LANG']['tl_module']['grounding_page_archives'] = ['Archives', 'Select the archives whose entries should be shown.'];
$GLOBALS['TL_LANG']['tl_module']['grounding_page_legend'] = 'Grounding Page settings';

$GLOBALS['TL_LANG']['tl_user_group']['grounding_page_legend'] = 'Grounding Pages';
$GLOBALS['TL_LANG']['tl_user_group']['groundingPages'] = ['Allowed archives', 'Select which Grounding Page archives this group may manage.'];
$GLOBALS['TL_LANG']['tl_user_group']['groundingPagep'] = ['Permissions', 'Defines whether members of this group may create new archives, delete archives/entries and document reviews.'];
$GLOBALS['TL_LANG']['tl_user_group']['groundingPagepRef'] = [
    'create' => 'Create new archives',
    'delete' => 'Delete archives/entries',
    'review' => 'Document reviews',
];

$GLOBALS['TL_LANG']['tl_user']['grounding_page_legend'] = 'Grounding Pages';
$GLOBALS['TL_LANG']['tl_user']['groundingPages'] = ['Allowed archives', 'Select which Grounding Page archives this user may manage.'];
$GLOBALS['TL_LANG']['tl_user']['groundingPagep'] = ['Permissions', 'Defines whether the user may create new archives, delete archives/entries and document reviews.'];

$GLOBALS['TL_LANG']['MSC']['grounding_page_empty'] = 'There are no entries yet.';
$GLOBALS['TL_LANG']['MSC']['grounding_page_foreign_entry'] = 'Entry from another archive (ID %s)';
$GLOBALS['TL_LANG']['MSC']['grounding_page_foreign_archive'] = 'Another archive (ID %s)';
$GLOBALS['TL_LANG']['MSC']['grounding_page_facts'] = '%s: Key facts';
$GLOBALS['TL_LANG']['MSC']['grounding_page_sources'] = 'Sources for %s';
$GLOBALS['TL_LANG']['MSC']['grounding_page_related'] = 'Related:';
$GLOBALS['TL_LANG']['MSC']['grounding_page_review_notice'] = 'Facts checked by %s · Last reviewed by a human: %s';
$GLOBALS['TL_LANG']['MSC']['grounding_page_modified'] = 'Last updated';

$GLOBALS['TL_LANG']['MSC']['grounding_page_unpublished'] = '%s (unpublished)';
$GLOBALS['TL_LANG']['MSC']['grounding_page_hidden'] = '%s (hidden)';
$GLOBALS['TL_LANG']['MSC']['grounding_page_protected'] = '%s (protected)';

$GLOBALS['TL_LANG']['MSC']['groundingPageRows'] = [
    'question_label' => 'Link text',
    'question_value' => 'Question',
    'question_hint' => 'empty = wording of the question',
    'question_none' => '-',
    'question_unavailable' => 'Question not available (%s)',
    'question_empty' => 'No question available. An archive with a redirect page and an FAQ element in one of its entries is needed.',
    'faq_label' => 'Question',
    'faq_value' => 'Answer',
    'fact_label' => 'Attribute',
    'fact_value' => 'Value',
    'source_label' => 'Title',
    'source_value' => 'Link',
    'anchor' => 'CSS ID',
    'anchor_hint' => 'empty = automatic',
    'add' => 'Add row',
    'up' => 'Move row up',
    'down' => 'Move row down',
    'copy' => 'Duplicate row',
    'delete' => 'Delete row',
    'picker' => 'Select a link',
];

$GLOBALS['TL_LANG']['ERR']['groundingPageRows'] = [
    'question_unknown' => 'This question is not available.',
    'link_scheme' => 'Allowed links are web addresses (http, https), mailto:, tel:, relative addresses and the insert tags of the link picker.',
];
