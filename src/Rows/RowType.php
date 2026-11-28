<?php

declare(strict_types=1);

namespace Kikmedia\GroundingPageBundle\Rows;

enum RowType: string
{
    case Faq = 'faq';
    case Fact = 'fact';
    case Source = 'source';

    public function fallbackAnchor(): string
    {
        return match ($this) {
            self::Faq => 'frage',
            self::Fact => 'fakt',
            self::Source => 'quelle',
        };
    }
}
