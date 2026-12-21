<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Question;

use Contao\ContentModel;
use Contao\PageModel;
use Kikmedia\GroundingPageBundle\Anchor\Anchors;
use Kikmedia\GroundingPageBundle\Anchor\AnchorSet;
use Kikmedia\GroundingPageBundle\Anchor\EntryAnchors;
use Kikmedia\GroundingPageBundle\Controller\ContentElement\GroundingPageFaqController;
use Kikmedia\GroundingPageBundle\Model\GroundingPageArchiveModel;
use Kikmedia\GroundingPageBundle\Model\GroundingPageModel;
use Kikmedia\GroundingPageBundle\Routing\EntryUrl;
use Kikmedia\GroundingPageBundle\Routing\ReaderPageAccess;
use Kikmedia\GroundingPageBundle\Rows\RowType;
use Symfony\Component\Routing\Exception\ExceptionInterface;

class QuestionLinks
{
    public function __construct(
        private readonly Anchors $anchors,
        private readonly EntryAnchors $entryAnchors,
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

            if (!isset($targets[$entryId])) {
                $targets[$entryId] = $this->targets($entryId, $inputEncoded);
                $tags += array_fill_keys($this->addressTags($entryId), true);
            }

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

    private function addressTags(int $entryId): array
    {
        $entry = GroundingPageModel::findById($entryId);
        $archive = null === $entry ? null : GroundingPageArchiveModel::findById($entry->pid);

        if (null === $archive) {
            return [];
        }

        $tags = ['contao.db.tl_grounding_page_archive.' . $archive->id];

        foreach (PageModel::findById($archive->jumpTo)?->loadDetails()->trail ?? [] as $pageId) {
            $tags[] = 'contao.db.tl_page.' . $pageId;
        }

        return $tags;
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

        $targets = [];

        foreach ($this->entryAnchors->claim(new AnchorSet(), $entry, $inputEncoded) as $owner => $anchors) {
            if (!str_starts_with($owner, 'content.')) {
                continue;
            }

            $element = ContentModel::findById((int) substr($owner, \strlen('content.')));
            $items = GroundingPageFaqController::extractItems($element->groundingPageItems);
            $keys = $this->anchors->claim(new AnchorSet(), $items, RowType::Faq, $inputEncoded);

            foreach ($anchors as $index => $anchor) {
                $targets[$element->id . ':' . $keys[$index]] = ['href' => $url . '#' . $anchor, 'question' => $items[$index]['label']];
            }
        }

        return $targets;
    }
}
