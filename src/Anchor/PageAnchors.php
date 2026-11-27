<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Anchor;

use Kikmedia\GroundingPageBundle\Rows\RowType;
use Kikmedia\GroundingPageBundle\Util\PlainText;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class PageAnchors
{
    private const ATTRIBUTE = '_grounding_page_anchors';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly Anchors $anchors,
    ) {
    }

    public function assign(string $key, array $rows, RowType $type, bool $inputEncoded): array
    {
        $request = $this->requestStack->getMainRequest();
        $state = $this->state($request);
        $assigned = $state['assigned'][$key] ?? null;

        if (null === $assigned) {
            $assigned = $this->claim($state['set'], $rows, $type, $inputEncoded);
            $state['assigned'][$key] = $assigned;
            $request?->attributes->set(self::ATTRIBUTE, $state);
        }

        foreach ($rows as $index => $row) {
            $rows[$index]['anchor'] = $assigned[$index] ?? '';
        }

        return $rows;
    }

    private function state(Request|null $request): array
    {
        return $request?->attributes->get(self::ATTRIBUTE) ?? ['set' => new AnchorSet(), 'assigned' => []];
    }

    private function claim(AnchorSet $set, array $rows, RowType $type, bool $inputEncoded): array
    {
        $assigned = [];

        foreach ($rows as $index => $row) {
            $stored = $this->anchors->sanitize(PlainText::decode($row['anchor'] ?? '', $inputEncoded));

            if ('' !== $stored) {
                $assigned[$index] = $set->claim($stored);
            }
        }

        foreach ($rows as $index => $row) {
            if (!isset($assigned[$index])) {
                $label = PlainText::decode($row['label'] ?? '', $inputEncoded);
                $assigned[$index] = $set->claim($this->anchors->fromLabel($label, $type->fallbackAnchor()));
            }
        }

        return $assigned;
    }
}
