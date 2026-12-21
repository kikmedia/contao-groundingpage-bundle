<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Question;

use Contao\ContentModel;
use Kikmedia\GroundingPageBundle\Anchor\Anchors;
use Kikmedia\GroundingPageBundle\Anchor\AnchorSet;
use Kikmedia\GroundingPageBundle\Content\ElementTree;
use Kikmedia\GroundingPageBundle\Controller\ContentElement\GroundingPageFaqController;
use Kikmedia\GroundingPageBundle\Controller\FrontendModule\GroundingPageReaderController;
use Kikmedia\GroundingPageBundle\Model\GroundingPageModel;
use Kikmedia\GroundingPageBundle\Routing\EntryUrl;
use Kikmedia\GroundingPageBundle\Routing\ReaderPageAccess;
use Kikmedia\GroundingPageBundle\Rows\RowType;
use Symfony\Component\Routing\Exception\ExceptionInterface;

class QuestionLinks
{
    public function __construct(
        private readonly Anchors $anchors,
        private readonly ReaderPageAccess $pageAccess,
    ) {
    }

    public function resolve(array $rows, bool $inputEncoded): array
    {
        $links = [];
        $tags = [];
        $targets = [];

        foreach ($rows as $row) {
            $reference = (string) ($row['value'] ?? '');
            $elementId = (int) $reference;
            $entryId = $this->entryOf($elementId);
            $tags['contao.db.tl_content.' . $elementId] = true;

            if (null === $entryId) {
                continue;
            }

            $tags['contao.db.tl_grounding_page.' . $entryId] = true;
            $targets[$entryId] ??= $this->targets($entryId, $inputEncoded);
            $target = $targets[$entryId][$reference] ?? null;

            if (null !== $target) {
                $text = (string) ($row['label'] ?? '');
                $links[] = ['href' => $target['href'], 'title' => '' === $text ? $target['question'] : $text];
            }
        }

        return ['links' => $links, 'tags' => array_keys($tags)];
    }

    private function entryOf(int $elementId): int|null
    {
        $element = ContentModel::findById($elementId);

        while ('tl_content' === $element?->ptable) {
            $element = ContentModel::findById($element->pid);
        }

        return 'tl_grounding_page' === $element?->ptable ? (int) $element->pid : null;
    }

    private function targets(int $entryId, bool $inputEncoded): array
    {
        $entry = GroundingPageModel::findPublishedMultipleByIds([$entryId])?->current();

        if (null === $entry) {
            return [];
        }

        $reader = EntryUrl::readerPage($entry);

        if (null === $reader || !$this->pageAccess->isAccessible($reader)) {
            return [];
        }

        try {
            $url = $reader->getFrontendUrl(EntryUrl::parameters($entry));
        } catch (ExceptionInterface) {
            return [];
        }

        $page = new AnchorSet();
        $this->anchors->claim($page, GroundingPageReaderController::extractFacts($entry->coreFacts), RowType::Fact, $inputEncoded);
        $targets = [];

        foreach (ElementTree::of(ContentModel::findPublishedByPidAndTable($entry->id, 'tl_grounding_page')) as [$element, $visible]) {
            if ('grounding_page_faq' !== $element->type || !$visible) {
                continue;
            }

            $items = GroundingPageFaqController::extractItems($element->groundingPageItems);
            $keys = $this->anchors->claim(new AnchorSet(), $items, RowType::Faq, $inputEncoded);

            foreach ($this->anchors->claim($page, $items, RowType::Faq, $inputEncoded) as $index => $anchor) {
                $targets[$element->id . ':' . $keys[$index]] = ['href' => $url . '#' . $anchor, 'question' => $items[$index]['label']];
            }
        }

        return $targets;
    }
}
