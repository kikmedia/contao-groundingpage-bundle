<?php

declare(strict_types=1);

$GLOBALS['TL_LANG']['FMD']['grounding_page'] = 'Grounding-Page';
$GLOBALS['TL_LANG']['FMD']['grounding_page_list'] = ['Grounding-Page Liste', 'Zeigt eine Liste der Einträge eines oder mehrerer Archive an.'];
$GLOBALS['TL_LANG']['FMD']['grounding_page_reader'] = ['Grounding-Page Reader', 'Zeigt einen einzelnen Eintrag (eine Grounding Page) anhand der URL (auto_item) inkl. JSON-LD an.'];

$GLOBALS['TL_LANG']['CTE']['grounding_page'] = 'Grounding-Page';

$GLOBALS['TL_LANG']['tl_module']['grounding_page_archives'] = ['Archive', 'Wählen Sie die Archive aus, deren Einträge angezeigt werden sollen.'];
$GLOBALS['TL_LANG']['tl_module']['grounding_page_legend'] = 'Grounding-Page Einstellungen';

$GLOBALS['TL_LANG']['tl_user_group']['grounding_page_legend'] = 'Grounding-Pages';
$GLOBALS['TL_LANG']['tl_user_group']['groundingPages'] = ['Erlaubte Archive', 'Wählen Sie aus, welche Grounding-Page-Archive diese Gruppe verwalten darf.'];
$GLOBALS['TL_LANG']['tl_user_group']['groundingPagep'] = ['Berechtigungen', 'Legt fest, ob Mitglieder dieser Gruppe neue Archive anlegen, Archive/Einträge löschen und Prüfungen dokumentieren dürfen.'];
$GLOBALS['TL_LANG']['tl_user_group']['groundingPagepRef'] = [
    'create' => 'Neue Archive anlegen',
    'delete' => 'Archive/Einträge löschen',
    'review' => 'Prüfung dokumentieren',
];

$GLOBALS['TL_LANG']['tl_user']['grounding_page_legend'] = 'Grounding-Pages';
$GLOBALS['TL_LANG']['tl_user']['groundingPages'] = ['Erlaubte Archive', 'Wählen Sie aus, welche Grounding-Page-Archive dieser Benutzer verwalten darf.'];
$GLOBALS['TL_LANG']['tl_user']['groundingPagep'] = ['Berechtigungen', 'Legt fest, ob der Benutzer neue Archive anlegen, Archive/Einträge löschen und Prüfungen dokumentieren darf.'];

$GLOBALS['TL_LANG']['MSC']['grounding_page_empty'] = 'Es sind noch keine Einträge vorhanden.';
$GLOBALS['TL_LANG']['MSC']['grounding_page_foreign_entry'] = 'Eintrag aus anderem Archiv (ID %s)';
$GLOBALS['TL_LANG']['MSC']['grounding_page_foreign_archive'] = 'Anderes Archiv (ID %s)';
$GLOBALS['TL_LANG']['MSC']['grounding_page_facts'] = '%s: Kerndaten';
$GLOBALS['TL_LANG']['MSC']['grounding_page_sources'] = 'Quellen zu %s';
$GLOBALS['TL_LANG']['MSC']['grounding_page_related'] = 'Verwandt:';
$GLOBALS['TL_LANG']['MSC']['grounding_page_review_notice'] = 'Fakten geprüft von %s · Zuletzt von einem Menschen geprüft: %s';
$GLOBALS['TL_LANG']['MSC']['grounding_page_modified'] = 'Zuletzt aktualisiert';

$GLOBALS['TL_LANG']['MSC']['grounding_page_unpublished'] = '%s (unveröffentlicht)';
$GLOBALS['TL_LANG']['MSC']['grounding_page_hidden'] = '%s (ausgeblendet)';
$GLOBALS['TL_LANG']['MSC']['grounding_page_protected'] = '%s (geschützt)';

$GLOBALS['TL_LANG']['MSC']['groundingPageRows'] = [
    'question_label' => 'Linktext',
    'question_value' => 'Frage',
    'question_hint' => 'leer = Wortlaut der Frage',
    'question_none' => '-',
    'question_unavailable' => 'Nicht wählbare Frage (%s)',
    'question_empty' => 'Keine Frage wählbar. Nötig ist ein Archiv mit Weiterleitungsseite und einem FAQ-Element in einem Eintrag.',
    'faq_label' => 'Frage',
    'faq_value' => 'Antwort',
    'fact_label' => 'Attribut',
    'fact_value' => 'Wert',
    'source_label' => 'Titel',
    'source_value' => 'Link',
    'anchor' => 'CSS-ID',
    'anchor_hint' => 'leer = automatisch',
    'add' => 'Zeile hinzufügen',
    'up' => 'Zeile nach oben',
    'down' => 'Zeile nach unten',
    'copy' => 'Zeile kopieren',
    'delete' => 'Zeile löschen',
    'picker' => 'Link auswählen',
];

$GLOBALS['TL_LANG']['ERR']['groundingPageRows'] = [
    'question_unknown' => 'Diese Frage steht nicht zur Wahl.',
    'link_scheme' => 'Als Link erlaubt sind Webadressen (http, https), mailto:, tel:, relative Adressen und die Insert-Tags der Link-Auswahl.',
];
