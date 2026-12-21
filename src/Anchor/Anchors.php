<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Anchor;

use Contao\CoreBundle\Slug\Slug;
use Kikmedia\GroundingPageBundle\Rows\RowType;
use Kikmedia\GroundingPageBundle\Util\PlainText;

final class Anchors
{
    public const MAX_LENGTH = 80;

    private const UMLAUTS = [
        'ä' => 'ae',
        'ö' => 'oe',
        'ü' => 'ue',
        'Ä' => 'Ae',
        'Ö' => 'Oe',
        'Ü' => 'Ue',
        'ß' => 'ss',
    ];

    public function __construct(private readonly Slug $slug)
    {
    }

    public function claim(AnchorSet $set, array $rows, RowType $type, bool $inputEncoded): array
    {
        $assigned = [];

        foreach ($rows as $index => $row) {
            $stored = $this->sanitize(PlainText::decode($row['anchor'] ?? '', $inputEncoded));

            if ('' !== $stored) {
                $assigned[$index] = $set->claim($stored);
            }
        }

        foreach ($rows as $index => $row) {
            if (!isset($assigned[$index])) {
                $label = PlainText::decode($row['label'] ?? '', $inputEncoded);
                $assigned[$index] = $set->claim($this->fromLabel($label, $type->fallbackAnchor()));
            }
        }

        ksort($assigned);

        return $assigned;
    }

    public function sanitize(string $input): string
    {
        $anchor = strtr(trim($input), self::UMLAUTS);
        $anchor = trim((string) preg_replace('~[^A-Za-z0-9_-]+~', '-', $anchor), '-');

        if ('' === $anchor) {
            return '';
        }

        if (1 !== preg_match('~^[A-Za-z]~', $anchor)) {
            $anchor = 'id-' . $anchor;
        }

        return rtrim(substr($anchor, 0, self::MAX_LENGTH), '-');
    }

    public function fromLabel(string $label, string $fallback): string
    {
        $slug = $this->slug->generate($label, ['locale' => 'de', 'validChars' => 'a-z0-9']);

        if (\strlen($slug) > self::MAX_LENGTH) {
            $cut = substr($slug, 0, self::MAX_LENGTH + 1);
            $end = strrpos($cut, '-');
            $slug = false === $end ? $cut : substr($cut, 0, $end);
        }

        return $this->sanitize($slug) ?: $fallback;
    }
}
