<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Rows;

use Kikmedia\GroundingPageBundle\Anchor\Anchors;
use Kikmedia\GroundingPageBundle\Anchor\AnchorSet;
use Kikmedia\GroundingPageBundle\Link\LinkTarget;
use Kikmedia\GroundingPageBundle\Util\PlainText;

final class RowsNormalizer
{
    private const FLAGS = ['default', 'group'];

    private const REFERENCE = '~^\d+:[A-Za-z0-9_-]+$~D';

    public function __construct(private readonly Anchors $anchors)
    {
    }

    public function normalise(array $posted, RowType $type, bool $inputEncoded): RowsResult
    {
        $rows = [];
        $errors = [];

        foreach ($posted as $row) {
            if (!\is_array($row)) {
                continue;
            }

            $label = self::text($row['label'] ?? '');
            $value = self::text($row['value'] ?? '');

            if (RowType::Question === $type) {
                if (1 === preg_match(self::REFERENCE, $value)) {
                    $rows[] = ['value' => $value, 'label' => $label];
                }

                continue;
            }

            if ('' === $label && '' === $value) {
                continue;
            }

            if (RowType::Source === $type && !LinkTarget::isAllowed(PlainText::decode($value, $inputEncoded))) {
                $errors['link_scheme'] = 'link_scheme';
            }

            $kept = ['value' => $value, 'label' => $label, 'anchor' => self::text($row['anchor'] ?? '')];

            foreach (self::FLAGS as $flag) {
                if ('' !== self::text($row[$flag] ?? '')) {
                    $kept[$flag] = self::text($row[$flag]);
                }
            }

            $rows[] = $kept;
        }

        if (RowType::Question === $type) {
            return new RowsResult($rows, []);
        }

        $set = new AnchorSet();

        foreach ($rows as $index => $row) {
            $entered = $this->anchors->sanitize(PlainText::decode($row['anchor'], $inputEncoded));
            $rows[$index]['anchor'] = '' === $entered ? '' : $set->claim($entered);
        }

        foreach ($rows as $index => $row) {
            if ('' === $row['anchor']) {
                $label = PlainText::decode($row['label'], $inputEncoded);
                $rows[$index]['anchor'] = $set->claim($this->anchors->fromLabel($label, $type->fallbackAnchor()));
            }
        }

        return new RowsResult($rows, array_values($errors));
    }

    private static function text(mixed $value): string
    {
        return \is_scalar($value) ? trim(str_replace(["\r\n", "\r"], "\n", (string) $value)) : '';
    }
}
