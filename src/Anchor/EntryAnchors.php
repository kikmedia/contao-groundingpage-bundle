<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Anchor;

use Contao\ContentModel;
use Contao\StringUtil;
use Kikmedia\GroundingPageBundle\Content\ElementTree;
use Kikmedia\GroundingPageBundle\Controller\ContentElement\GroundingPageFaqController;
use Kikmedia\GroundingPageBundle\Controller\FrontendModule\GroundingPageReaderController;
use Kikmedia\GroundingPageBundle\Model\GroundingPageModel;
use Kikmedia\GroundingPageBundle\Rows\RowType;

class EntryAnchors
{
    public function __construct(private readonly Anchors $anchors)
    {
    }

    public function claim(AnchorSet $set, GroundingPageModel $entry, bool $inputEncoded): array
    {
        $tree = ElementTree::of(ContentModel::findPublishedByPidAndTable($entry->id, 'tl_grounding_page'));

        foreach ($tree as [$element, $visible]) {
            $id = (string) (StringUtil::deserialize($element->cssID, true)[0] ?? '');

            if ($visible && '' !== $id) {
                $set->claim($id);
            }
        }

        $facts = GroundingPageReaderController::extractFacts($entry->coreFacts);
        $assigned = ['facts.' . $entry->id => $this->anchors->claim($set, $facts, RowType::Fact, $inputEncoded)];

        foreach ($tree as [$element, $visible]) {
            if ('grounding_page_faq' === $element->type && $visible) {
                $items = GroundingPageFaqController::extractItems($element->groundingPageItems);
                $assigned['content.' . $element->id] = $this->anchors->claim($set, $items, RowType::Faq, $inputEncoded);
            }
        }

        return $assigned;
    }
}
