<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Anchor;

use Contao\Input;
use Contao\PageModel;
use Kikmedia\GroundingPageBundle\Model\GroundingPageArchiveModel;
use Kikmedia\GroundingPageBundle\Model\GroundingPageModel;
use Kikmedia\GroundingPageBundle\Rows\RowType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class PageAnchors
{
    private const ATTRIBUTE = '_grounding_page_anchors';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly Anchors $anchors,
        private readonly EntryAnchors $entryAnchors,
    ) {
    }

    public function reserve(GroundingPageModel $entry, bool $inputEncoded): void
    {
        $request = $this->requestStack->getMainRequest();
        $state = $this->state($request, $inputEncoded);

        if (!isset($state['assigned']['facts.' . $entry->id])) {
            $state['assigned'] += $this->entryAnchors->claim($state['set'], $entry, $inputEncoded);
        }

        $request?->attributes->set(self::ATTRIBUTE, $state);
    }

    public function assign(string $key, array $rows, RowType $type, bool $inputEncoded): array
    {
        $request = $this->requestStack->getMainRequest();
        $state = $this->state($request, $inputEncoded);
        $assigned = $state['assigned'][$key] ?? null;

        if (null === $assigned) {
            $assigned = $this->anchors->claim($state['set'], $rows, $type, $inputEncoded);
            $state['assigned'][$key] = $assigned;
            $request?->attributes->set(self::ATTRIBUTE, $state);
        }

        foreach ($rows as $index => $row) {
            $rows[$index]['anchor'] = $assigned[$index] ?? '';
        }

        return $rows;
    }

    private function state(Request|null $request, bool $inputEncoded): array
    {
        $state = $request?->attributes->get(self::ATTRIBUTE);

        if (null !== $state) {
            return $state;
        }

        $set = new AnchorSet();
        $entry = $this->requestedEntry($request);

        return ['set' => $set, 'assigned' => null === $entry ? [] : $this->entryAnchors->claim($set, $entry, $inputEncoded)];
    }

    private function requestedEntry(Request|null $request): GroundingPageModel|null
    {
        $page = $request?->attributes->get('pageModel');

        if (!$page instanceof PageModel) {
            return null;
        }

        $alias = Input::get('auto_item', false, true);

        if (null === $alias) {
            return null;
        }

        $archiveIds = GroundingPageArchiveModel::findBy('jumpTo', $page->id)?->fetchEach('id') ?? [];

        return GroundingPageModel::findPublishedByIdOrAlias((string) $alias, $archiveIds);
    }
}
