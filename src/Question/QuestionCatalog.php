<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Question;

use Doctrine\DBAL\Connection;
use Kikmedia\GroundingPageBundle\Anchor\Anchors;
use Kikmedia\GroundingPageBundle\Anchor\AnchorSet;
use Kikmedia\GroundingPageBundle\Controller\ContentElement\GroundingPageFaqController;
use Kikmedia\GroundingPageBundle\Review\EntryContentLoader;
use Kikmedia\GroundingPageBundle\Rows\RowType;
use Kikmedia\GroundingPageBundle\Security\GroundingPagePermissions;
use Kikmedia\GroundingPageBundle\Util\PlainText;
use Symfony\Bundle\SecurityBundle\Security;

class QuestionCatalog
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Security $security,
        private readonly EntryContentLoader $content,
        private readonly Anchors $anchors,
    ) {
    }

    public function options(): array
    {
        $encoded = PlainText::isInputEncoded();
        $entries = array_values(array_filter(
            $this->connection->fetchAllAssociative(
                'SELECT e.id, e.pid, e.title, e.published, a.jumpTo, a.title AS archive'
                . ' FROM tl_grounding_page e INNER JOIN tl_grounding_page_archive a ON a.id = e.pid'
                . ' WHERE e.tstamp > 0 ORDER BY e.title, e.id'
            ),
            fn (array $entry): bool => (int) $entry['jumpTo'] > 0
                && $this->security->isGranted(GroundingPagePermissions::EDIT_ARCHIVE, (int) $entry['pid'])
        ));
        $titles = array_count_values(array_column($entries, 'title'));
        $options = [];

        foreach ($entries as $entry) {
            $questions = $this->questions($this->content->load((int) $entry['id'])['elements'], $encoded);

            if ([] === $questions) {
                continue;
            }

            $name = PlainText::decode($entry['title'], $encoded);

            if ($titles[$entry['title']] > 1) {
                $name .= ' (' . PlainText::decode($entry['archive'], $encoded) . ')';
            }

            if (!$entry['published']) {
                $name = sprintf($GLOBALS['TL_LANG']['MSC']['grounding_page_unpublished'], $name);
            }

            $options[$name] = ($options[$name] ?? []) + $questions;
        }

        return $options;
    }

    private function questions(array $elements, bool $encoded): array
    {
        $questions = [];

        foreach ($elements as $element) {
            if ('grounding_page_faq' === $element['type']) {
                $items = GroundingPageFaqController::extractItems($element['groundingPageItems'] ?? null);

                foreach ($this->anchors->claim(new AnchorSet(), $items, RowType::Faq, $encoded) as $index => $key) {
                    $questions[$element['id'] . ':' . $key] = PlainText::decode($items[$index]['label'], $encoded);
                }
            }

            $questions += $this->questions($element['children'] ?? [], $encoded);
        }

        return $questions;
    }
}
